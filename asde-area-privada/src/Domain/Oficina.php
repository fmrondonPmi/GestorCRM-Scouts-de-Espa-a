<?php
namespace AsdeBalears\AreaPrivada\Domain;

use AsdeBalears\AreaPrivada\Audit\Logger;
use AsdeBalears\AreaPrivada\Auth\Ambito;
use AsdeBalears\AreaPrivada\Crm\ClientFactory;
use AsdeBalears\AreaPrivada\Crm\ConnectionResult;
use AsdeBalears\AreaPrivada\Crm\CrmException;
use AsdeBalears\AreaPrivada\Crm\Crypto;
use AsdeBalears\AreaPrivada\Crm\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Credencial del CRM de la oficina federal (v0.50, doc 50 fase 2). Hermana de `Grupos`, pero única:
 * la oficina lee con ella los datos de cualquier grupo (siempre uno cada vez y filtrando por su
 * grupo de seguridad). La contraseña se guarda cifrada y solo la lee `ClientFactory`.
 */
final class Oficina {

	public const OPTION = 'asde_ap_oficina';

	/** Las únicas pantallas del área privada que abre la oficina (fase 4). El resto, aunque tuviera la capability, no. */
	public const PAGINAS = array( 'area', 'personas', 'ficha', 'informes', 'usuarios', 'seguridad' );

	/** @return array{usuario:string, clave_enc:string, estado:string, mensaje:string, probado:int, visibles:int} */
	private static function raw(): array {
		$v = get_option( self::OPTION, array() );
		$v = is_array( $v ) ? $v : array();
		return array(
			'usuario'   => (string) ( $v['usuario'] ?? '' ),
			'clave_enc' => (string) ( $v['clave_enc'] ?? '' ),
			'estado'    => (string) ( $v['estado'] ?? 'sin_probar' ),
			'mensaje'   => (string) ( $v['mensaje'] ?? '' ),
			'probado'   => (int) ( $v['probado'] ?? 0 ),
			'visibles'  => (int) ( $v['visibles'] ?? 0 ),
		);
	}

	/**
	 * Lo que se puede enseñar: nunca la contraseña.
	 *
	 * @return array{usuario:string, tiene_clave:bool, estado:string, mensaje:string, probado:int, visibles:int}
	 */
	public static function datos(): array {
		$r = self::raw();
		return array(
			'usuario'     => $r['usuario'],
			'tiene_clave' => '' !== $r['clave_enc'],
			'estado'      => $r['estado'],
			'mensaje'     => $r['mensaje'],
			'probado'     => $r['probado'],
			'visibles'    => $r['visibles'],
		);
	}

	/**
	 * Solo para `ClientFactory`.
	 *
	 * @return array{usuario:string, clave:string}|null
	 */
	public static function credenciales(): ?array {
		$r = self::raw();
		if ( '' === $r['usuario'] || '' === $r['clave_enc'] ) {
			return null;
		}
		$clave = Crypto::decrypt( $r['clave_enc'] );
		return null === $clave ? null : array(
			'usuario' => $r['usuario'],
			'clave'   => $clave,
		);
	}

	public static function tiene_credencial(): bool {
		return null !== self::credenciales();
	}

	/** Guarda el usuario y, si se escribe, la contraseña (vacía = conservar la guardada). Cambiar algo invalida la última prueba. */
	public static function guardar( string $usuario, ?string $clave ): bool {
		$usuario = trim( $usuario );
		if ( '' === $usuario || mb_strlen( $usuario ) > 120 ) {
			return false;
		}
		$r = self::raw();
		if ( null !== $clave && '' !== $clave ) {
			$r['clave_enc'] = Crypto::encrypt( $clave );
		}
		if ( '' === $r['clave_enc'] ) {
			return false;
		}
		$r['usuario'] = $usuario;
		$r['estado']  = 'sin_probar';
		$r['mensaje'] = '';
		$r['probado'] = 0;
		update_option( self::OPTION, $r, false );
		ClientFactory::olvidar();
		return true;
	}

	/**
	 * La oficina elige el grupo que consulta (fase 3). Solo quien tiene la capability multigrupo, en una web de
	 * oficina y entre los grupos dados de alta: esa lista es la frontera (`Grupo::actual()` la vuelve a validar).
	 */
	public static function cambiar_grupo( int $user_id, string $numero ): bool {
		$user  = get_userdata( $user_id );
		$grupo = Grupos::obtener( $numero );
		if ( ! $user || ! $grupo || ! Organizacion::es_oficina() || ! $user->has_cap( 'asde_multigrupo' ) ) {
			return false;
		}
		update_user_meta( $user_id, Grupo::META_CONTEXTO, $grupo['numero'] );
		ClientFactory::olvidar();
		Ambito::olvidar( $user_id );
		Logger::log( 'oficina_cambio_grupo', 'grupo', $grupo['numero'] );
		return true;
	}

	/**
	 * Lee los Grupos Scouts que ve la credencial y los da de alta (o baja) en esta web (v0.67). Solo lectura.
	 *
	 * @return array{altas:int, bajas:int, total:int}|null null si no hay credencial o el CRM no responde (no se toca nada).
	 */
	public static function sincronizar_grupos(): ?array {
		$client = ClientFactory::para_oficina();
		if ( ! $client ) {
			return null;
		}
		try {
			$filas = $client->list_entries( 'SecurityGroups', '', array( 'id', 'name', 'numgrupo_c', 'tipoasociacion_c' ), array(), 0, 500 )['entries'];
		} catch ( CrmException $e ) {
			return null;
		}
		$visibles = array();
		foreach ( $filas as $f ) {
			if ( 'GS' !== ( $f['fields']['tipoasociacion_c'] ?? '' ) ) {
				continue;
			}
			$visibles[] = array(
				'id'     => (string) $f['id'],
				'numero' => (string) (int) preg_replace( '/\D/', '', (string) ( $f['fields']['numgrupo_c'] ?? '' ) ),
				'nombre' => (string) ( $f['fields']['name'] ?? '' ),
			);
		}
		ClientFactory::olvidar();
		return Grupos::sincronizar_oficina( $visibles );
	}

	/**
	 * v0.67: la invitación de grupos solo se ofrece en una web de oficina que aún no tiene credencial propia;
	 * con ella, los grupos salen de lo que el CRM le deja ver (`sincronizar_grupos`).
	 */
	public static function invitaciones_activas(): bool {
		return Organizacion::es_oficina() && ! self::tiene_credencial();
	}

	/** Borra la credencial (volver a empezar). */
	public static function olvidar_credencial(): void {
		delete_option( self::OPTION );
		ClientFactory::olvidar();
	}

	/**
	 * Prueba la conexión: entra con la credencial y cuenta los Grupos Scouts que ve. Es solo lectura.
	 * Que la credencial sea de solo lectura en el CRM no se puede comprobar sin escribir: lo confirma la oficina.
	 */
	public static function probar(): ConnectionResult {
		$client   = ClientFactory::para_oficina();
		$visibles = 0;
		if ( ! $client ) {
			$res = ConnectionResult::fail( '' === Settings::url() ? __( 'The CRM URL is missing.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) : __( 'The office\'s CRM username or password is missing.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		} else {
			$res = $client->ping();
			if ( $res->ok ) {
				try {
					$filas           = $client->list_entries( 'SecurityGroups', '', array( 'id', 'name', 'numgrupo_c', 'tipoasociacion_c' ), array(), 0, 500 )['entries'];
					$visibles        = count( array_filter( $filas, static fn( $f ) => 'GS' === ( $f['fields']['tipoasociacion_c'] ?? '' ) ) );
					$sinc            = self::sincronizar_grupos();
					$res->message    = sprintf( /* translators: %d: number */ __( 'Connection successful. The office credential sees %d Scout Groups.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $visibles );
					if ( $sinc ) {
						$res->details[] = sprintf( /* translators: 1: new groups, 2: groups removed */ __( 'Groups added: %1$d. Groups no longer visible and removed: %2$d.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $sinc['altas'], $sinc['bajas'] );
					}
					$res->warnings[] = __( 'The website cannot check that this credential is read-only: confirm it with the office in the CRM.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
				} catch ( CrmException $e ) {
					$res = ConnectionResult::fail( __( 'Connection successful, but the CRM groups could not be read: ', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) . $e->getMessage(), $res->details );
				}
			}
		}
		$r             = self::raw();
		$r['estado']   = $res->ok ? 'ok' : 'error';
		$r['mensaje']  = $res->message;
		$r['probado']  = time();
		$r['visibles'] = $visibles;
		update_option( self::OPTION, $r, false );
		return $res;
	}
}
