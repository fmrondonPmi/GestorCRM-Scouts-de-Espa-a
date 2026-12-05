<?php
namespace AsdeBalears\AreaPrivada\Emails;

use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Frontend\Colores;
use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;

defined( 'ABSPATH' ) || exit;

/**
 * Personalización de los emails del grupo (Datos del grupo → «Personalización de emails»).
 *
 * Cada mensaje del catálogo tiene un asunto y un cuerpo por defecto (los de siempre). Coordinación puede
 * cambiarlos: lo que escribe se guarda en la opción `asde_ap_emails_<grupo>` ( clave => asunto + cuerpo ) y,
 * mientras exista, el email sale con ese asunto y ese cuerpo dentro de la misma cabecera de colores de los demás.
 *
 * El cuerpo es HTML sencillo (párrafos, negrita, cursiva, subrayado, listas y enlaces) que escribe el editor
 * visual de `assets/js/editor-email.js`; nunca se enseña ni se pide el código. Se limpia al guardar y al enviar.
 * Los textos entre llaves ({nombre}, {enlace}…) se sustituyen al enviar.
 *
 * El texto personalizado es uno solo: sale igual para todos los idiomas.
 */
final class Personalizacion {

	/** Mensajes cuyo cuerpo no puede salir sin el botón con el enlace personal (sin él, la persona no podría entrar). */
	private const CON_ENLACE = array( 'invitacion', 'recuperar', 'bienvenida' );

	public const MAX_ASUNTO = 200;
	public const MAX_CUERPO = 8000;

	public static function opcion( ?string $grupo = null ): string {
		return 'asde_ap_emails_' . sanitize_key( $grupo ?? Grupo::numero() );
	}

	/**
	 * Mensajes que se pueden personalizar.
	 *
	 * @return array<string, array{etiqueta:string, donde:string, asunto:string, cuerpo:string, variables:array<string,string>, boton:string}>
	 */
	public static function catalogo(): array {
		$p = '<p>%s</p>';
		$v = array(
			'saludo'  => __( 'Greeting (“Hello, Ana:” or “Hello:”)', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'nombre'  => __( 'First name of the person', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'grupo'   => __( 'Group name', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'usuario' => __( 'Username to sign in', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'roles'   => __( 'Role or roles given', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'dias'    => __( 'Days the link lasts', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'enlace'  => __( 'Button with the personal link', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			'url'     => __( 'Address of the personal link, as text', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		);
		$sin = static fn( array $a, array $quitar ): array => array_diff_key( $a, array_flip( $quitar ) );

		return array(
			'invitacion'  => array(
				'etiqueta'  => __( 'Invitation to the private area', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'donde'     => __( 'It goes to the person who has just been given access, from “Give access” (Secretary\'s office or Coordination). The email is the one in their CRM record.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'asunto'    => __( '[{grupo}] Activate your access to the private area', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'cuerpo'    => sprintf( $p, '{saludo}' )
					. sprintf( $p, __( 'You have been given access to the private area of <strong>{grupo}</strong> as <strong>{roles}</strong>.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'Your username to sign in is: <strong>{usuario}</strong>. You can also sign in by typing this email address instead of the username.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'To activate your account and choose your password, press the button:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. '<p>{enlace}</p>'
					. sprintf( $p, __( 'The link is personal, single-use and expires in {dias} days. If you were not expecting this email, you can ignore it.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
				'variables' => $v,
				'boton'     => __( 'Activate my account', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			),
			'bienvenida'  => array(
				'etiqueta'  => __( 'Welcome after an approved request', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'donde'     => __( 'It goes to whoever asked for access when the group approves the request (“Access requests”). It carries the link to choose their password.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'asunto'    => __( '[{grupo}] Welcome to the private area: choose your password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'cuerpo'    => sprintf( $p, '{saludo}' )
					. sprintf( $p, __( '<strong>Welcome to the private area of {grupo}!</strong>', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'We have checked your access request and it has been approved. From the private area you can view and keep your details up to date.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'From now on the account <strong>{usuario}</strong> signs in with this email address (or with that username). Press the button to choose your password:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. '<p>{enlace}</p>'
					. sprintf( $p, __( 'The link is personal, single-use and expires in {dias} days. If you were not expecting this email, you can ignore it.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
				'variables' => $v,
				'boton'     => __( 'Choose a new password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			),
			'recuperar'   => array(
				'etiqueta'  => __( 'Recover the password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'donde'     => __( 'It goes to the person who asks to recover their password from “Recover password” on the sign-in page, or to whom the group sends a new link.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'asunto'    => __( '[{grupo}] Choose a new password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'cuerpo'    => sprintf( $p, '{saludo}' )
					. sprintf( $p, __( 'We have received a request to choose a new password for the user <strong>{usuario}</strong> (with which you can also sign in using this email address).', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'Press the button to choose it:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. '<p>{enlace}</p>'
					. sprintf( $p, __( 'The link is personal, single-use and expires in {dias} days. If you were not expecting this email, you can ignore it.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
				'variables' => $v,
				'boton'     => __( 'Choose a new password', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
			),
			'rechazo'     => array(
				'etiqueta'  => __( 'Access request rejected', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'donde'     => __( 'It goes to whoever asked for access when the group rejects their request. It goes to the email they wrote in the request. The reason noted by the reviewer is never sent.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'asunto'    => __( '[{grupo}] About your request for access to the private area', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
				'cuerpo'    => sprintf( $p, '{saludo}' )
					. sprintf( $p, __( 'We have reviewed your request for access to the private area of <strong>{grupo}</strong> and, with the details you sent us, <strong>we have not been able to give you access</strong>.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'This is usually because some detail does not match the member\'s record or because the record is not up to date. If you think this is a mistake, or want to try again, contact us at {contacto}, with the member\'s name and your relationship to them (mother, father, guardian or the member themselves).', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) )
					. sprintf( $p, __( 'If you did not request this access, you can ignore this email.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
				'variables' => $sin( $v, array( 'usuario', 'roles', 'dias', 'enlace', 'url' ) ) + array( 'contacto' => __( 'Group contact email', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
				'boton'     => '',
			),
		);
	}

	/** Personalizaciones guardadas del grupo. @return array<string, array{asunto:string, cuerpo:string}> */
	public static function guardadas( ?string $grupo = null ): array {
		$o   = get_option( self::opcion( $grupo ), array() );
		$out = array();
		foreach ( is_array( $o ) ? $o : array() as $clave => $m ) {
			if ( isset( self::catalogo()[ $clave ] ) && is_array( $m ) && '' !== trim( (string) ( $m['cuerpo'] ?? '' ) ) ) {
				$out[ (string) $clave ] = array(
					'asunto' => (string) ( $m['asunto'] ?? '' ),
					'cuerpo' => (string) $m['cuerpo'],
				);
			}
		}
		return $out;
	}

	/** HTML permitido en el cuerpo: lo que sabe escribir el editor, nada más. @return array<string, array<string, bool>> */
	public static function etiquetas_permitidas(): array {
		return array(
			'p'      => array(),
			'br'     => array(),
			'strong' => array(),
			'b'      => array(), // El navegador escribe <b> e <i> con las órdenes de negrita y cursiva.
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'h2'     => array(),
			'a'      => array( 'href' => true ),
		);
	}

	/**
	 * Limpia el cuerpo que manda el editor: solo las etiquetas permitidas, los enlaces solo http(s), mailto o
	 * las llaves ({url}), y texto suelto dentro de un párrafo.
	 */
	public static function limpiar_cuerpo( string $html ): string {
		$html = wp_kses( $html, self::etiquetas_permitidas(), array( 'http', 'https', 'mailto' ) );
		// Los navegadores envuelven a veces el texto en <div>: wp_kses ya los quita; lo suelto va en un párrafo.
		$html = trim( (string) preg_replace( '/(<p><\/p>|<p>\s*<br\s*\/?>\s*<\/p>)+$/i', '', $html ) );
		if ( '' !== $html && ! preg_match( '/^\s*<(p|ul|ol|h2)\b/i', $html ) ) {
			// El texto suelto del principio va en su párrafo; lo que sigue (ya con bloques) se deja como está.
			if ( preg_match( '/^(.*?)(<(?:p|ul|ol|h2)\b.*)$/is', $html, $m ) ) {
				$html = '<p>' . trim( $m[1] ) . '</p>' . $m[2];
			} else {
				$html = '<p>' . $html . '</p>';
			}
		}
		return $html;
	}

	/** @return string|\WP_Error Mensaje de error si no se puede guardar. */
	public static function guardar( string $clave, string $asunto, string $cuerpo ) {
		$cat = self::catalogo();
		if ( ! isset( $cat[ $clave ] ) ) {
			return new \WP_Error( 'asde_email', __( 'That message does not exist.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$asunto = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $asunto ) ) );
		$cuerpo = self::limpiar_cuerpo( $cuerpo );
		if ( '' === $asunto ) {
			return new \WP_Error( 'asde_email', __( 'Write a subject.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		if ( '' === trim( wp_strip_all_tags( $cuerpo ) ) ) {
			return new \WP_Error( 'asde_email', __( 'Write the message.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		if ( mb_strlen( $asunto ) > self::MAX_ASUNTO || mb_strlen( $cuerpo ) > self::MAX_CUERPO ) {
			return new \WP_Error( 'asde_email', __( 'The message is too long.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		if ( in_array( $clave, self::CON_ENLACE, true ) && ! str_contains( $cuerpo, '{enlace}' ) && ! str_contains( $cuerpo, '{url}' ) ) {
			return new \WP_Error( 'asde_email', __( 'The message must include the button with the link ({enlace}) or its address ({url}): without it the person could not sign in.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$todas           = self::guardadas();
		$todas[ $clave ] = array(
			'asunto' => $asunto,
			'cuerpo' => $cuerpo,
		);
		update_option( self::opcion(), $todas, false );
		return $clave;
	}

	/** Vuelve al mensaje de siempre. */
	public static function restaurar( string $clave ): bool {
		$todas = self::guardadas();
		if ( ! isset( $todas[ $clave ] ) ) {
			return false;
		}
		unset( $todas[ $clave ] );
		if ( $todas ) {
			update_option( self::opcion(), $todas, false );
		} else {
			delete_option( self::opcion() );
		}
		return true;
	}

	/**
	 * Sustituye las variables {nombre}… del texto. Los valores se escapan; {enlace} es un botón y va sin escapar.
	 *
	 * @param array<string, string> $vars Valores ya listos (texto plano), salvo 'enlace_html'.
	 */
	private static function sustituir( string $texto, array $vars, bool $html ): string {
		$col   = Colores::para_email();
		$desde = array();
		$a     = array();
		foreach ( $vars as $k => $valor ) {
			if ( 'enlace_boton' === $k || 'enlace_url' === $k ) {
				continue;
			}
			$desde[] = '{' . $k . '}';
			$a[]     = $html ? esc_html( (string) $valor ) : (string) $valor;
		}
		$url = (string) ( $vars['enlace_url'] ?? '' );
		if ( $html ) {
			// Un enlace del texto con {url} o {enlace} como destino (el botón de enlace del editor) apunta al enlace personal.
			$texto = str_replace( array( 'href="{url}"', 'href="{enlace}"' ), 'href="' . esc_url( $url ) . '"', $texto );
		}
		if ( $html && '' !== $url ) {
			$desde[] = '{enlace}';
			$a[]     = '<a href="' . esc_url( $url ) . '" style="display:inline-block;background:' . esc_attr( $col['primary'] ) . ';color:' . esc_attr( $col['on_primary'] ) . ';text-decoration:none;padding:12px 28px;border-radius:4px;font-weight:600;">' . esc_html( (string) ( $vars['enlace_boton'] ?? '' ) ) . '</a>';
			$desde[] = '{url}';
			$a[]     = '<span style="word-break:break-all;">' . esc_html( $url ) . '</span>';
		} else {
			$desde[] = '{enlace}';
			$a[]     = '';
			$desde[] = '{url}';
			$a[]     = '';
		}
		return str_replace( $desde, $a, $texto );
	}

	/**
	 * Asunto y HTML del email si el grupo lo ha personalizado; null si sale el de siempre.
	 *
	 * @param array<string, string> $vars Valores de las variables (texto plano). Para el botón: 'enlace_url' y 'enlace_boton'.
	 * @return array{asunto:string, html:string}|null
	 */
	public static function componer( string $clave, array $vars ): ?array {
		$g = self::guardadas()[ $clave ] ?? null;
		if ( null === $g ) {
			return null;
		}
		$vars += array( 'grupo' => Grupo::nombre() );
		$cuerpo = self::limpiar_cuerpo( $g['cuerpo'] );
		$cuerpo = self::sustituir( $cuerpo, $vars, true );
		return array(
			'asunto' => trim( (string) preg_replace( '/\s+/', ' ', self::sustituir( $g['asunto'], $vars, false ) ) ),
			'html'   => TemplateLoader::render(
				'email/personalizado',
				array(
					'grupo'  => (string) $vars['grupo'],
					'cuerpo' => $cuerpo,
				)
			),
		);
	}

	/**
	 * Cómo se vería el mensaje (el personalizado o, si no lo hay, el de siempre) con datos de ejemplo.
	 *
	 * @return array{asunto:string, html:string}|null
	 */
	public static function previsualizar( string $clave ): ?array {
		$m = self::catalogo()[ $clave ] ?? null;
		if ( null === $m ) {
			return null;
		}
		$grupo = Grupo::nombre();
		$vars  = array(
			'saludo'       => sprintf( /* translators: %s: text */ __( 'Hello, %s:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), 'Ana' ),
			'nombre'       => 'Ana',
			'grupo'        => $grupo,
			'usuario'      => 'ana.garcia',
			'roles'        => 'Scouter',
			'dias'         => '7',
			'contacto'     => 'grupo@example.org',
			'enlace_url'   => '#',
			'enlace_boton' => $m['boton'],
		);
		return self::previsualizar_con( $clave, $vars );
	}

	/**
	 * Como previsualizar() pero con los datos que se le den (el registro de emails los pone reales).
	 *
	 * @param array<string, string> $vars Valores de las variables.
	 * @return array{asunto:string, html:string}|null
	 */
	public static function previsualizar_con( string $clave, array $vars ): ?array {
		$m = self::catalogo()[ $clave ] ?? null;
		if ( null === $m ) {
			return null;
		}
		$g      = self::guardadas()[ $clave ] ?? null;
		$grupo  = (string) ( $vars['grupo'] ?? Grupo::nombre() );
		$cuerpo = self::sustituir( self::limpiar_cuerpo( $g['cuerpo'] ?? $m['cuerpo'] ), $vars, true );
		return array(
			'asunto' => trim( (string) preg_replace( '/\s+/', ' ', self::sustituir( $g['asunto'] ?? $m['asunto'], $vars, false ) ) ),
			'html'   => TemplateLoader::render(
				'email/personalizado',
				array(
					'grupo'  => $grupo,
					'cuerpo' => $cuerpo,
				)
			),
		);
	}
}
