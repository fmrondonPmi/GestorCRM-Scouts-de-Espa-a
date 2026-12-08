<?php
namespace AsdeBalears\AreaPrivada\Eventos;

use AsdeBalears\AreaPrivada\Audit\Logger;
use AsdeBalears\AreaPrivada\Crm\CrmException;
use AsdeBalears\AreaPrivada\Crm\PersonaRepository;
use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Domain\Grupos;
use AsdeBalears\AreaPrivada\Domain\Persona;
use AsdeBalears\AreaPrivada\Frontend\Pages;
use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;
use AsdeBalears\AreaPrivada\Idiomas\Idioma;
use AsdeBalears\AreaPrivada\Tesoreria\Calculadora;
use AsdeBalears\AreaPrivada\Usuarios\Contacto;
use AsdeBalears\AreaPrivada\Usuarios\EmailRechazo;
use AsdeBalears\AreaPrivada\Usuarios\RegistroEmails;
use AsdeBalears\AreaPrivada\Usuarios\Usuarios;

defined( 'ABSPATH' ) || exit;

/**
 * Avisos de los eventos (v0.35, P-152): emails y el enganche para los avisos push.
 *
 * - **publicado**: a las cuentas de las personas convocadas (familias y asociados de 14 años
 *   o más). Se manda en segundo plano (WP-Cron) para no hacer esperar a quien publica.
 * - **confirmada**: cuando una inscripción queda confirmada (autorizada y pagada).
 * - **plaza**: cuando se libera una plaza para alguien de la lista de espera.
 * - **recordatorio**: unos días antes (Config::recordatorio_dias), con lo que falte.
 * - **cancelado**: a quien estaba inscrito/a o en la lista de espera (en segundo plano).
 *
 * Cada email sale en el idioma de quien lo recibe y queda en el registro de emails (tipo
 * «eventos») sin datos personales: el evento, la inscripción (su id) y lo que falta. Cada
 * aviso dispara `do_action( 'asde_ap_evento_aviso', $tipo, $evento_id, $user_ids )` para que
 * la app móvil mande su aviso push (este plugin no usa clases de la app).
 */
final class Avisos {

	/** WP-Cron: avisos masivos (grupo, evento, tipo). */
	public const HOOK = 'asde_ap_eventos_avisos';

	/** Enganche genérico para los avisos push: ( string $tipo, int $evento_id, int[] $user_ids ). */
	public const PUSH = 'asde_ap_evento_aviso';

	/** WP-Cron: reenvío del aviso de publicación (grupo, evento, destino, solo sin inscribir, marca de tiempo). */
	public const REENVIO = 'asde_ap_eventos_reenvio';

	public const TIPOS = array( 'publicado', 'confirmada', 'plaza', 'recordatorio', 'cancelado' );

	/** v0.66.1: aviso a quien no ha pagado (lo manda a mano quien gestiona; no se desactiva en la configuración). */
	public const IMPAGO = 'impago';

	/** v0.66.1: resumen para Tesorería y la dirección del evento (con datos de contacto: en el registro solo queda que se envió). */
	public const RESUMEN_IMPAGOS = 'impagos_resumen';

	/** A quién se avisa al publicar (v0.52): familias (y asociados menores con cuenta) o scouters (y voluntariado). */
	public const DESTINOS = array( 'familias', 'scouters' );

	public static function register(): void {
		add_action( self::HOOK, array( self::class, 'masivo' ), 10, 4 );
		add_action( self::REENVIO, array( self::class, 'reenvio_masivo' ), 10, 4 );
	}

	/**
	 * Lo que se marcó en la ventana de publicar, limpio: «todos» son los dos; sin marcar nada, ninguno.
	 *
	 * @param string[] $marcados familias, scouters y/o todos.
	 * @return string[]
	 */
	public static function destinos_validos( array $marcados ): array {
		$marcados = array_map( 'sanitize_key', $marcados );
		if ( in_array( 'todos', $marcados, true ) ) {
			return self::DESTINOS;
		}
		return array_values( array_intersect( self::DESTINOS, $marcados ) );
	}

	/**
	 * Programa el aviso masivo (publicación o cancelación) en segundo plano.
	 *
	 * @param string[] $destinos Solo para la publicación: a quién (por defecto, a todos).
	 */
	public static function programar( array $e, string $tipo, array $destinos = self::DESTINOS ): void {
		$lista = implode( ',', self::destinos_validos( $destinos ) );
		$args  = 'publicado' === $tipo ? array( $e['grupo'], $e['id'], $tipo, $lista ) : array( $e['grupo'], $e['id'], $tipo );
		if ( in_array( $tipo, array( 'publicado', 'cancelado' ), true ) && ( 'publicado' !== $tipo || '' !== $lista ) && Config::aviso_activo( $tipo, (string) $e['grupo'] ) && ! wp_next_scheduled( self::HOOK, $args ) ) {
			wp_schedule_single_event( time(), self::HOOK, $args );
		}
	}

	/**
	 * Aviso masivo de un evento (lo llama WP-Cron, en el contexto de su grupo).
	 *
	 * @return array{cuentas:int, enviados:int}
	 */
	public static function masivo( string $grupo, int $evento_id, string $tipo, string $destinos = 'familias,scouters' ): array {
		$g = Grupos::por_numero( $grupo );
		if ( ! $g ) {
			return array(
				'cuentas'  => 0,
				'enviados' => 0,
			);
		}
		return Grupo::con( $g, static fn() => self::masivo_en_grupo( $evento_id, $tipo, self::destinos_validos( explode( ',', $destinos ) ) ) );
	}

	/**
	 * @param string[] $destinos A quién (solo en la publicación).
	 * @return array{cuentas:int, enviados:int}
	 */
	private static function masivo_en_grupo( int $evento_id, string $tipo, array $destinos = self::DESTINOS ): array {
		$res = array(
			'cuentas'  => 0,
			'enviados' => 0,
		);
		$e    = EventosTable::obtener( $evento_id );
		$repo = PersonaRepository::make();
		if ( ! $e || ! $repo || ! Config::aviso_activo( $tipo ) ) { // Desactivado por el grupo (puede haberlo cambiado tras programarlo).
			return $res;
		}
		$personas = array();
		try {
			if ( 'publicado' === $tipo ) {
				if ( EventosTable::PUBLICADO !== $e['estado'] || null !== $e['avisado_en'] ) {
					return $res; // Ya avisado (p. ej. se volvió a borrador y se publicó otra vez).
				}
				$personas = self::destinatarios_publicado( $e, $repo, $destinos );
				EventosTable::marcar_aviso( $e['id'], 'avisado_en' );
			} elseif ( 'cancelado' === $tipo ) {
				if ( EventosTable::CANCELADO !== $e['estado'] ) {
					return $res;
				}
				$nums = array();
				foreach ( InscripcionesTable::participantes( $e['id'] ) as $f ) {
					if ( in_array( $f['estado'], array( InscripcionesTable::PENDIENTE, InscripcionesTable::CONFIRMADA, InscripcionesTable::ESPERA ), true ) ) {
						$nums[] = $f['socio'];
					}
				}
				$personas = $nums ? $repo->obtener_varias( $nums ) : array();
			} else {
				return $res;
			}
		} catch ( CrmException $ex ) {
			return $res; // Sin el CRM no se sabe a quién escribir: no se marca y se puede repetir.
		}
		$datos = self::datos( $e, $tipo );
		$cuentas = self::cuentas( $personas, $e );
		foreach ( $cuentas as $user ) {
			++$res['cuentas'];
			$res['enviados'] += (int) Idioma::en( Idioma::de_usuario( $user->ID ), static fn() => self::enviar( $user, self::asunto( $tipo, $e ), $datos, '' ) );
		}
		self::push( $tipo, $e, $cuentas );
		return $res;
	}

	/**
	 * A quién llega el aviso de un evento publicado: «familias» son las personas convocadas que no son adultas
	 * voluntarias (y sus cuentas familiares); «scouters» son las adultas voluntarias convocadas **y el equipo del
	 * evento** (director/a, monitores, prácticas, apoyo), que puede no ser de las secciones convocadas (v0.60: antes
	 * solo se avisaba a quien lo era y el equipo se quedaba sin email).
	 *
	 * @param string[] $destinos familias y/o scouters.
	 * @return array<string, Persona> nº Scouts de España => persona.
	 * @throws CrmException Si el CRM no responde.
	 */
	public static function destinatarios_publicado( array $e, PersonaRepository $repo, array $destinos ): array {
		$familias = array();
		$scouters = array();
		foreach ( $repo->todas() as $p ) {
			if ( ! Inscripciones::convocada( $e, $p ) ) {
				continue;
			}
			if ( $p->es_adulto_voluntario() ) {
				$scouters[ $p->num_socio_asde ] = $p;
			} else {
				$familias[ $p->num_socio_asde ] = $p;
			}
		}
		if ( in_array( 'scouters', $destinos, true ) ) {
			$equipo = array_diff( array_map( 'strval', array_column( InscripcionesTable::equipo( $e['id'] ), 'socio' ) ), array_keys( $scouters ) );
			if ( $equipo ) {
				foreach ( $repo->obtener_varias( array_values( $equipo ) ) as $num => $p ) {
					$scouters[ (string) $num ] = $p;
				}
			}
		}
		return ( in_array( 'familias', $destinos, true ) ? $familias : array() ) + ( in_array( 'scouters', $destinos, true ) ? $scouters : array() );
	}

	/**
	 * Vuelve a mandar el aviso de un evento publicado (v0.60): a las familias, al equipo de scouters o a una persona
	 * concreta. A una persona sale en el momento; a un grupo se programa en segundo plano (WP-Cron).
	 *
	 * @param string $destino familias, scouters o persona.
	 * @param string $socio   Solo con «persona»: su nº Scouts de España (del equipo, de los inscritos o de las convocadas).
	 * @param bool   $solo_sin_inscribir Solo familias: sin las que ya tienen inscripción activa.
	 * @return array{cuentas:int, enviados:int, programado:bool}|\WP_Error
	 */
	public static function reenviar( array $e, string $destino, string $socio = '', bool $solo_sin_inscribir = false ) {
		if ( EventosTable::PUBLICADO !== $e['estado'] ) {
			return new \WP_Error( 'asde_evento', __( 'Notices can only be resent for a published event.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		if ( ! Config::aviso_activo( 'publicado' ) ) {
			return new \WP_Error( 'asde_evento', __( 'The "event published" notice is switched off in the events settings.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		if ( ! in_array( $destino, array( 'familias', 'scouters', 'persona' ), true ) ) {
			return new \WP_Error( 'asde_evento', __( 'Choose who to send the notice to.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		if ( 'persona' !== $destino ) {
			wp_schedule_single_event( time(), self::REENVIO, array( (string) $e['grupo'], (int) $e['id'], $destino, $solo_sin_inscribir ? '1' : '0', time() ) );
			Logger::log( 'evento_aviso_reenviado', 'evento', (string) $e['id'], array( 'destino' => $destino ) );
			return array(
				'cuentas'    => 0,
				'enviados'   => 0,
				'programado' => true,
			);
		}
		$repo = PersonaRepository::make();
		if ( ! $repo ) {
			return new \WP_Error( 'asde_evento', __( 'The CRM is not available right now.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		try {
			$p = '' !== $socio ? $repo->obtener( $socio ) : null;
		} catch ( CrmException $ex ) {
			return new \WP_Error( 'asde_evento', __( 'The CRM is not available right now.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$conocida = $p && ( in_array( $socio, array_map( 'strval', array_column( InscripcionesTable::equipo( $e['id'] ), 'socio' ) ), true ) || InscripcionesTable::de_socio( $e['id'], $socio ) || Inscripciones::convocada( $e, $p ) );
		if ( ! $conocida ) {
			return new \WP_Error( 'asde_evento', __( 'That person is not on the team, signed up or invited to this event.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$res     = array(
			'cuentas'    => 0,
			'enviados'   => 0,
			'programado' => false,
		);
		$datos   = self::datos( $e, 'publicado' );
		$cuentas = self::cuentas( array( $socio => $p ), $e );
		foreach ( $cuentas as $user ) {
			++$res['cuentas'];
			$res['enviados'] += (int) Idioma::en( Idioma::de_usuario( $user->ID ), static fn() => self::enviar( $user, self::asunto( 'publicado', $e ), $datos, '' ) );
		}
		self::push( 'publicado', $e, $cuentas );
		Logger::log( 'evento_aviso_reenviado', 'evento', (string) $e['id'], array( 'destino' => 'persona' ) );
		return $res;
	}

	/** WP-Cron: reenvío a un grupo de personas (familias o equipo). @return array{cuentas:int, enviados:int} */
	public static function reenvio_masivo( string $grupo, int $evento_id, string $destino, string $solo_sin_inscribir = '0' ): array {
		$g = Grupos::por_numero( $grupo );
		if ( ! $g ) {
			return array(
				'cuentas'  => 0,
				'enviados' => 0,
			);
		}
		return Grupo::con( $g, static fn() => self::reenvio_en_grupo( $evento_id, $destino, '1' === $solo_sin_inscribir ) );
	}

	/** @return array{cuentas:int, enviados:int} */
	private static function reenvio_en_grupo( int $evento_id, string $destino, bool $solo_sin_inscribir ): array {
		$res  = array(
			'cuentas'  => 0,
			'enviados' => 0,
		);
		$e    = EventosTable::obtener( $evento_id );
		$repo = PersonaRepository::make();
		if ( ! $e || ! $repo || EventosTable::PUBLICADO !== $e['estado'] || ! Config::aviso_activo( 'publicado' ) || ! in_array( $destino, self::DESTINOS, true ) ) {
			return $res;
		}
		try {
			$personas = self::destinatarios_publicado( $e, $repo, array( $destino ) );
		} catch ( CrmException $ex ) {
			return $res;
		}
		if ( $solo_sin_inscribir ) {
			foreach ( InscripcionesTable::participantes( $e['id'] ) as $f ) {
				if ( in_array( $f['estado'], InscripcionesTable::ACTIVAS, true ) ) {
					unset( $personas[ $f['socio'] ] );
				}
			}
		}
		$datos   = self::datos( $e, 'publicado' );
		$cuentas = self::cuentas( $personas, $e );
		foreach ( $cuentas as $user ) {
			++$res['cuentas'];
			$res['enviados'] += (int) Idioma::en( Idioma::de_usuario( $user->ID ), static fn() => self::enviar( $user, self::asunto( 'publicado', $e ), $datos, '' ) );
		}
		self::push( 'publicado', $e, $cuentas );
		return $res;
	}

	/** La inscripción ha quedado confirmada. */
	public static function confirmada( array $e, array $f ): int {
		return self::a_inscripcion( $e, $f, 'confirmada' );
	}

	/** Se ha liberado una plaza para alguien de la lista de espera. */
	public static function plaza( array $e, array $f ): int {
		return self::a_inscripcion( $e, $f, 'plaza' );
	}

	/**
	 * Tarea diaria del grupo actual: mantiene las listas de espera y manda los recordatorios.
	 *
	 * @param int[]|null $solo Solo estos eventos (las pruebas no tocan los demás).
	 * @return int Recordatorios enviados.
	 */
	public static function diario( ?int $ahora = null, ?array $solo = null ): int {
		$ahora    = $ahora ?? time();
		$cfg      = Config::de();
		$enviados = 0;
		foreach ( EventosTable::todos() as $e ) {
			if ( null !== $solo && ! in_array( $e['id'], $solo, true ) ) {
				continue;
			}
			if ( EventosTable::PUBLICADO !== $e['estado'] || $ahora >= EventosTable::marca( $e['fin'] ) ) {
				continue;
			}
			Inscripciones::revisar( $e, $ahora );
			$inicio = EventosTable::marca( $e['inicio'] );
			if ( $cfg['recordatorio_dias'] < 1 || empty( $cfg['avisos']['recordatorio'] ) || $ahora >= $inicio ) {
				continue;
			}
			if ( null === $e['recordatorio_en'] ) {
				if ( $inicio - $ahora > $cfg['recordatorio_dias'] * DAY_IN_SECONDS ) {
					continue; // Todavía no toca el primero.
				}
			} else {
				// Segundo recordatorio (v0.39): solo si el primero salió antes de que empezara su ventana.
				$extra = $cfg['recordatorio_extra'] * DAY_IN_SECONDS;
				if ( $extra < 1 || $inicio - $ahora > $extra || (int) strtotime( $e['recordatorio_en'] . ' UTC' ) >= $inicio - $extra ) {
					continue;
				}
			}
			$movs = MovimientosTable::de_evento( $e['id'] );
			foreach ( InscripcionesTable::participantes( $e['id'] ) as $f ) {
				if ( in_array( $f['estado'], InscripcionesTable::ACTIVAS, true ) ) {
					$enviados += self::a_inscripcion( $e, $f, 'recordatorio', $movs[ $f['id'] ] ?? array() );
				}
			}
			EventosTable::marcar_aviso( $e['id'], 'recordatorio_en' );
		}
		return $enviados;
	}

	/**
	 * Cuentas que llevan las inscripciones de estas personas: las familiares (de los menores) y
	 * la propia de quien tiene 14 años o más el día que empieza el evento. Sin las desactivadas.
	 *
	 * @param array<string, Persona> $personas
	 * @return array<int, \WP_User>
	 */
	public static function cuentas( array $personas, array $e ): array {
		$out = array();
		foreach ( Usuarios::cuentas_familiares( array_keys( $personas ) ) as $u ) {
			$out[ $u->ID ] = $u;
		}
		foreach ( Usuarios::por_socios( array_keys( $personas ) ) as $num => $u ) {
			$edad = isset( $personas[ $num ] ) ? Normativa::edad_en( $personas[ $num ], $e ) : null;
			if ( null !== $edad && $edad >= Inscripciones::edad_cuenta_propia() ) {
				$out[ $u->ID ] = $u;
			}
		}
		return array_filter( $out, static fn( \WP_User $u ) => Usuarios::DESACTIVADO !== Usuarios::estado( $u ) );
	}

	/** Texto del email (el envío y la vista previa del registro de emails usan lo mismo). */
	public static function html( array $datos, string $saludo, string $quien = '' ): string {
		if ( in_array( $datos['tipo'] ?? '', AvisosTareas::TIPOS, true ) ) {
			return AvisosTareas::html( $datos, $saludo ); // v0.40: los avisos del calendario de tareas.
		}
		if ( \AsdeBalears\AreaPrivada\Menus\AvisoAlergenos::TIPO === ( $datos['tipo'] ?? '' ) ) {
			return \AsdeBalears\AreaPrivada\Menus\AvisoAlergenos::html( $datos, $saludo ); // v0.43: sin la lista de pendientes (datos de salud): solo el aviso general.
		}
		if ( self::RESUMEN_IMPAGOS === ( $datos['tipo'] ?? '' ) ) {
			return '<p>' . esc_html( __( 'List of unpaid sign-ups with contact details. As it contains personal data, the content is not stored: only the fact that it was sent is recorded.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) . '</p>';
		}
		if ( 'cocina' === ( $datos['tipo'] ?? '' ) ) {
			return '<p>' . esc_html( __( 'Event kitchen sheet. As it contains health data, the content is not stored: only the fact that it was sent is recorded.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) . '</p>'; // v0.41 (B3): nunca se vuelve a componer en la vista previa.
		}
		$tipo_ok = in_array( $datos['tipo'] ?? '', array_merge( self::TIPOS, array( self::IMPAGO ) ), true ) ? (string) $datos['tipo'] : 'publicado';
		if ( '' === $quien && ! empty( $datos['inscripcion'] ) ) {
			$quien = self::nombre_de( (int) $datos['inscripcion'] ); // Vista previa: el nombre se vuelve a leer del CRM.
		}
		return TemplateLoader::render(
			'email/evento',
			array(
				'tipo'       => $tipo_ok,
				'intro'      => Config::texto_aviso( $tipo_ok, 'intro' ),
				'pie'        => Config::texto_aviso( $tipo_ok, 'pie' ),
				'saludo'     => $saludo,
				'quien'      => $quien,
				'grupo'      => (string) ( $datos['grupo'] ?? '' ),
				'evento'     => (string) ( $datos['evento'] ?? '' ),
				'numero'     => (string) ( $datos['numero'] ?? '' ),
				'cuando'     => (string) ( $datos['cuando'] ?? '' ),
				'lugar'      => (string) ( $datos['lugar'] ?? '' ),
				'salida'     => (string) ( $datos['salida'] ?? '' ),
				'llegada'    => (string) ( $datos['llegada'] ?? '' ),
				'cierre'     => (string) ( $datos['cierre'] ?? '' ),
				'hasta'      => (string) ( $datos['hasta'] ?? '' ),
				'motivo'     => (string) ( $datos['motivo'] ?? '' ),
				'falta'      => array_map( 'strval', (array) ( $datos['falta'] ?? array() ) ),
				'importe'    => (string) ( $datos['importe'] ?? '' ),
				'referencia' => (string) ( $datos['referencia'] ?? '' ),
				'iban'       => (string) ( $datos['iban'] ?? '' ),
				'titular'    => (string) ( $datos['titular'] ?? '' ),
				'url'        => (string) ( $datos['url'] ?? '' ),
				'contacto'   => (string) ( $datos['contacto'] ?? '' ),
			)
		);
	}

	// ---------------------------------------------------------------------

	/** v0.66.1: aviso a las cuentas de una inscripción que no está pagada del todo. @return int Cuántos han salido. */
	public static function impago( array $e, array $f, ?array $movs = null ): int {
		return self::a_inscripcion( $e, $f, self::IMPAGO, $movs );
	}

	/** Email a las cuentas de una inscripción. @return int Cuántos han salido. */
	private static function a_inscripcion( array $e, array $f, string $tipo, ?array $movs = null ): int {
		if ( self::IMPAGO !== $tipo && ! Config::aviso_activo( $tipo ) ) {
			return 0;
		}
		$repo = PersonaRepository::make();
		try {
			$p = $repo ? $repo->obtener( $f['socio'] ) : null;
		} catch ( CrmException $ex ) {
			$p = null;
		}
		if ( ! $p ) {
			return 0;
		}
		$datos                = self::datos( $e, $tipo );
		$datos['inscripcion'] = $f['id'];
		if ( in_array( $tipo, array( 'plaza' ), true ) && null !== $f['oferta_hasta'] ) {
			$datos['hasta'] = wp_date( 'd/m/Y H:i', (int) strtotime( $f['oferta_hasta'] . ' UTC' ) );
		}
		if ( 'recordatorio' === $tipo || self::IMPAGO === $tipo ) {
			$cobro               = Cobros::de( $f, $movs ?? ( MovimientosTable::de_inscripciones( array( $f['id'] ) )[ $f['id'] ] ?? array() ) );
			$datos['falta']      = Inscripciones::falta( $f, $cobro );
			$datos['importe']    = $cobro['pendiente'] > 0 ? Calculadora::euros( $cobro['pendiente'] ) : '';
			$datos['referencia'] = $cobro['pendiente'] > 0 ? Cobros::referencia( $e, $f ) : '';
		}
		if ( self::IMPAGO === $tipo ) {
			if ( $cobro['pendiente'] <= 0 ) {
				return 0; // Está al corriente: no se le avisa.
			}
			$datos['falta'] = array( 'pago' );
			$cuenta         = \AsdeBalears\AreaPrivada\Domain\DatosGrupo::cuenta( Grupo::numero() );
			$datos['iban']    = $cuenta['iban'];
			$datos['titular'] = '' !== $cuenta['iban'] ? $cuenta['titular'] : '';
		}
		$cuentas = self::cuentas( array( $f['socio'] => $p ), $e );
		$n       = 0;
		foreach ( $cuentas as $user ) {
			$n += (int) Idioma::en( Idioma::de_usuario( $user->ID ), static fn() => self::enviar( $user, self::asunto( $tipo, $e ), $datos, $p->nombre ) );
		}
		self::push( $tipo, $e, $cuentas );
		return $n;
	}

	/** Asunto del email, en el idioma de quien lo recibe (se llama dentro de Idioma::en). */
	private static function asunto( string $tipo, array $e ): string {
		switch ( $tipo ) {
			case 'confirmada':
				$plantilla = /* translators: 1: text, 2: text */ __( '[%1$s] Sign-up confirmed: %2$s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
				break;
			case 'plaza':
				$plantilla = /* translators: 1: text, 2: text */ __( '[%1$s] A place has been freed up in %2$s: confirm it', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
				break;
			case 'recordatorio':
				$plantilla = /* translators: 1: text, 2: text */ __( '[%1$s] Reminder: %2$s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
				break;
			case self::IMPAGO:
				$plantilla = /* translators: 1: text, 2: text */ __( '[%1$s] Payment pending: %2$s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
				break;
			case 'cancelado':
				$plantilla = /* translators: 1: text, 2: text */ __( '[%1$s] Event cancelled: %2$s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
				break;
			default:
				$plantilla = /* translators: 1: text, 2: text */ __( '[%1$s] New event: %2$s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
		}
		return sprintf( $plantilla, Grupo::nombre(), $e['nombre'] );
	}

	/** Datos del email sin datos personales (se guardan en el registro de emails). */
	private static function datos( array $e, string $tipo ): array {
		return array(
			'tipo'     => $tipo,
			'grupo'    => Grupo::nombre(),
			'evento'   => $e['nombre'],
			'numero'   => EventosTable::numero( $e ),
			'cuando'   => EventosTable::cuando( $e ),
			'lugar'    => $e['lugar'],
			'salida'   => $e['salida'],
			'llegada'  => $e['llegada'],
			'cierre'   => 'publicado' === $tipo ? wp_date( 'd/m/Y H:i', Inscripciones::cierra( $e ) ) : '',
			'motivo'   => 'cancelado' === $tipo ? (string) $e['cancelado_motivo'] : '',
			'url'      => Pages::url( 'mis_eventos' ),
			'contacto' => EmailRechazo::contacto(),
		);
	}

	private static function push( string $tipo, array $e, array $cuentas ): void {
		if ( $cuentas && Config::de()['push'] ) {
			do_action( 'asde_ap_evento_aviso', $tipo, $e['id'], array_map( 'intval', array_keys( $cuentas ) ) ); // = self::PUSH (literal para Plugin Check).
		}
	}

	/** @return bool Si el servidor de correo lo aceptó. */
	private static function enviar( \WP_User $user, string $asunto, array $datos, string $quien ): bool {
		$repo  = PersonaRepository::make();
		$email = Contacto::email( $user, $repo );
		if ( ! $email ) {
			RegistroEmails::registrar( $user, RegistroEmails::EVENTOS, '', $asunto, RegistroEmails::SIN_EMAIL, __( 'The account has no email address to write to.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $datos );
			return false;
		}
		$error = RegistroEmails::enviar( $email, $asunto, self::html( $datos, Contacto::saludo( $user, $repo ), $quien ) );
		RegistroEmails::registrar( $user, RegistroEmails::EVENTOS, Contacto::enmascarar( $email ), $asunto, '' === $error ? RegistroEmails::ENVIADO : RegistroEmails::ERROR, $error, $datos );
		return '' === $error;
	}

	/** Nombre de la persona de una inscripción (para la vista previa del registro), o ''. */
	private static function nombre_de( int $inscripcion ): string {
		$f    = InscripcionesTable::obtener( $inscripcion );
		$repo = $f ? PersonaRepository::make() : null;
		try {
			$p = $repo ? $repo->obtener( $f['socio'] ) : null;
		} catch ( CrmException $e ) {
			$p = null;
		}
		return $p ? $p->nombre : '';
	}
}
