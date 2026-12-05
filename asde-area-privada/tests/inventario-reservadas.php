<?php
/**
 * Pruebas de la v0.64.25 (entorno LOCAL, doc 32): unidades reservadas de un material (p. ej. la camisa de prueba).
 * Ejecutar desde app/public del site Local:
 *
 *   wp eval-file <ruta completa>/wp-content/plugins/asde-area-privada/tests/inventario-reservadas.php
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

$material = static function ( string $desc, int $cantidad, int $reservada ): int {
	return MaterialesTable::crear(
		array(
			'descripcion'     => $desc,
			'tipo'            => 0,
			'cantidad'        => $cantidad,
			'reservada'       => $reservada,
			'precio'          => null,
			'anio'            => null,
			'num_serie'       => '',
			'notas'           => '',
			'modelo'          => '',
			'talla'           => '',
			'en_tienda'       => 1,
			'variante_tienda' => 'M',
		)
	);
};

try {
	echo "== A. Validar ==\n";
	$base = array( 'descripcion' => 'Camisa reservada prueba', 'cantidad' => '5' );
	$v    = MaterialesTable::validar( $base );
	$ok( ! is_wp_error( $v ) && 0 === $v['reservada'], 'Sin escribir nada, no hay reservadas' );
	$v = MaterialesTable::validar( $base + array( 'reservada' => '1' ) );
	$ok( ! is_wp_error( $v ) && 1 === $v['reservada'], 'Se guarda el número de reservadas' );
	$ok( is_wp_error( MaterialesTable::validar( $base + array( 'reservada' => '6' ) ) ), 'No puede haber más reservadas que unidades' );
	$ok( is_wp_error( MaterialesTable::validar( $base + array( 'reservada' => '-1' ) ) ) && is_wp_error( MaterialesTable::validar( $base + array( 'reservada' => 'x' ) ) ), 'Ni negativas ni algo que no es un número' );
	$ok( ! is_wp_error( MaterialesTable::validar( $base + array( 'reservada' => '5' ) ) ), 'Se pueden reservar todas' );

	echo "\n== B. Disponibles ==\n";
	$a = $material( 'Reservada prueba A', 5, 1 );
	$m = MaterialesTable::obtener( $a );
	$ok( 1 === $m['reservada'] && 4 === MaterialesTable::disponible( $m ), 'Disponibles = cantidad menos reservadas (5 - 1 = 4)' );

	echo "\n== C. La tienda no vende las reservadas ==\n";
	InventarioTienda::sincronizar( $a );
	$va = VariantesTable::de_material( $a );
	$ok( $va && 4 === (int) $va['existencias'], 'Las existencias de la tienda son las disponibles (4)' );
	$ok( 4 === MaterialesTable::restar( $a, 10, true ), 'La tienda solo puede quitar las disponibles (de 10 pedidas, 4)' );
	$m = MaterialesTable::obtener( $a );
	$ok( 1 === $m['cantidad'] && 1 === $m['reservada'] && 0 === MaterialesTable::disponible( $m ), 'Queda la reservada y ninguna disponible' );
	$ok( 0 === MaterialesTable::restar( $a, 1, true ), 'Y ya no se puede quitar más para la tienda' );

	echo "\n== D. Lo perdido en un evento sí sale de la cantidad ==\n";
	$b = $material( 'Reservada prueba B', 3, 2 );
	$ok( 3 === MaterialesTable::restar( $b, 3 ), 'restar() sin reserva quita de la cantidad total (3)' );
	$m = MaterialesTable::obtener( $b );
	$ok( 0 === $m['cantidad'] && 0 === $m['reservada'], 'Y la reserva baja con ella: nunca hay más reservadas que unidades' );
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
