<?php
/**
 * Pruebas de la personalización de emails del grupo (Datos del grupo → «Personalización de emails»; entorno LOCAL).
 * Ejecutar desde app/public del site Local:
 *
 *   wp eval-file wp-content/plugins/asde-area-privada/tests/emails-personalizados.php
 *
 * - El catálogo y los mensajes de siempre (sin personalizar nada, no cambia nada).
 * - Guardar: validaciones (asunto, texto, enlace obligatorio), limpieza del HTML (sin scripts ni estilos ni eventos).
 * - Componer: variables sustituidas y escapadas, botón con el enlace, cabecera de colores del grupo.
 * - Restaurar el texto de siempre.
 * - El aviso de solicitud rechazada sale con el texto personalizado.
 * - La pestaña: la ve solo Coordinación; guardar y restaurar con permiso y nonce.
 * Usa el CRM simulado (nada contra el real) y deja la opción de emails del grupo como estaba.
 */
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib/CrmSimulado.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use AsdeBalears\AreaPrivada\Audit\Logger;
use AsdeBalears\AreaPrivada\Auth\Ambito;
use AsdeBalears\AreaPrivada\Crm\Escritura;
use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Domain\Grupos;
use AsdeBalears\AreaPrivada\Emails\Personalizacion;
use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;
use AsdeBalears\AreaPrivada\Frontend\Views\DatosGrupoView;
use AsdeBalears\AreaPrivada\Install\Roles;
use AsdeBalears\AreaPrivada\Usuarios\EmailRechazo;
use AsdeBalears\AreaPrivada\Usuarios\Usuarios;

global $wpdb;
$fails = 0;
$ok    = function ( $cond, string $label ) use ( &$fails ) {
	if ( ! $cond ) {
		++$fails;
	}
	echo ( $cond ? 'OK   ' : 'FAIL ' ), $label, "\n";
};

$grupo = Grupos::por_numero( '684' ) ?? ( array_values( Grupos::todos() )[0] ?? null );
if ( ! $grupo || '' === $grupo['crm_id'] ) {
	exit( "Hace falta un grupo con la conexión al CRM comprobada.\n" );
}
$n = (string) $grupo['numero'];
foreach ( get_users( array( 'search' => 'prueba-em-*', 'search_columns' => array( 'user_login' ) ) ) as $u ) {
	exit( 'Ya existe el usuario ' . $u->user_login . " (¿una ejecución anterior interrumpida?). Bórralo antes de repetir la prueba.\n" );
}

// --- Lo que se restaura al final ---
$opcion    = Personalizacion::opcion( $n );
$antes     = get_option( $opcion, null );
$log_antes = (int) $wpdb->get_var( 'SELECT COALESCE(MAX(id), 0) FROM ' . Logger::table() ); // phpcs:ignore WordPress.DB
$ids       = array();

$cache_externa = wp_using_ext_object_cache( true );
$cortar_crm    = static function ( $pre, $args, $url ) {
	if ( false === $pre && str_contains( (string) $url, '/rest.php' ) ) {
		return new WP_Error( 'prueba', 'CRM real cortado durante la prueba' );
	}
	return $pre;
};
add_filter( 'pre_http_request', $cortar_crm, 2, 3 );
add_filter( 'asde_ap_instantanea_segundos', '__return_zero' );
$P   = array( 'Asde_Prueba_Crm', 'persona' );
$crm = new Asde_Prueba_Crm( array( $P( 95, 'Eva', 'Em Coord', '1990-01-01', 'Scouters' ), $P( 96, 'Ian', 'Em Scouter', '1991-01-01', 'Scouters' ) ), $grupo['crm_id'] );
Grupo::forzar( $grupo );
$crm->activar();
Escritura::usar_para_pruebas( $crm );
delete_option( $opcion );

try {
	echo "== Parte A · Catálogo y mensajes de siempre ==\n";
	$cat = Personalizacion::catalogo();
	$ok( array( 'invitacion', 'bienvenida', 'recuperar', 'rechazo' ) === array_keys( $cat ), 'el catálogo tiene los cuatro mensajes' );
	foreach ( $cat as $clave => $m ) {
		$ok( '' !== $m['etiqueta'] && '' !== $m['donde'] && '' !== $m['asunto'] && '' !== $m['cuerpo'], "«$clave» tiene nombre, dónde se envía, asunto y texto de siempre" );
	}
	$ok( array() === Personalizacion::guardadas( $n ) && null === Personalizacion::componer( 'rechazo', array( 'saludo' => 'x' ) ), 'sin personalizar, no hay nada guardado y el email sale como siempre' );
	$ok( EmailRechazo::html( 'Ana', 'Grupo X', 'a@example.invalid' ) === TemplateLoader::render( 'email/solicitud-rechazada', array( 'nombre' => 'Ana', 'grupo' => 'Grupo X', 'contacto' => 'a@example.invalid' ) ), 'el aviso de rechazo sale con la plantilla de siempre' );

	echo "== Parte B · Guardar y limpiar ==\n";
	$e = Personalizacion::guardar( 'no-existe', 'A', '<p>B</p>' );
	$ok( is_wp_error( $e ), 'un mensaje que no existe no se guarda' );
	$e = Personalizacion::guardar( 'rechazo', '   ', '<p>Texto</p>' );
	$ok( is_wp_error( $e ), 'sin asunto no se guarda' );
	$e = Personalizacion::guardar( 'rechazo', 'Asunto', '<p> </p>' );
	$ok( is_wp_error( $e ), 'sin texto no se guarda' );
	$e = Personalizacion::guardar( 'invitacion', 'Asunto', '<p>Entra aquí, sin enlace</p>' );
	$ok( is_wp_error( $e ) && str_contains( $e->get_error_message(), '{enlace}' ), 'la invitación sin el botón del enlace no se guarda (la persona no podría entrar)' );
	$e = Personalizacion::guardar( 'rechazo', str_repeat( 'a', 300 ), '<p>Texto</p>' );
	$ok( is_wp_error( $e ), 'un asunto demasiado largo no se guarda' );
	$ok( array() === Personalizacion::guardadas( $n ), 'ninguno de los intentos fallidos guardó nada' );

	$sucio = '<p onclick="x()">Hola <strong>{nombre}</strong> <script>alert(1)</script><span style="color:red">rojo</span> <a href="javascript:alert(1)">mal</a> <a href="https://example.invalid/a">bien</a></p><div>suelto</div>';
	$limpio = Personalizacion::limpiar_cuerpo( $sucio );
	$ok( ! str_contains( $limpio, 'script' ) && ! str_contains( $limpio, 'onclick' ) && ! str_contains( $limpio, 'style' ) && ! str_contains( $limpio, 'javascript:' ) && ! str_contains( $limpio, '<span' ) && ! str_contains( $limpio, '<div' ), 'se quitan scripts, eventos, estilos, enlaces javascript:, span y div' );
	$ok( str_contains( $limpio, '<strong>{nombre}</strong>' ) && str_contains( $limpio, 'href="https://example.invalid/a"' ), 'se conserva la negrita, las variables y los enlaces https' );
	$ok( str_starts_with( Personalizacion::limpiar_cuerpo( 'texto suelto' ), '<p>' ), 'el texto suelto va en un párrafo' );

	$r = Personalizacion::guardar( 'rechazo', "  Sobre tu  \n solicitud de {grupo} ", '<p>{saludo}</p><p>No hemos podido darte acceso. Escribe a <strong>{contacto}</strong>.</p>' );
	$ok( 'rechazo' === $r && 'Sobre tu solicitud de {grupo}' === ( Personalizacion::guardadas( $n )['rechazo']['asunto'] ?? '' ), 'se guarda, con el asunto en una sola línea' );
	$r = Personalizacion::guardar( 'invitacion', 'Entra en {grupo}', '<p>{saludo}</p><p>{enlace}</p>' );
	$ok( 'invitacion' === $r && 2 === count( Personalizacion::guardadas( $n ) ), 'la invitación con el botón sí se guarda; hay dos personalizados' );
	$ok( 2 === count( (array) get_option( $opcion, array() ) ), 'quedan en la opción del grupo' );

	echo "== Parte C · Componer ==\n";
	$c = Personalizacion::componer(
		'rechazo',
		array(
			'saludo'   => 'Hola, <Ana>:',
			'grupo'    => 'Grupo & Co',
			'contacto' => 'secre@example.invalid',
		)
	);
	$ok( is_array( $c ) && 'Sobre tu solicitud de Grupo & Co' === $c['asunto'], 'el asunto lleva las variables sustituidas' );
	$ok( str_contains( $c['html'], 'Hola, &lt;Ana&gt;:' ) && ! str_contains( $c['html'], '<Ana>' ) && str_contains( $c['html'], 'secre@example.invalid' ), 'los valores van escapados en el HTML' );
	$ok( str_contains( $c['html'], 'Grupo &amp; Co · ' ) && str_contains( $c['html'], 'background:' ), 'lleva la cabecera de colores con el nombre del grupo' );
	$c = Personalizacion::componer(
		'invitacion',
		array(
			'saludo'       => 'Hola:',
			'enlace_url'   => 'https://example.invalid/activar?u=1&t=abc',
			'enlace_boton' => 'Activar',
		)
	);
	$ok( 1 === preg_match( '/<a href="https:\/\/example\.invalid\/activar\?u=1&#038;t=abc"[^>]*>Activar<\/a>/', $c['html'] ) || str_contains( $c['html'], 'href="https://example.invalid/activar?u=1&amp;t=abc"' ), '{enlace} es un botón con el enlace personal' );
	$ok( ! str_contains( $c['html'], '{enlace}' ) && ! str_contains( $c['html'], '{grupo}' ), 'no quedan variables sin sustituir' );

	echo "== Parte D · El aviso de rechazo usa el texto del grupo ==\n";
	$ok( 'Sobre tu solicitud de ' . Grupo::nombre() === EmailRechazo::asunto(), 'el asunto del aviso es el personalizado' );
	$html = EmailRechazo::html( 'Eva', 'Grupo X', 'secre@example.invalid' );
	$ok( str_contains( $html, 'Hola, Eva:' ) && str_contains( $html, 'No hemos podido darte acceso' ) && ! str_contains( $html, 'we have not been able' ), 'el HTML del aviso es el personalizado' );
	$html = EmailRechazo::html( '', 'Grupo X', '' );
	$ok( str_contains( $html, 'Secretar' ), 'sin email de contacto del grupo, el texto dice que hablen con Secretaría' );

	echo "== Parte E · Restaurar ==\n";
	$ok( Personalizacion::restaurar( 'rechazo' ) && ! isset( Personalizacion::guardadas( $n )['rechazo'] ), 'se restaura el texto de siempre' );
	$ok( ! Personalizacion::restaurar( 'rechazo' ), 'restaurar uno que no estaba personalizado no hace nada' );
	$ok( EmailRechazo::html( 'Ana', 'Grupo X', 'a@example.invalid' ) === TemplateLoader::render( 'email/solicitud-rechazada', array( 'nombre' => 'Ana', 'grupo' => 'Grupo X', 'contacto' => 'a@example.invalid' ) ), 'el aviso vuelve a salir como siempre' );
	Personalizacion::restaurar( 'invitacion' );
	$ok( null === get_option( $opcion, null ), 'sin personalizados no queda ni la opción' );

	echo "== Parte F · La pestaña ==\n";
	$crear = static function ( string $login, array $roles, array $meta ) use ( &$ids, $grupo ): int {
		$id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $login . '@example.invalid', 'user_pass' => wp_generate_password( 24 ), 'role' => $roles[0] ) );
		update_user_meta( $id, Usuarios::META_GRUPO, $grupo['id'] );
		update_user_meta( $id, Usuarios::META_ESTADO, Usuarios::ACTIVO );
		foreach ( $meta as $k => $v ) {
			add_user_meta( $id, $k, $v );
		}
		$ids[ $login ] = $id;
		return $id;
	};
	$u_sc    = $crear( 'prueba-em-sc', array( Roles::SCOUTER ), array( Usuarios::META_SOCIO => '990096', Usuarios::META_SECCION => 'lobatos' ) );
	$u_coord = $crear( 'prueba-em-coord', array( Roles::COORDINACION ), array( Usuarios::META_SOCIO => '990095' ) );
	$como    = static function ( int $uid ): void {
		wp_set_current_user( $uid );
		Ambito::olvidar( $uid );
	};
	$vista  = new DatosGrupoView();
	$pintar = static function ( int $uid, string $pestana ) use ( $vista, $como ): string {
		$como( $uid );
		$_GET['pestana'] = $pestana;
		try {
			return $vista->render();
		} finally {
			unset( $_GET['pestana'] );
		}
	};
	$html = $pintar( $u_coord, 'emails' );
	$ok( str_contains( $html, 'data-asde-email-modal' ) && str_contains( $html, 'data-asde-ed-area' ) && 4 === substr_count( $html, 'data-asde-email-abrir=' ), 'Coordinación ve la lista de los cuatro mensajes y la ventana con el editor' );
	$ok( str_contains( $html, 'data-asde-ed-area' ) && ! str_contains( $html, 'data-asde-ed="source"' ) && 1 === preg_match( '/<textarea name="cuerpo" hidden/', $html ), 'el editor es visual: el campo del código va oculto y no hay botón de código' );
	$ok( str_contains( $html, 'asde-subnav__tabs' ) && str_contains( $html, 'pestana=emails' ), 'hay pestañas: Datos y Personalización de emails' );
	$html = $pintar( $u_coord, '' );
	$ok( str_contains( $html, 'name="provincia"' ) && ! str_contains( $html, 'data-asde-email-modal' ), 'sin elegir pestaña sale la de siempre (Datos)' );
	$html = $pintar( $u_sc, 'emails' );
	$ok( ! str_contains( $html, 'data-asde-email-modal' ) && ! str_contains( $html, 'asde-subnav__tabs' ), 'un scouter no ve la pestaña ni siquiera pidiéndola' );

	$redirigir = static function ( $location ) {
		throw new RuntimeException( 'redirect:' . $location );
	};
	$morir     = static fn() => static function () {
		throw new RuntimeException( 'die' );
	};
	add_filter( 'wp_redirect', $redirigir, 1 );
	add_filter( 'wp_die_handler', $morir, 999 );
	$enviar = static function ( int $uid, array $post, bool $nonce = true ) use ( $vista, $como ): string {
		$como( $uid );
		$_POST = $_REQUEST = $post + ( $nonce ? array( '_wpnonce' => wp_create_nonce( 'asde_grupo_emails' ) ) : array() );
		try {
			$vista->handle_post();
			return 'sin redirección';
		} catch ( RuntimeException $e ) {
			return $e->getMessage();
		} finally {
			$_POST = $_REQUEST = array();
		}
	};
	$post = array( 'asde_action' => 'guardar_email_personalizado', 'clave' => 'rechazo', 'asunto' => 'Asunto propio', 'cuerpo' => '<p>Texto <em>propio</em><script>x</script></p>' );
	$ok( 'die' === $enviar( $u_sc, $post ) && array() === Personalizacion::guardadas( $n ), 'un scouter: 403 y no guarda' );
	$ok( 'die' === $enviar( $u_coord, $post, false ) && array() === Personalizacion::guardadas( $n ), 'sin nonce: no guarda' );
	$r = $enviar( $u_coord, $post );
	$g = Personalizacion::guardadas( $n )['rechazo'] ?? array();
	$ok( 0 === strpos( $r, 'redirect:' ) && str_contains( $r, 'pestana=emails' ) && 'Asunto propio' === ( $g['asunto'] ?? '' ), 'Coordinación guarda y vuelve a la pestaña' );
	$ok( ! str_contains( (string) ( $g['cuerpo'] ?? '' ), 'script' ) && str_contains( (string) ( $g['cuerpo'] ?? '' ), '<em>propio</em>' ), 'lo guardado va limpio' );
	$reg = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT detalles FROM ' . Logger::table() . " WHERE id > %d AND accion = 'email_personalizacion_guardada' ORDER BY id DESC LIMIT 1", $log_antes ) ); // phpcs:ignore WordPress.DB
	$ok( str_contains( $reg, 'rechazo' ) && ! str_contains( $reg, 'Asunto propio' ), 'queda en el registro qué mensaje se cambió (no su texto)' );
	$html = $pintar( $u_coord, 'emails' );
	$ok( 1 === preg_match( '/data-asde-email-ver="[^"]*Asunto propio/', $html ) && str_contains( $html, 'data-asde-email-vista' ), 'Visualizar enseña el mensaje personalizado (con ventana de vista previa)' );
	$ok( strpos( $html, 'data-asde-email-abrir' ) < strpos( $html, 'data-asde-email-ver=' ), 'el botón Personalizar va antes que Visualizar' );
	$r = $enviar( $u_coord, array( 'clave' => 'rechazo', 'asunto' => '', 'cuerpo' => '<p>x</p>' ) + $post );
	$ok( 'Asunto propio' === ( Personalizacion::guardadas( $n )['rechazo']['asunto'] ?? '' ), 'un asunto vacío no pisa lo guardado' );
	$r = $enviar( $u_coord, array( 'asde_action' => 'restaurar_email_personalizado', 'clave' => 'rechazo' ) );
	$ok( 0 === strpos( $r, 'redirect:' ) && array() === Personalizacion::guardadas( $n ), 'Coordinación restaura el texto de siempre' );
	echo "== Parte G · Cuerpo sin párrafo inicial y vista del registro ==
";
	$ok( '<p>Hola</p><p>x</p>' === Personalizacion::limpiar_cuerpo( 'Hola<p>x</p>' ), 'el texto suelto del principio va en su párrafo sin anidar otros' );
	$ok( '<p>Hola</p>' === Personalizacion::limpiar_cuerpo( 'Hola' ), 'un texto sin bloques va en un solo párrafo' );
	Personalizacion::guardar( 'invitacion', 'Asunto {grupo}', '<p>Texto de registro {usuario} {enlace}</p>' );
	$v = Personalizacion::previsualizar_con( 'invitacion', array( 'usuario' => 'eva', 'grupo' => 'Grupo Y', 'enlace_url' => '#', 'enlace_boton' => 'Entrar' ) );
	$ok( $v && str_contains( $v['html'], 'Texto de registro eva' ) && 'Asunto Grupo Y' === $v['asunto'], 'el registro de emails puede reconstruir el mensaje del grupo con datos reales' );
	Personalizacion::restaurar( 'invitacion' );
	remove_filter( 'wp_redirect', $redirigir, 1 );
	remove_filter( 'wp_die_handler', $morir, 999 );
} catch ( Throwable $e ) {
	++$fails;
	echo 'FAIL excepcion: ', $e->getMessage(), ' (', basename( $e->getFile() ), ':', $e->getLine(), ")\n";
} finally {
	$_POST = $_REQUEST = $_GET = array();
	null === $antes ? delete_option( $opcion ) : update_option( $opcion, $antes, false );
	$lista = implode( ',', array_map( 'intval', $ids ) ) ?: '0';
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Logger::table() . " WHERE id > %d AND ( user_id IN ($lista) OR objeto = 'grupo' )", $log_antes ) ); // phpcs:ignore WordPress.DB
	foreach ( $ids as $uid ) {
		delete_transient( 'asde_ap_notices_' . $uid );
		Ambito::olvidar( (int) $uid );
		wp_delete_user( (int) $uid );
	}
	Escritura::usar_para_pruebas( null );
	$crm->desactivar();
	remove_filter( 'pre_http_request', $cortar_crm, 2 );
	remove_filter( 'asde_ap_instantanea_segundos', '__return_zero' );
	wp_using_ext_object_cache( $cache_externa );
	Grupo::forzar( null );
	$resto = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_login LIKE 'prueba-em-%'" ); // phpcs:ignore WordPress.DB
	echo $resto ? "FAIL quedan $resto usuarios de prueba\n" : "OK   no quedan usuarios de prueba\n";
}

echo $fails ? "\n{$fails} FALLOS\n" : "\nTODO OK (nada tocado en el CRM real; el sitio queda como estaba)\n";
