<?php
namespace AsdeBalears\AreaPrivada\Frontend\Views;

use AsdeBalears\AreaPrivada\Accesos\Auditoria;
use AsdeBalears\AreaPrivada\Accesos\Catalogo;
use AsdeBalears\AreaPrivada\Accesos\Concesiones;
use AsdeBalears\AreaPrivada\Accesos\PermisosRol;
use AsdeBalears\AreaPrivada\Crm\CrmException;
use AsdeBalears\AreaPrivada\Crm\PersonaRepository;
use AsdeBalears\AreaPrivada\Frontend\Notices;
use AsdeBalears\AreaPrivada\Frontend\Tabla;
use AsdeBalears\AreaPrivada\Install\Roles;
use AsdeBalears\AreaPrivada\Usuarios\Listado;
use AsdeBalears\AreaPrivada\Usuarios\Usuarios;

defined( 'ABSPATH' ) || exit;

/**
 * Gestión de accesos (v0.53, doc 56): Coordinación, Secretaría y Tesorería deciden qué puede hacer cada rol y
 * conceden permisos sueltos a otras personas de gestión, con o sin fecha de caducidad.
 *
 * Tres hojas: la matriz rol × permiso, los accesos de cada persona (lo que trae su rol y lo extra) y el historial.
 * Los permisos efectivos los calcula `Accesos\Concesiones` (filtro de `user_has_cap`): aquí solo se reparten.
 */
final class AccesosView extends View {

	private const VISTAS = array(
		'matriz'    => 'Permisos por rol',
		'personas'  => 'Accesos por persona',
		'historial' => 'Historial',
	);

	public function render( string $content = '' ): string {
		if ( ! current_user_can( Catalogo::CAP_GESTION ) ) {
			return $this->denegado();
		}
		Concesiones::caducar_vencidas(); // Por si la tarea diaria aún no ha corrido: lo vencido se anota antes de enseñarlo.
		$vista = isset( self::VISTAS[ $this->get( 'vista' ) ] ) ? $this->get( 'vista' ) : 'matriz';
		switch ( $vista ) {
			case 'personas':
				$html = $this->personas();
				break;
			case 'historial':
				$html = $this->historial();
				break;
			default:
				$html = $this->matriz();
		}
		return $this->layout( 'accesos', $this->hojas( $vista ) . $html );
	}

	private function hojas( string $activa ): string {
		$out = '<nav class="asde-hojas" aria-label="' . esc_attr( esc_attr__( 'Access management', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) . '"><ul class="asde-hojas__lista">';
		foreach ( self::VISTAS as $clave => $nombre ) {
			$out .= '<li class="asde-hojas__item"><a class="asde-hojas__pestana' . ( $clave === $activa ? ' is-active' : '' ) . '" href="' . esc_url( $this->url( 'accesos', array( 'vista' => $clave ) ) ) . '"' . ( $clave === $activa ? ' aria-current="page"' : '' ) . '>' . esc_html(  $nombre  ) . '</a></li>';
		}
		return $out . '</ul></nav>';
	}

	// ---------------------------------------------------------------- matriz

	private function matriz(): string {
		$cambios = PermisosRol::cambios();
		$roles   = array();
		foreach ( Catalogo::ROLES as $rol ) {
			$roles[ $rol ] = array(
				'nombre'  => Roles::label( $rol ),
				'tiene'   => PermisosRol::de_rol( $rol, $cambios ),
				'fabrica' => PermisosRol::de_fabrica( $rol ),
			);
		}
		$yo = wp_get_current_user();
		return $this->tpl(
			'accesos/matriz',
			array(
				'roles'    => $roles,
				'modulos'  => Catalogo::MODULOS,
				'catalogo' => Catalogo::para_js(),
				'mis'      => $yo->has_cap( 'manage_options' ) ? array() : array_values( array_intersect( Catalogo::ROLES, (array) $yo->roles ) ),
				'url'      => $this->url( 'accesos', array( 'vista' => 'matriz' ) ),
			)
		);
	}

	// --------------------------------------------------------------- personas

	/** @return \WP_User[] Las personas del grupo que pueden recibir permisos sueltos. */
	private function destinos(): array {
		return array_values( array_filter( Listado::usuarios(), array( Concesiones::class, 'es_destino' ) ) );
	}

	/**
	 * Nombres (del CRM, en la instantánea cifrada) de unas cuentas.
	 *
	 * @param int[] $ids
	 * @return array<int, string> user_id => nombre
	 */
	private function nombres( array $ids ): array {
		$repo   = PersonaRepository::make();
		$socios = array();
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $uid ) {
			$socio = $uid ? Usuarios::socio( $uid ) : '';
			if ( '' !== $socio ) {
				$socios[ $uid ] = $socio;
			}
		}
		if ( ! $repo || ! $socios ) {
			return array();
		}
		try {
			$personas = $repo->obtener_varias( array_values( $socios ) );
		} catch ( CrmException $e ) {
			return array();
		}
		$out = array();
		foreach ( $socios as $uid => $socio ) {
			if ( isset( $personas[ $socio ] ) ) {
				$out[ $uid ] = $personas[ $socio ]->nombre_completo();
			}
		}
		return $out;
	}

	private function personas(): string {
		$id = (int) $this->get( 'usuario' );
		if ( $id ) {
			$user = get_userdata( $id );
			if ( ! $user || ! Concesiones::es_destino( $user ) ) {
				return $this->denegado( __( 'That person is not among those who receive individual permissions.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
			}
			return $this->persona( $user );
		}
		$users   = $this->destinos();
		$nombres = $this->nombres( wp_list_pluck( $users, 'ID' ) );
		$buscar  = mb_strtolower( $this->get( 'buscar' ) );
		$rol     = in_array( $this->get( 'rol' ), Catalogo::ROLES_DESTINO, true ) ? $this->get( 'rol' ) : '';
		$con     = in_array( $this->get( 'extras' ), array( 'con', 'sin' ), true ) ? $this->get( 'extras' ) : '';
		$filas   = array();
		$extras  = Concesiones::contar_por_persona();
		foreach ( $users as $u ) {
			$nombre = $nombres[ $u->ID ] ?? '';
			if ( '' !== $buscar && false === mb_strpos( mb_strtolower( $nombre . ' ' . $u->user_login ), $buscar ) ) {
				continue;
			}
			if ( '' !== $rol && ! in_array( $rol, (array) $u->roles, true ) ) {
				continue;
			}
			if ( '' !== $con && ( 'con' === $con ) !== ( ( $extras[ $u->ID ] ?? 0 ) > 0 ) ) {
				continue;
			}
			$filas[] = array(
				'user'   => $u,
				'nombre' => $nombre,
				'roles'  => implode( ', ', array_map( array( Roles::class, 'label' ), array_values( array_intersect( Catalogo::ROLES_DESTINO, (array) $u->roles ) ) ) ),
				'extras' => $extras[ $u->ID ] ?? 0,
			);
		}
		$tabla  = new Tabla(
			array(
				'nombre' => static fn( $f ) => '' !== $f['nombre'] ? $f['nombre'] : $f['user']->user_login,
				'rol'    => static fn( $f ) => $f['roles'],
				'extras' => static fn( $f ) => $f['extras'],
			),
			'nombre'
		);
		$pagina = $tabla->aplicar( $filas );
		return $this->tpl(
			'accesos/personas',
			array(
				'filas'  => $pagina,
				'tabla'  => $tabla,
				'buscar' => $this->get( 'buscar' ),
				'rol'    => $rol,
				'extras' => $con,
				'roles'  => array_combine( Catalogo::ROLES_DESTINO, array_map( array( Roles::class, 'label' ), Catalogo::ROLES_DESTINO ) ),
				'url'    => $this->url( 'accesos', array( 'vista' => 'personas' ) ),
			)
		);
	}

	private function persona( \WP_User $user ): string {
		$yo     = wp_get_current_user();
		$mapa   = Concesiones::mapa( $user );
		$quien  = array_unique( array_merge( array( $user->ID ), array_column( $mapa, 'por' ) ) );
		$nombre = $this->nombres( $quien );
		$tiene  = array_map( '__return_true', $mapa );
		$sin    = array(); // permiso => lo que le falta antes
		foreach ( Catalogo::todos() as $p ) {
			if ( ! isset( $mapa[ $p ] ) && ! Catalogo::cumple_requisitos( $p, $tiene ) ) {
				$sin[ $p ] = Catalogo::texto_requisitos( $p );
			}
		}
		return $this->tpl(
			'accesos/persona',
			array(
				'user'    => $user,
				'nombre'  => $nombre[ $user->ID ] ?? '',
				'roles'   => implode( ', ', array_map( array( Roles::class, 'label' ), array_values( array_intersect( Catalogo::ROLES_DESTINO, (array) $user->roles ) ) ) ),
				'mapa'    => $mapa,
				'nombres' => $nombre,
				'sin'     => $sin,
				'soy_yo'  => $yo->ID === $user->ID,
				'modulos' => Catalogo::MODULOS,
				'hoy'     => wp_date( 'Y-m-d' ),
				'url'     => $this->url( 'accesos', array( 'vista' => 'personas', 'usuario' => (string) $user->ID ) ),
				'volver'  => $this->url( 'accesos', array( 'vista' => 'personas' ) ),
			)
		);
	}

	// -------------------------------------------------------------- historial

	private function historial(): string {
		$accion  = isset( Auditoria::acciones()[ $this->get( 'accion' ) ] ) ? $this->get( 'accion' ) : '';
		$objetivo = (int) $this->get( 'persona' );
		$permiso = Catalogo::existe( $this->get( 'permiso' ) ) ? $this->get( 'permiso' ) : '';
		$periodo = in_array( $this->get( 'periodo' ), array( '30', '365' ), true ) ? (int) $this->get( 'periodo' ) : 0;
		$filtros = array(
			'accion'   => $accion,
			'objetivo' => $objetivo,
			'permiso'  => $permiso,
			'desde'    => $periodo ? wp_date( 'Y-m-d', strtotime( '-' . $periodo . ' days' ) ) : '',
		);
		$actor   = (int) $this->get( 'actor' );
		$buscar  = mb_strtolower( remove_accents( $this->get( 'q' ) ) );
		$todas   = Auditoria::listado();
		$filas   = Auditoria::listado( $filtros );
		// Detalle de cada fila (caducidad y motivo): se muestra, se ordena y se busca por él.
		$detalle = static function ( array $f ): string {
			$d = array();
			if ( $f['caduca'] ) {
				$d[] = sprintf( /* translators: %s: text */ __( 'until %s', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), wp_date( 'd/m/Y', strtotime( $f['caduca'] . ' 12:00' ) ) );
			} elseif ( Auditoria::CONCEDE === $f['accion'] ) {
				$d[] = __( 'no expiry', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
			}
			if ( '' !== $f['motivo'] ) {
				$d[] = $f['motivo'];
			}
			return implode( ' · ', $d );
		};
		if ( $actor ) {
			$filas = array_values( array_filter( $filas, static fn( $f ) => (int) $f['actor'] === $actor ) );
		}
		// Personas con algo en el historial (para el desplegable) y sus nombres.
		$ids     = array();
		foreach ( $todas as $f ) {
			$ids[] = (int) $f['objetivo'];
		}
		$ids     = array_values( array_unique( array_filter( $ids ) ) );
		$actores = array_values( array_unique( array_filter( array_map( static fn( $f ) => (int) $f['actor'], $todas ) ) ) );
		$todos_n = array_unique( array_merge( $ids, $actores, array_map( fn( $f ) => (int) $f['actor'], $filas ) ) );
		$nombres = $this->nombres( $todos_n );
		$cuenta  = static function ( int $uid ) use ( $nombres ): string {
			if ( ! $uid ) {
				return __( 'Automatic', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
			}
			$u = get_userdata( $uid );
			if ( ! $u ) {
				/* translators: %d: account number */
				return sprintf( /* translators: %d: number */ __( 'Account deleted (%d)', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $uid );
			}
			return isset( $nombres[ $uid ] ) ? $nombres[ $uid ] . ' (' . $u->user_login . ')' : $u->user_login;
		};
		if ( '' !== $buscar ) {
			$filas = array_values( array_filter( $filas, static fn( $f ) => str_contains( mb_strtolower( remove_accents( $detalle( $f ) ) ), $buscar ) ) );
		}
		$tabla   = new Tabla(
			array(
				'fecha'   => static fn( $f ) => $f['creado'],
				'actor'   => static fn( $f ) => $cuenta( (int) $f['actor'] ),
				'accion'  => static fn( $f ) => ( Auditoria::acciones()[ $f['accion'] ] ?? $f['accion'] ),
				'persona' => static fn( $f ) => (int) $f['objetivo'] ? $cuenta( (int) $f['objetivo'] ) : Roles::label( $f['rol'] ),
				'permiso' => static fn( $f ) => Catalogo::existe( $f['permiso'] ) ? Catalogo::descripcion( $f['permiso'] ) : $f['permiso'],
				'detalle' => static fn( $f ) => $detalle( $f ),
			),
			'fecha',
			'desc'
		);
		$total   = count( $filas );
		$pagina  = $tabla->aplicar( $filas );
		$opciones_personas = array();
		foreach ( $ids as $uid ) {
			$opciones_personas[ $uid ] = $cuenta( $uid );
		}
		asort( $opciones_personas );
		$opciones_actores = array();
		foreach ( $actores as $uid ) {
			$opciones_actores[ $uid ] = $cuenta( $uid );
		}
		asort( $opciones_actores );
		return $this->tpl(
			'accesos/historial',
			array(
				'filas'    => $pagina,
				'total'    => $total,
				'tabla'    => $tabla,
				'cuenta'   => $cuenta,
				'accion'   => $accion,
				'persona'  => $objetivo,
				'actor'    => $actor,
				'actores'  => $opciones_actores,
				'q'        => $this->get( 'q' ),
				'detalle'  => $detalle,
				'permiso'  => $permiso,
				'periodo'  => $periodo,
				'personas' => $opciones_personas,
				'url'      => $this->url( 'accesos', array( 'vista' => 'historial' ) ),
			)
		);
	}

	// -------------------------------------------------------------------- POST

	public function handle_post(): void {
		if ( ! current_user_can( Catalogo::CAP_GESTION ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), 403 );
		}
		$accion = $this->post( 'asde_action' );
		$yo     = wp_get_current_user();

		if ( 'accesos_matriz' === $accion ) {
			check_admin_referer( 'asde_accesos_matriz' );
			$enviado  = isset( $_POST['perm'] ) && is_array( $_POST['perm'] ) ? wp_unslash( $_POST['perm'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- el nonce se ha comprobado arriba; solo se mira si cada casilla está marcada y los códigos se validan contra el catálogo
			$deseado  = array();
			foreach ( array_intersect( Catalogo::ROLES, $this->post_array( 'roles' ) ) as $rol ) { // Solo los roles que el formulario enseñaba: lo no enviado no se toca.
				foreach ( Catalogo::todos() as $p ) {
					$deseado[ $rol ][ $p ] = ! empty( $enviado[ $rol ][ $p ] );
				}
			}
			$r = PermisosRol::guardar( $deseado, $yo );
			foreach ( $r['avisos'] as $a ) {
				Notices::add( 'warning', esc_html( $a ) );
			}
			Notices::add( 'success', $r['cambios'] ? esc_html( sprintf( /* translators: %d: number */ __( 'Permissions saved: %d changes.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $r['cambios'] ) ) : esc_html( __( 'There was nothing to change.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) );
			$this->redirect( $this->url( 'accesos', array( 'vista' => 'matriz' ) ) );
		}

		if ( 'accesos_restaurar' === $accion ) {
			check_admin_referer( 'asde_accesos_restaurar' );
			$n = PermisosRol::restaurar( $this->post( 'rol' ), $yo );
			if ( $n < 0 ) {
				Notices::add( 'error', esc_html( __( 'You cannot restore your own role: it would give you back permissions that had been removed. Another person must do it.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) );
			} else {
				Notices::add( 'success', $n ? esc_html( __( 'Role restored to the default permissions.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) : esc_html( __( 'That role already had the default permissions.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) );
			}
			$this->redirect( $this->url( 'accesos', array( 'vista' => 'matriz' ) ) );
		}

		$uid    = (int) $this->post( 'usuario' );
		$volver = $this->url( 'accesos', array( 'vista' => 'personas', 'usuario' => (string) $uid ) );

		if ( 'accesos_conceder' === $accion ) {
			check_admin_referer( 'asde_accesos_conceder_' . $uid );
			$caduca = 'fecha' === $this->post( 'caduca_tipo' ) ? $this->post( 'caduca' ) : null;
			if ( 'fecha' === $this->post( 'caduca_tipo' ) && '' === (string) $caduca ) {
				Notices::add( 'error', esc_html( __( 'Choose the date until which the permission is valid, or "No expiry".', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) );
				$this->redirect( $volver );
			}
			$r = Concesiones::conceder( $yo, $uid, $this->post( 'permiso' ), $caduca, $this->post( 'motivo' ) );
			is_wp_error( $r ) ? Notices::add( 'error', esc_html( $r->get_error_message() ) ) : Notices::add( 'success', esc_html( __( 'Permission granted.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) );
			$this->redirect( $volver );
		}

		if ( 'accesos_retirar' === $accion ) {
			$id = (int) $this->post( 'concesion' );
			check_admin_referer( 'asde_accesos_retirar_' . $id );
			$r = Concesiones::revocar( $yo, $id, $this->post( 'motivo' ) );
			is_wp_error( $r ) ? Notices::add( 'error', esc_html( $r->get_error_message() ) ) : Notices::add( 'success', esc_html( __( 'Permission withdrawn.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ) );
			$this->redirect( $volver );
		}

		Notices::add( 'error', __( 'Invalid request.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		$this->redirect( $this->url( 'accesos' ) );
	}
}
