<?php
namespace AsdeBalears\AreaPrivada\Eventos;

use AsdeBalears\AreaPrivada\Audit\Logger;
use AsdeBalears\AreaPrivada\Auth\Ambito;
use AsdeBalears\AreaPrivada\Crm\CrmException;
use AsdeBalears\AreaPrivada\Crm\PersonaRepository;
use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;
use AsdeBalears\AreaPrivada\Idiomas\Idioma;
use AsdeBalears\AreaPrivada\Inventario\AvisoTesoreria;
use AsdeBalears\AreaPrivada\Tesoreria\Calculadora;
use AsdeBalears\AreaPrivada\Usuarios\Contacto;
use AsdeBalears\AreaPrivada\Usuarios\RegistroEmails;
use AsdeBalears\AreaPrivada\Usuarios\Usuarios;

defined( 'ABSPATH' ) || exit;

/**
 * Aviso a quienes no han pagado una inscripción (v0.66.1).
 *
 * Un solo botón en «Inscripciones» del evento:
 * - a las cuentas de cada inscripción con algo pendiente: email «Pago pendiente» con el importe, la referencia y la
 *   cuenta del grupo (IBAN y titular de «Datos del grupo»), sin tocar los avisos de la configuración;
 * - a Tesorería y a la dirección del evento: el mismo listado con los datos de contacto de cada participante y de sus
 *   tutores. Esos datos personales no se guardan en el registro de emails (solo que se envió).
 */
final class AvisoImpagos {

	/** @return bool Si esta persona puede mandar el aviso ahora. */
	public static function puede( array $e, Ambito $a ): bool {
		return ! empty( $e['con_coste'] )
			&& EventosTable::PUBLICADO === $e['estado']
			&& null === ( $e['cerrado_en'] ?? null )
			&& ( Servicio::en_gestion( $e, $a ) || Cobros::puede() );
	}

	/**
	 * Inscripciones activas con algo pendiente, con la persona y sus datos de contacto.
	 *
	 * @return array<int, array{fila:array, nombre:string, seccion:string, pendiente:float, referencia:string, email:string, movil:string, tutores:array[]}>
	 */
	public static function pendientes( array $e ): array {
		$repo = PersonaRepository::make();
		if ( ! $repo || empty( $e['con_coste'] ) ) {
			return array();
		}
		$filas = array_values( array_filter( InscripcionesTable::participantes( $e['id'] ), static fn( $f ) => in_array( $f['estado'], InscripcionesTable::ACTIVAS, true ) ) );
		$movs  = $filas ? MovimientosTable::de_inscripciones( array_column( $filas, 'id' ) ) : array();
		$out   = array();
		foreach ( $filas as $f ) {
			$cobro = Cobros::de( $f, $movs[ $f['id'] ] ?? array() );
			if ( $cobro['pendiente'] <= 0 ) {
				continue;
			}
			try {
				$p = $repo->obtener( $f['socio'] );
			} catch ( CrmException $ex ) {
				$p = null;
			}
			$out[] = array(
				'fila'       => $f,
				'nombre'     => $p ? $p->nombre_completo() : (string) $f['socio'],
				'seccion'    => (string) $f['seccion'],
				'pendiente'  => (float) $cobro['pendiente'],
				'referencia' => Cobros::referencia( $e, $f ),
				'email'      => $p ? $p->email : '',
				'movil'      => $p ? $p->movil : '',
				'tutores'    => $p ? array_values( $p->tutores ) : array(),
			);
		}
		return $out;
	}

	/**
	 * Manda los avisos.
	 *
	 * @return array{pendientes:int, familias:int, tesoreria:int, direccion:int}|\WP_Error
	 */
	public static function enviar( array $e, Ambito $a ) {
		if ( ! self::puede( $e, $a ) ) {
			return new \WP_Error( 'asde_evento', __( 'You cannot send payment notices for this event.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$lista = self::pendientes( $e );
		if ( ! $lista ) {
			return new \WP_Error( 'asde_evento', __( 'Nobody has a payment pending in this event.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$movs     = MovimientosTable::de_inscripciones( array_column( array_column( $lista, 'fila' ), 'id' ) );
		$familias = 0;
		foreach ( $lista as $l ) {
			$familias += Avisos::impago( $e, $l['fila'], $movs[ $l['fila']['id'] ] ?? array() );
		}
		$res = array_merge(
			array(
				'pendientes' => count( $lista ),
				'familias'   => $familias,
			),
			self::resumen( $e, $lista )
		);
		Logger::log(
			'evento_aviso_impagos',
			'evento',
			(string) $e['id'],
			array(
				'pendientes' => $res['pendientes'],
				'enviados'   => $res['familias'] + $res['tesoreria'] + $res['direccion'],
			)
		);
		return $res;
	}

	/** Resumen con contactos a Tesorería y a la dirección. @return array{tesoreria:int, direccion:int} */
	private static function resumen( array $e, array $lista ): array {
		$repo    = PersonaRepository::make();
		$hecho   = array();
		$res     = array(
			'tesoreria' => 0,
			'direccion' => 0,
		);
		$destino = array();
		foreach ( AvisoTesoreria::destinatarios() as $u ) {
			$destino[] = array( 'tesoreria', $u, Contacto::email( $u, $repo ), Contacto::saludo( $u, $repo ) );
		}
		$directores = array_values( array_filter( InscripcionesTable::equipo( $e['id'] ), static fn( $m ) => 'director' === $m['papel'] ) );
		$cuentas    = Usuarios::por_socios( array_column( $directores, 'socio' ) );
		foreach ( $directores as $m ) {
			$u = $cuentas[ $m['socio'] ] ?? null;
			if ( $u && Usuarios::DESACTIVADO !== Usuarios::estado( $u ) ) {
				$destino[] = array( 'direccion', $u, Contacto::email( $u, $repo ), Contacto::saludo( $u, $repo ) );
				continue;
			}
			try {
				$p = $repo ? $repo->obtener( $m['socio'] ) : null;
			} catch ( CrmException $ex ) {
				$p = null;
			}
			if ( $p && $p->email ) {
				$destino[] = array( 'direccion', null, $p->email, $p->nombre );
			}
		}
		$datos = array(
			'tipo'   => Avisos::RESUMEN_IMPAGOS,
			'grupo'  => Grupo::nombre(),
			'evento' => $e['nombre'],
			'numero' => EventosTable::numero( $e ),
		);
		foreach ( $destino as list( $rol, $user, $email, $saludo ) ) {
			if ( ! $email || isset( $hecho[ strtolower( $email ) ] ) ) {
				continue;
			}
			$hecho[ strtolower( $email ) ] = true;
			$ok                            = Idioma::en(
				$user ? Idioma::de_usuario( $user->ID ) : Idioma::por_defecto(),
				static function () use ( $e, $lista, $user, $email, $saludo, $datos ): bool {
					$asunto = sprintf( /* translators: 1: text, 2: text */ __( '[%1$s] Unpaid sign-ups: %2$s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $datos['grupo'], $datos['evento'] );
					$error  = RegistroEmails::enviar( $email, $asunto, self::html( $e, $lista, $saludo ) );
					RegistroEmails::registrar( $user, RegistroEmails::EVENTOS, Contacto::enmascarar( $email ), $asunto, '' === $error ? RegistroEmails::ENVIADO : RegistroEmails::ERROR, $error, $datos );
					return '' === $error;
				}
			);
			$res[ $rol ]                  += (int) $ok;
		}
		return $res;
	}

	private static function html( array $e, array $lista, string $saludo ): string {
		$total = array_sum( array_column( $lista, 'pendiente' ) );
		return TemplateLoader::render(
			'email/impagos-evento',
			array(
				'grupo'  => Grupo::nombre(),
				'evento' => (string) $e['nombre'],
				'numero' => EventosTable::numero( $e ),
				'saludo' => $saludo,
				'lista'  => $lista,
				'total'  => Calculadora::euros( $total ),
			)
		);
	}
}
