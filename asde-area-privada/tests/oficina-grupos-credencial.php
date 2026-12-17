<?php
/**
 * Pruebas de la v0.67 (entorno LOCAL, doc 50): en la web de la federación los grupos son los que ve la credencial.
 *   wp eval-file wp-content/plugins/asde-area-privada/tests/oficina-grupos-credencial.php
 * No toca el CRM: solo la opción de grupos, que se restaura al terminar.
 */
defined( 'ABSPATH' ) || exit;

use AsdeBalears\AreaPrivada\Domain\Grupos;
use AsdeBalears\AreaPrivada\Domain\Oficina;

$fails = 0;
$ok    = function ( $cond, string $label ) use ( &$fails ) {
	if ( ! $cond ) {
		++$fails;
	}
	echo ( $cond ? 'OK   ' : 'FAIL ' ), $label, "\n";
};

$antes = get_option( 'asde_ap_grupos', null );
try {
	delete_option( 'asde_ap_grupos' );
	Grupos::olvidar();
	// Un grupo a mano con su credencial.
	Grupos::guardar( '684', 'Grupo manual', 'usu', 'clave', true );

	$r = Grupos::sincronizar_oficina(
		array(
			array( 'id' => 'sg-1', 'numero' => '101', 'nombre' => 'Grupo Uno' ),
			array( 'id' => 'sg-2', 'numero' => '102', 'nombre' => 'Grupo Dos' ),
			array( 'id' => 'sg-3', 'numero' => '684', 'nombre' => 'Otro nombre' ),
			array( 'id' => '', 'numero' => '105', 'nombre' => 'Sin id' ),
			array( 'id' => 'sg-x', 'numero' => 'abc', 'nombre' => 'Sin número' ),
		)
	);
	$t = Grupos::todos();
	$ok( 2 === $r['altas'] && 0 === $r['bajas'], 'Se dan de alta los grupos visibles (y no los que no tienen id o número)' );
	$ok( isset( $t['101'], $t['102'] ) && ! isset( $t['105'] ), 'Solo entran los visibles válidos' );
	$ok( 'sg-1' === $t['101']['crm_id'] && true === $t['101']['filtrar'] && 'oficina' === $t['101']['origen'] && Grupos::OK === $t['101']['estado'], 'Quedan verificados, con crm_id y filtrando por grupo' );
	$ok( '' === $t['101']['usuario'] && ! Grupos::tiene_clave( '101' ), 'Sin credencial propia' );
	$ok( 'Grupo manual' === $t['684']['nombre'] && '' === $t['684']['crm_id'] && '' === $t['684']['origen'], 'El grupo dado de alta a mano no se toca' );
	$ok( true === Grupos::verificar( '101' )->ok, 'Verificar un grupo de oficina no intenta entrar con credencial propia' );

	// La invitación solo se ofrece sin credencial de la oficina (con tipo Oficina).
	$tipo_antes = get_option( \AsdeBalears\AreaPrivada\Domain\Organizacion::TIPO_OPCION, null );
	$of_antes   = get_option( Oficina::OPTION, null );
	try {
		update_option( \AsdeBalears\AreaPrivada\Domain\Organizacion::TIPO_OPCION, \AsdeBalears\AreaPrivada\Domain\Organizacion::TIPO_OFICINA );
		delete_option( Oficina::OPTION );
		$ok( true === Oficina::invitaciones_activas(), 'Oficina sin credencial: la invitación de grupos está activa' );
		Oficina::guardar( 'usuario-of', 'clave-of' );
		$ok( false === Oficina::invitaciones_activas(), 'Oficina con credencial: la invitación de grupos se oculta' );
	} finally {
		null === $tipo_antes ? delete_option( \AsdeBalears\AreaPrivada\Domain\Organizacion::TIPO_OPCION ) : update_option( \AsdeBalears\AreaPrivada\Domain\Organizacion::TIPO_OPCION, $tipo_antes );
		null === $of_antes ? delete_option( Oficina::OPTION ) : update_option( Oficina::OPTION, $of_antes, false );
	}

	$r = Grupos::sincronizar_oficina( array( array( 'id' => 'sg-1', 'numero' => '101', 'nombre' => 'Grupo Uno (nuevo)' ) ) );
	$t = Grupos::todos();
	$ok( 0 === $r['altas'] && 1 === $r['bajas'] && ! isset( $t['102'] ), 'Si la credencial deja de ver un grupo, se retira' );
	$ok( 'Grupo Uno (nuevo)' === $t['101']['nombre'] && isset( $t['684'] ), 'Se actualiza el nombre y el manual sigue' );
} finally {
	null === $antes ? delete_option( 'asde_ap_grupos' ) : update_option( 'asde_ap_grupos', $antes, false );
	Grupos::olvidar();
}
echo $fails ? "\n$fails FALLOS\n" : "\nTODO OK\n";
