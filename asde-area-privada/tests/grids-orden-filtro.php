<?php
/**
 * Orden por cabeceras y filtro «Filtrar…» en todos los grids (v0.66.1, skill «orden-filtro-grids-area-privada»):
 *   A. El motor existe: grids.js ordena y filtra toda table[data-asde-paginar] (cabeceras en botón con aria-sort, cuadro
 *      details.asde-filtrar «Filter…», buscador general, un campo por columna, «Clear filters»), con sus textos en
 *      TextosJs y su CSS.
 *   B. Ninguna tabla del navegador (data-asde-paginar) tiene una cabecera que el motor no pueda tratar (dos filas o
 *      colspan/rowspan) salvo que lo declare con data-asde-sin-orden y data-asde-sin-filtro.
 *   C. Las excepciones por tabla (data-asde-sin-orden / data-asde-sin-filtro) explican el motivo y no crecen sin pensarlo.
 *   D. Las tablas del servidor (data-asde-paginada="servidor") ordenan TODAS sus columnas de datos con Tabla::cabecera()
 *      y tienen su cuadro details.asde-filtrar con «Filter…».
 * Solo lee ficheros. Ejecutar desde app/public del site Local:
 *
 *   wp eval-file wp-content/plugins/asde-area-privada/tests/grids-orden-filtro.php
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
$leer = static fn( string $p ): string => (string) file_get_contents( $p );

/** @return string[] Rutas de los .php de un directorio, recursivo. */
$php_de = static function ( string $dir ): array {
	$out = array();
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
		if ( 'php' === $f->getExtension() ) {
			$out[] = str_replace( chr( 92 ), '/', $f->getPathname() );
		}
	}
	sort( $out );
	return $out;
};

// A. El motor.
$js = $leer( $raiz . '/assets/js/grids.js' );
$ok( str_contains( $js, 'aria-sort' ) && str_contains( $js, 'asde-grid-orden' ) && str_contains( $js, 'ordenarPor' ), 'grids.js ordena por cabeceras (botón con aria-sort)' );
$ok( str_contains( $js, 'asde-filtrar' ) && str_contains( $js, "asdeT( 'Filter…' )" ) && str_contains( $js, 'asde-grid-filtrada' ), 'grids.js monta el cuadro «Filtrar…» y marca las filas filtradas' );
$ok( ! str_contains( $js, "asdeT( 'Search' )" ) && str_contains( $js, "asdeT( 'Clear filters' )" ) && str_contains( $js, 'data-sin-orden' ) && str_contains( $js, 'data-sin-filtro' ), 'sin buscador general (un campo por columna), «Clear filters» y marcas data-sin-orden / data-sin-filtro' );
$textos = $leer( $raiz . '/src/Idiomas/TextosJs.php' );
$faltan = array();
foreach ( array( 'Filter…', 'Sort by', 'Search', 'All', 'Clear filters' ) as $t ) {
	if ( ! str_contains( $textos, "'" . $t . "' =>" ) ) {
		$faltan[] = $t;
	}
}
$ok( ! $faltan, 'los textos del motor están en TextosJs' . ( $faltan ? ': ' . implode( ', ', $faltan ) : '' ) );
$css = $leer( $raiz . '/assets/css/area-privada.css' );
$ok( str_contains( $css, 'details.asde-filtrar' ) && str_contains( $css, 'tr.asde-grid-filtrada' ) && str_contains( $css, 'button.asde-grid-orden' ), 'el CSS cubre el cuadro «Filtrar…», las filas filtradas y los botones de orden' );

// B, C, D. Las tablas de las plantillas.
$cabecera_rara = array();
$sin_motivo    = array();
$excepciones   = 0;
$servidor_mal  = array();
$tablas_js     = 0;
$tablas_srv    = 0;
foreach ( $php_de( $raiz . '/templates' ) as $p ) {
	$rel = substr( $p, strlen( $raiz ) + 1 );
	if ( str_starts_with( $rel, 'templates/email/' ) ) {
		continue;
	}
	$src = $leer( $p );
	if ( ! preg_match_all( '/<table\b[^>]*>/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
		continue;
	}
	foreach ( $m[0] as $i => $par ) {
		$tag    = $par[0];
		$nombre = $rel . ' #' . ( $i + 1 );
		foreach ( array( 'data-asde-sin-orden', 'data-asde-sin-filtro' ) as $marca ) {
			if ( preg_match( '/\s' . $marca . '(?:="([^"]*)")?/', $tag, $mm ) ) {
				++$excepciones;
				if ( strlen( trim( $mm[1] ?? '' ) ) < 8 ) {
					$sin_motivo[] = $nombre . ' (' . $marca . ')';
				}
			}
		}
		$resto = substr( $src, $par[1] );
		$fin   = strpos( $resto, '</thead>' );
		$cabeza = false === $fin ? '' : substr( $resto, 0, $fin );
		if ( preg_match( '/\sdata-asde-paginar(\s|>|=)/', $tag ) ) {
			++$tablas_js;
			$rara = substr_count( $cabeza, '<tr' ) > 1 || preg_match( '/<th\b[^>]*\s(colspan|rowspan)=/', $cabeza );
			$libre = preg_match( '/\sdata-asde-sin-orden/', $tag ) && preg_match( '/\sdata-asde-sin-filtro/', $tag );
			if ( $rara && ! $libre ) {
				$cabecera_rara[] = $nombre;
			}
		}
		if ( preg_match( '/\sdata-asde-paginada="servidor"/', $tag ) ) {
			++$tablas_srv;
			$fin_tabla = strpos( $resto, '</table>' );
			$cuerpo    = false === $fin_tabla ? $resto : substr( $resto, 0, $fin_tabla );
			// Cada <th> de datos lleva Tabla::cabecera() (o es una columna de acciones: solo texto para lectores de pantalla, o data-sin-orden).
			$sueltas = array();
			foreach ( explode( '</th>', $cabeza ) as $trozo ) {
				if ( ! preg_match( '/<th[\s>]/', $trozo ) ) {
					continue;
				}
				if ( ! str_contains( $trozo, 'cabecera(' ) && ! str_contains( $trozo, 'screen-reader-text' ) && ! str_contains( $trozo, 'data-sin-orden' ) && '' !== trim( wp_strip_all_tags( preg_replace( '/^.*?<th[^>]*>/s', '', $trozo ) ) ) ) {
					$sueltas[] = trim( wp_strip_all_tags( preg_replace( '/^.*?<th[^>]*>/s', '', $trozo ) ) );
				}
			}
			if ( $sueltas ) {
				$servidor_mal[] = $nombre . ' (columnas sin orden: ' . implode( ', ', $sueltas ) . ')';
			}
			if ( ! str_contains( $src, 'asde-filtrar' ) || ! str_contains( $src, 'Filter…' ) ) {
				$servidor_mal[] = $nombre . ' (sin details.asde-filtrar «Filter…»)';
			}
		}
	}
}
$ok( $tablas_js > 40, "se han encontrado las tablas del motor ($tablas_js) y las del servidor ($tablas_srv)" );
$ok( ! $cabecera_rara, 'ninguna tabla del navegador tiene cabecera de dos filas o con colspan sin declarar la excepción' . ( $cabecera_rara ? ': ' . implode( ', ', $cabecera_rara ) : '' ) );
$ok( ! $sin_motivo, 'las excepciones de orden y filtro explican el motivo' . ( $sin_motivo ? ': ' . implode( ', ', $sin_motivo ) : '' ) );
$ok( $excepciones <= 12, "las excepciones de orden o filtro no crecen sin revisarlas con el usuario ($excepciones, tope 12)" );
$ok( ! $servidor_mal, 'las tablas del servidor ordenan todas sus columnas y tienen «Filtrar…»' . ( $servidor_mal ? ': ' . implode( '; ', $servidor_mal ) : '' ) );

echo $fails ? "\n$fails FALLOS\n" : "\nTODO OK (solo lectura de ficheros)\n";
