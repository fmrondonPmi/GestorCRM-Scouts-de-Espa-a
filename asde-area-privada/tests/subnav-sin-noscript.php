<?php
/**
 * La página de Tesorería no se recorta bajo el selector de ronda (v0.66.5):
 *   A. Ninguna plantilla de Tesorería usa <noscript> (en producción algo recortaba el HTML desde esa etiqueta).
 *   B. La subnav y el selector de presupuestos pintan el botón «Ver» como botón normal con la clase
 *      asde-solo-sin-js y el formulario queda cerrado.
 *   C. El CSS lo oculta con JavaScript y lo muestra solo sin JavaScript (scripting: none).
 * Solo lee ficheros y pinta una plantilla. Ejecutar desde app/public del site Local:
 *
 *   wp eval-file wp-content/plugins/asde-area-privada/tests/subnav-sin-noscript.php
 */
defined( 'ABSPATH' ) || exit;

use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;

$fails = 0;
$ok    = function ( $cond, string $label ) use ( &$fails ) {
	if ( ! $cond ) {
		++$fails;
	}
	echo ( $cond ? 'OK   ' : 'FAIL ' ), $label, "\n";
};

$raiz = rtrim( str_replace( chr( 92 ), '/', ASDE_AP_DIR ), '/' );

// A.
$con_noscript = array();
foreach ( (array) glob( $raiz . '/templates/tesoreria/*.php' ) as $f ) {
	if ( false !== stripos( (string) preg_replace( '#<\?php\s*/\*.*?\*/\s*\?>#s', '', (string) file_get_contents( $f ) ), '<noscript' ) ) {
		$con_noscript[] = basename( $f );
	}
}
$ok( ! $con_noscript, 'A. ninguna plantilla de Tesorería usa <noscript>' . ( $con_noscript ? ' (' . implode( ', ', $con_noscript ) . ')' : '' ) );

// B.
$html = TemplateLoader::render(
	'tesoreria/subnav',
	array(
		'enlaces' => array(),
		'items'   => array( 'tesoreria' => 'Control' ),
		'activo'  => 'tesoreria',
		'ronda'   => '2026-2027',
		'rondas'  => array( '2026-2027' ),
	)
);
$ok( '' !== $html && false === stripos( $html, '<noscript' ), 'B. la subnav se pinta y no lleva <noscript>' );
$ok( 1 === preg_match( '#</select>\s*<button type="submit" class="button asde-solo-sin-js">[^<]+</button>\s*</form>\s*</div>#', $html ), 'B. tras el selector va el botón «Ver» normal y el formulario y el cuadro se cierran' );
$sel = (string) file_get_contents( $raiz . '/templates/tesoreria/presupuestos-selector.php' );
$ok( str_contains( $sel, 'class="button asde-solo-sin-js"' ), 'B. el selector de presupuestos usa el mismo botón' );

// C.
$css = (string) file_get_contents( $raiz . '/assets/css/area-privada.css' );
$ok( 1 === preg_match( '#\.asde-ap \.asde-solo-sin-js\s*\{\s*display:\s*none;\s*\}#', $css ), 'C. con JavaScript el botón está oculto' );
$ok( 1 === preg_match( '#@media \(scripting: none\)\s*\{\s*\.asde-ap \.asde-solo-sin-js\s*\{\s*display:\s*inline-block;#', $css ), 'C. sin JavaScript se muestra (scripting: none)' );

echo $fails ? "\nFALLOS: $fails\n" : "\nTODO OK\n";
