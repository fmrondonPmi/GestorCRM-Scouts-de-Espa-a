<?php
/**
 * Pruebas de la v0.64.23 (entorno LOCAL, doc 32): acciones sobre varios materiales marcados a la vez en la lista
 * del inventario (dar de baja, «Se vende en la tienda» sí / no). Ejecutar desde app/public del site Local:
 *
 *   wp eval-file <ruta completa>/wp-content/plugins/asde-area-privada/tests/inventario-seleccion-masiva.php
 *
 * No toca el CRM ni envía emails. Borra todo lo que crea.
 */
defined( 'ABSPATH' ) || exit;

use AsdeBalears\AreaPrivada\Audit\Logger;
use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Domain\Grupos;
use AsdeBalears\AreaPrivada\Inventario\MaterialesTable;
use AsdeBalears\AreaPrivada\Tienda\InventarioTienda;
use AsdeBalears\AreaPrivada\Tienda\ProductosTable;
use AsdeBalears\AreaPrivada\Tienda\VariantesTable;

global $wpdb;

$fails = 0;
$ok    = function ( $cond, string $label ) use ( &$fails ) {
	if ( ! $cond ) {
		++$fails;
	}
	echo ( $cond ? 'OK   ' : 'FAIL ' ), $label, "\n";
};

$grupo = Grupos::por_numero( '684' ) ?? ( array_values( Grupos::todos() )[0] ?? null );
if ( ! $grupo ) {
	exit( "Hace falta un grupo dado de alta.\n" );
}
Grupo::forzar( $grupo );

$max_id = static fn( string $t ) => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(MAX(id), 0) FROM %i', $t ) ); // phpcs:ignore WordPress.DB
$tablas = array(
	'mat'  => MaterialesTable::table(),
	'prod' => ProductosTable::table(),
	'var'  => VariantesTable::table(),
	'log'  => Logger::table(),
);
$antes = array_map( $max_id, $tablas );

$material = static function ( string $desc, int $en_tienda ): int {
	return MaterialesTable::crear(
		array(
			'descripcion'     => $desc,
			'tipo'            => 0,
			'cantidad'        => 2,
			'precio'          => null,
			'anio'            => null,
			'num_serie'       => '',
			'notas'           => '',
			'modelo'          => '',
			'talla'           => '',
			'en_tienda'       => $en_tienda,
			'variante_tienda' => '',
		)
	);
};

try {
	echo "== A. Marcar y desmarcar «Se vende en la tienda» ==\n";
	$a = $material( 'Masiva prueba A', 0 );
	$b = $material( 'Masiva prueba B', 0 );
	$ok( true === MaterialesTable::marcar_tienda( $a, true ) && 1 === MaterialesTable::obtener( $a )['en_tienda'], 'marcar_tienda() marca la fila' );
	InventarioTienda::sincronizar( $a );
	$va = VariantesTable::de_material( $a );
	$ok( $va && 1 === (int) VariantesTable::obtener( $va['id'] )['activo'], 'Sincronizar crea la variante de la tienda y la deja a la venta' );
	$ok( 0 === MaterialesTable::obtener( $b )['en_tienda'], 'Las filas no marcadas no cambian' );
	$ok( true === MaterialesTable::marcar_tienda( $a, false ) && 0 === MaterialesTable::obtener( $a )['en_tienda'], 'marcar_tienda( false ) la desmarca' );
	InventarioTienda::sincronizar( $a );
	$ok( 0 === (int) VariantesTable::obtener( $va['id'] )['activo'], 'Y al sincronizar la variante deja de venderse' );
	$ok( '' !== (string) MaterialesTable::obtener( $a )['modificado'] && get_current_user_id() === MaterialesTable::obtener( $a )['modificado_por'], 'Queda apuntado quién y cuándo la modificó' );

	echo "\n== B. Dar de baja varias ==\n";
	$ok( true === MaterialesTable::dar_baja( $a, '' ) && true === MaterialesTable::dar_baja( $b, '' ), 'dar_baja() con motivo vacío funciona (la acción masiva no pide motivo)' );
	$ok( null !== MaterialesTable::obtener( $a )['baja_en'] && null !== MaterialesTable::obtener( $b )['baja_en'], 'Las dos filas quedan dadas de baja' );
	$ok( ! isset( MaterialesTable::todos( false )[ $a ] ) && isset( MaterialesTable::todos( true )[ $a ] ), 'No salen en la lista salvo con «Ver también los dados de baja»' );

	echo "\n== C. Plantilla ==\n";
	$tpl = (string) file_get_contents( dirname( __DIR__ ) . '/templates/inventario/lista.php' );
	$ok( str_contains( $tpl, 'data-asde-inv-todos' ), 'La cabecera de la lista lleva el «marcar todos»' );
	foreach ( array( 'material_masivo_tienda', 'material_masivo_sin_tienda', 'material_masivo_baja' ) as $accion ) {
		$ok( 1 === substr_count( $tpl, 'value="' . $accion . '"' ), "La lista tiene el botón de $accion" );
	}
	$ok( str_contains( $tpl, "wp_create_nonce( 'asde_inventario_masivo' )" ), 'Los botones llevan el nonce de la acción masiva' );
} catch ( Throwable $e ) {
	++$fails;
	echo 'FAIL excepcion: ', $e->getMessage(), ' (', basename( $e->getFile() ), ':', $e->getLine(), ")\n";
} finally {
	foreach ( array( 'mat', 'var', 'prod', 'log' ) as $k ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id > %d', $tablas[ $k ], $antes[ $k ] ) ); // phpcs:ignore WordPress.DB
	}
	Grupo::forzar( null );
}

echo $fails ? "\nHAY $fails FALLOS\n" : "\nTODO OK\n";
