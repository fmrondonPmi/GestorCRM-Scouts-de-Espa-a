<?php
/**
 * La paginación, el selector de grupo y el de informes no usan <noscript> (v0.67.3): en producción algo recortaba el HTML
 * desde esa etiqueta, el formulario del tamaño de página quedaba abierto y el navegador ignoraba los formularios siguientes
 * (el botón «Importar» del banco no hacía nada). Solo lee ficheros y pinta una plantilla. Ejecutar desde app/public del site Local:
 *
 *   wp eval-file wp-content/plugins/asde-area-privada/tests/paginacion-sin-noscript.php
 */
defined( 'ABSPATH' ) || exit;

$fails = 0;
$ok    = function ( $cond, string $label ) use ( &$fails ) {
	if ( ! $cond ) {
		++$fails;
	}
	echo ( $cond ? 'OK   ' : 'FAIL ' ), $label, "\n";
};

$raiz = rtrim( str_replace( chr( 92 ), '/', ASDE_AP_DIR ), '/' );
foreach ( array( 'comun/paginacion', 'comun/nav', 'informes/resultado' ) as $t ) {
	$src = (string) file_get_contents( $raiz . '/templates/' . $t . '.php' );
	$ok( false === stripos( $src, '<noscript' ), "A. $t no usa <noscript>" );
	$ok( str_contains( $src, 'asde-solo-sin-js' ), "A. $t usa el botón asde-solo-sin-js" );
}

echo $fails ? "\nFALLOS: $fails\n" : "\nTODO OK\n";
