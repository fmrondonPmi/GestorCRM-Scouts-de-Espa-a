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

// B. Ninguna plantilla, clase PHP ni JS pinta un <noscript> (fuera de comentarios): el servidor recortaba la página desde esa etiqueta.
$con = array();
$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $raiz, FilesystemIterator::SKIP_DOTS ) );
foreach ( $it as $f ) {
	$ruta = str_replace( chr( 92 ), '/', (string) $f );
	if ( ! preg_match( '#\.(php|js)$#', $ruta ) || str_contains( $ruta, '/tests/' ) ) {
		continue;
	}
	$src = (string) file_get_contents( $ruta );
	$src = (string) preg_replace( '#/\*.*?\*/#s', '', $src ); // comentarios de bloque.
	$src = (string) preg_replace( '#^\s*(//|\*).*$#m', '', $src ); // comentarios de línea.
	$src = (string) preg_replace( '#//[^\n]*#', '', $src );
	if ( preg_match( '#<noscript#i', $src ) && ! str_ends_with( $ruta, 'Idiomas/funciones.php' ) ) {
		$con[] = substr( $ruta, strlen( $raiz ) + 1 );
	}
}
$ok( ! $con, 'B. ningún fichero del plugin pinta <noscript>' . ( $con ? ' (' . implode( ', ', $con ) . ')' : '' ) );

// C. Los diálogos de publicar y reenviar se ven abiertos sin JavaScript (CSS) y ya no se duplican.
$css = (string) file_get_contents( $raiz . '/assets/css/area-privada.css' );
$ok( 1 === preg_match( '#@media \(scripting: none\)\s*\{[^@]*dialog\[data-asde-publicar-dialogo\][^@]*dialog\[data-asde-reenviar-dialogo\]\s*\{[^}]*display:\s*block#s', $css ), 'C. sin JavaScript los diálogos de publicar y reenviar se ven' );
$res = (string) file_get_contents( $raiz . '/templates/eventos/resumen.php' );
$ok( 1 === substr_count( $res, 'data-asde-publicar-dialogo' ) && 1 === substr_count( $res, 'data-asde-reenviar-dialogo' ), 'C. cada diálogo se pinta una sola vez' );

echo $fails ? "\nFALLOS: $fails\n" : "\nTODO OK\n";
