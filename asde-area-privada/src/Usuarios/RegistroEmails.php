<?php
namespace AsdeBalears\AreaPrivada\Usuarios;

use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Domain\GrupoInvitaciones;
use AsdeBalears\AreaPrivada\Domain\Organizacion;
use AsdeBalears\AreaPrivada\Emails\Personalizacion;
use AsdeBalears\AreaPrivada\Frontend\Pages;
use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;
use AsdeBalears\AreaPrivada\Idiomas\Idioma;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- tablas propias del plugin ({prefix}asde_*): no hay función de WordPress para ellas y los datos cambian en cada petición, no se cachean.

/**
 * Registro de los emails que envía el área privada ({prefix}asde_emails): cuándo,
 * a qué usuario, de qué tipo y si salió o no (con el error del servidor de correo).
 *
 * Sin datos personales en claro: el destino se guarda enmascarado (ma***@gm***.com)
 * y del contenido solo lo necesario para reconstruirlo (usuario, roles, grupo…);
 * el nombre se vuelve a leer del CRM al verlo. El enlace personal NO se guarda
 * nunca: da acceso a la cuenta.
 *
 * "Enviado" significa que el servidor de correo lo aceptó; no garantiza que no
 * acabe en la carpeta de spam del destinatario.
 */
final class RegistroEmails {

	public const ENVIADO   = 'enviado';
	public const ERROR     = 'error';
	public const SIN_EMAIL = 'sin_email';

	/** Etiquetas traducidas al idioma de WordPress (doc 62). @return array<array-key, mixed> */
	public static function estados(): array {
		return array(
		self::ENVIADO   => __( 'Sent', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::ERROR     => __( 'Error sending', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::SIN_EMAIL => __( 'No email in the CRM', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
	);
	}

	/** Aviso a quien pidió el acceso cuando se rechaza su solicitud (no tiene usuario). */
	public const RECHAZO = 'rechazo';

	/** Confirmación de una autorización SEPA o aviso previo de un cargo. */
	public const SEPA = 'sepa';

	/** Aviso a Tesorería de una lista de compra de material pendiente de su visto bueno (v0.19, doc 32). */
	public const COMPRA = 'compra';

	/** Aviso de una baja dada desde la web, a Tesorería y a la familia (v0.23.1, doc 34). */
	public const BAJA = 'baja';

	/** Aviso a quien pidió una lista de compra: Tesorería la ha aprobado o rechazado (v0.30). */
	public const COMPRA_REVISADA = 'compra_revisada';
	public const REINTEGRO = 'reintegro';

	/** Emails de la lista de espera: confirmar, enlaces, caducidad y mensajes del grupo (v0.32, doc 39). */
	public const LISTA_ESPERA = 'lista_espera';

	/** Avisos de los eventos (v0.35, doc 43): publicación, confirmación, plaza libre, recordatorio y cancelación. */
	public const EVENTOS = 'eventos';

	/** Avisos de la tienda (v0.39, doc 48): pedido recibido, pago validado y pedido entregado. */
	public const TIENDA = 'tienda';

	/** Invitación a dar de alta un grupo (v0.50, modo Oficina). */
	public const INVITACION_GRUPO = 'invitacion_grupo';

	/** Resultado de la revisión de un alta de grupo: aprobada o rechazada (v0.50, modo Oficina). */
	public const ALTA_GRUPO = 'alta_grupo';

	/** Etiquetas traducidas al idioma de WordPress (doc 62). @return array<array-key, mixed> */
	public static function tipos(): array {
		return array(
		Invitacion::ALTA      => __( 'Invitation', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		Invitacion::RESET     => __( 'Recover password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::RECHAZO         => __( 'Request rejected', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::SEPA            => __( 'SEPA direct debit', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::COMPRA          => __( 'Equipment shopping list', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::COMPRA_REVISADA => __( 'Shopping list reviewed', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::REINTEGRO       => __( 'Reimbursement', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::BAJA            => __( 'Withdrawal notice', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::LISTA_ESPERA    => __( 'Waiting list', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::EVENTOS         => __( 'Events', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::TIENDA          => __( 'Shop', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::INVITACION_GRUPO => __( 'Group invitation', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		self::ALTA_GRUPO       => __( 'Group registration', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
	);
	}

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'asde_emails';
	}

	public static function install_table(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t       = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $t (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				grupo varchar(3) NOT NULL DEFAULT '',
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				login varchar(60) NOT NULL DEFAULT '',
				tipo varchar(20) NOT NULL,
				destino varchar(100) NOT NULL DEFAULT '',
				asunto varchar(200) NOT NULL DEFAULT '',
				estado varchar(12) NOT NULL,
				error varchar(255) NOT NULL DEFAULT '',
				datos text NULL,
				autor_id bigint(20) unsigned NOT NULL DEFAULT 0,
				creado datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY grupo_creado (grupo, creado),
				KEY user_id (user_id)
			) $charset;"
		);
	}

	/**
	 * Envía un email y devuelve '' si el servidor de correo lo acepta o, si no, el motivo (lo da
	 * PHPMailer por wp_mail_failed). Lo usan todos los avisos, que después lo apuntan con registrar().
	 */
	public static function enviar( string $email, string $asunto, string $html, array $headers = array( 'Content-Type: text/html; charset=UTF-8' ) ): string {
		$error   = '';
		$captura = static function ( $e ) use ( &$error ) {
			$error = is_wp_error( $e ) ? $e->get_error_message() : __( 'Unknown error', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
		};
		add_action( 'wp_mail_failed', $captura );
		$ok = wp_mail( $email, $asunto, $html, $headers );
		remove_action( 'wp_mail_failed', $captura );
		return $ok ? '' : ( $error ?: __( 'The mail server did not accept the email.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
	}

	/**
	 * @param \WP_User|null        $user  Null en los avisos a quien aún no tiene cuenta (solicitud rechazada).
	 * @param array<string, mixed> $datos Solo lo no personal: roles, grupo, días, autor_id.
	 */
	public static function registrar( ?\WP_User $user, string $tipo, string $destino, string $asunto, string $estado, string $error = '', array $datos = array() ): int {
		global $wpdb;
		$wpdb->insert(
			self::table(),
			array(
				'grupo'    => Grupo::numero(),
				'user_id'  => $user ? $user->ID : 0,
				'login'    => $user ? $user->user_login : ( isset( $datos['solicitud'] ) ? 'solicitud ' . (int) $datos['solicitud'] : '' ),
				'tipo'     => $tipo,
				'destino'  => mb_substr( $destino, 0, 100 ),
				'asunto'   => mb_substr( $asunto, 0, 200 ),
				'estado'   => $estado,
				'error'    => mb_substr( wp_strip_all_tags( $error ), 0, 255 ),
				'datos'    => wp_json_encode( $datos ),
				'autor_id' => get_current_user_id(),
				'creado'   => current_time( 'mysql', true ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/** Del grupo en el que se trabaja. */
	public static function obtener( int $id ): ?array {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d AND grupo = %s', self::table(), $id, Grupo::numero() ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $r ?: null;
	}

	/** @return array<int, array> user_id => último email de cada usuario (del grupo). */
	public static function ultimos( array $user_ids ): array {
		global $wpdb;
		$ids = array_values( array_filter( wp_parse_id_list( $user_ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		$in  = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$sql = 'SELECT e.* FROM %i e INNER JOIN (SELECT user_id, MAX(id) AS id FROM %i'
			. " WHERE grupo = %s AND user_id IN ($in) GROUP BY user_id) u ON u.id = e.id";
		$out = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( self::table(), self::table(), Grupo::numero() ), $ids ) ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$out[ (int) $r['user_id'] ] = $r;
		}
		return $out;
	}

	/** @return array[] Todos los del grupo (más recientes primero), opcionalmente de un usuario o un estado. */
	public static function listado( int $user_id = 0, string $estado = '', string $tipo = '', string $texto = '', string $desde = '', string $hasta = '' ): array {
		global $wpdb;
		// Consulta fija: cada filtro opcional va como valor (0 o '' lo dejan sin efecto) (v0.26.2, Plugin Check).
		$e     = isset( self::estados()[ $estado ] ) ? $estado : '';
		$t     = isset( self::tipos()[ $tipo ] ) ? $tipo : '';
		$q     = '' !== $texto ? '%' . $wpdb->esc_like( $texto ) . '%' : '';
		$desde = self::dia_utc( $desde, 0 ) ?: '1970-01-01 00:00:00'; // Sin fecha, sin límite (una cadena vacía no vale como DATETIME).
		$hasta = self::dia_utc( $hasta, 1 ) ?: '9999-12-31 23:59:59';
		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT * FROM %i WHERE grupo = %s'
				. ' AND ( %d = 0 OR user_id = %d )'
				. " AND ( %s = '' OR estado = %s )"
				. " AND ( %s = '' OR tipo = %s )"
				. " AND ( %s = '' OR asunto LIKE %s OR destino LIKE %s OR login LIKE %s )"
				. ' AND creado >= %s AND creado < %s'
				. ' ORDER BY id DESC LIMIT 5000',
				self::table(),
				Grupo::numero(),
				$user_id,
				$user_id,
				$e,
				$e,
				$t,
				$t,
				$q,
				$q,
				$q,
				$q,
				$desde,
				$hasta
			),
			ARRAY_A
		);
	}

	/** Un día (Y-m-d, hora del sitio) como instante UTC de su comienzo (+$dias días); '' si no es una fecha. */
	private static function dia_utc( string $dia, int $dias ): string {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dia ) || ! strtotime( $dia ) ) {
			return '';
		}
		return get_gmt_from_date( gmdate( 'Y-m-d', strtotime( $dia . ' UTC' ) + $dias * DAY_IN_SECONDS ) . ' 00:00:00' );
	}

	/**
	 * Vuelve a componer el email tal como se envió (misma plantilla y datos), con
	 * el nombre leído ahora del CRM y el enlace personal sustituido.
	 */
	public static function vista_previa( array $fila ): string {
		$datos = json_decode( (string) $fila['datos'], true );
		$datos = is_array( $datos ) ? $datos : array();
		$idioma = Idioma::por_defecto();
		if ( self::RECHAZO === $fila['tipo'] ) {
			$s = ! empty( $datos['solicitud'] ) ? Solicitudes::obtener( (int) $datos['solicitud'] ) : null;
			$idioma = $s && Idioma::es_valido( $s['datos']['idioma'] ?? null ) ? (string) $s['datos']['idioma'] : $idioma;
		} elseif ( ! empty( $fila['user_id'] ) ) {
			$idioma = Idioma::de_usuario( (int) $fila['user_id'] );
		}
		return Idioma::en( $idioma, static fn() => self::componer_vista_previa( $fila ) );
	}

	private static function componer_vista_previa( array $fila ): string {
		$datos = json_decode( (string) $fila['datos'], true );
		$datos = is_array( $datos ) ? $datos : array();
		if ( self::RECHAZO === $fila['tipo'] ) {
			// El nombre de quien pidió se lee de la solicitud mientras se conserve (30 días); después, sin saludo.
			$s = ! empty( $datos['solicitud'] ) ? Solicitudes::obtener( (int) $datos['solicitud'] ) : null;
			return EmailRechazo::html( $s ? EmailRechazo::saludo( $s ) : '', (string) ( $datos['grupo'] ?? '' ), (string) ( $datos['contacto'] ?? '' ) );
		}
		$user  = get_userdata( (int) $fila['user_id'] );
		if ( self::EVENTOS === $fila['tipo'] ) {
			$user = ! empty( $fila['user_id'] ) ? get_userdata( (int) $fila['user_id'] ) : false;
			return \AsdeBalears\AreaPrivada\Eventos\Avisos::html( $datos, $user ? Contacto::saludo( $user ) : '' );
		}
		if ( self::TIENDA === $fila['tipo'] ) {
			return \AsdeBalears\AreaPrivada\Tienda\Avisos::html( $datos, $user ? Contacto::saludo( $user ) : '' );
		}
		if ( self::REINTEGRO === $fila['tipo'] ) {
			return \AsdeBalears\AreaPrivada\Reintegros\Avisos::html( $datos, $user ? Contacto::saludo( $user ) : '' );
		}
		if ( self::COMPRA === $fila['tipo'] ) {
			$lista = \AsdeBalears\AreaPrivada\Inventario\ComprasTable::obtener( (int) ( $datos['lista'] ?? 0 ) );
			return $lista ? \AsdeBalears\AreaPrivada\Inventario\AvisoTesoreria::html( $lista, $user ? Contacto::saludo( $user ) : '' ) : '';
		}
		if ( self::COMPRA_REVISADA === $fila['tipo'] ) {
			return \AsdeBalears\AreaPrivada\Inventario\AvisoRevision::vista_previa( $datos, $user ? Contacto::saludo( $user ) : '' );
		}
		if ( self::BAJA === $fila['tipo'] ) {
			return AvisoBaja::vista_previa( $datos, $user ? Contacto::saludo( $user ) : '' );
		}
		if ( self::SEPA === $fila['tipo'] ) {
			return \AsdeBalears\AreaPrivada\Sepa\Avisos::html( $datos, $user ? Contacto::saludo( $user ) : '' );
		}
		// Estos tres van a quien aún no tiene cuenta: antes caían en la plantilla de la invitación de acceso (v0.57).
		if ( self::LISTA_ESPERA === $fila['tipo'] ) {
			return \AsdeBalears\AreaPrivada\ListaEspera\Avisos::vista_previa( $datos );
		}
		if ( self::INVITACION_GRUPO === $fila['tipo'] ) {
			return TemplateLoader::render(
				'email/invitacion-grupo',
				array(
					'organizacion' => Organizacion::nombre(),
					'url'          => GrupoInvitaciones::url( 'ENLACE-PERSONAL-NO-GUARDADO' ),
					'dias'         => (int) ( $datos['dias'] ?? GrupoInvitaciones::DIAS ),
				)
			);
		}
		if ( self::ALTA_GRUPO === $fila['tipo'] ) {
			return TemplateLoader::render(
				'email/alta-grupo-resultado',
				array(
					'organizacion' => Organizacion::nombre(),
					'grupo'        => (string) ( $datos['grupo'] ?? '' ) ?: __( 'your group', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
					'aprobada'     => ! empty( $datos['aprobada'] ),
				)
			);
		}
		$autor = ! empty( $datos['autor_id'] ) ? get_userdata( (int) $datos['autor_id'] ) : null;
		$tipo  = in_array( $fila['tipo'], array( Invitacion::ALTA, Invitacion::RESET ), true ) ? $fila['tipo'] : Invitacion::ALTA;
		// Si salió con el texto personalizado del grupo, la vista previa lo enseña (con el texto que tenga ahora).
		if ( ! empty( $datos['propio'] ) ) {
			$propio = Personalizacion::previsualizar_con(
				(string) $datos['propio'],
				array(
					'saludo'       => $user && Contacto::saludo( $user ) ? sprintf( /* translators: %s: text */ __( 'Hello, %s:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), Contacto::saludo( $user ) ) : __( 'Hello:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
					'nombre'       => $user ? Contacto::saludo( $user ) : '',
					'usuario'      => (string) $fila['login'],
					'roles'        => implode( ', ', array_map( 'strval', (array) ( $datos['roles'] ?? array() ) ) ),
					'dias'         => (string) (int) ( $datos['dias'] ?? Invitacion::DIAS ),
					'grupo'        => (string) ( $datos['grupo'] ?? '' ),
					'enlace_url'   => Pages::url( 'activar', array( 'u' => (int) $fila['user_id'], 't' => 'ENLACE-PERSONAL-NO-GUARDADO' ) ),
					'enlace_boton' => Invitacion::RESET === $tipo ? __( 'Choose a new password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) : __( 'Activate my account', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				)
			);
			if ( $propio ) {
				return $propio['html'];
			}
		}
		return TemplateLoader::render(
			'email/invitacion',
			array(
				'tipo'   => $tipo,
				'nombre' => $user ? Contacto::saludo( $user ) : '',
				'login'  => (string) $fila['login'],
				'roles'  => array_map( 'strval', (array) ( $datos['roles'] ?? array() ) ),
				'grupo'  => (string) ( $datos['grupo'] ?? '' ),
				'autor'  => $autor && Invitacion::ALTA === $tipo ? Contacto::saludo( $autor ) : '',
				'url'    => Pages::url(
					'activar',
					array(
						'u' => (int) $fila['user_id'],
						't' => 'ENLACE-PERSONAL-NO-GUARDADO',
					)
				),
				'dias'   => (int) ( $datos['dias'] ?? Invitacion::DIAS ),
				'bienvenida' => ! empty( $datos['bienvenida'] ),
			)
		);
	}
}
