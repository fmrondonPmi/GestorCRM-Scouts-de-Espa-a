<?php
/**
 * Pruebas de la v0.66.1 (entorno LOCAL): el aviso a quienes no han pagado una inscripción. Ejecutar desde app/public:
 *
 *   wp eval-file wp-content/plugins/asde-area-privada/tests/aviso-impagos.php
 *
 * No toca el CRM ni envía emails: comprueba los textos de los emails, que el resumen no guarde datos personales
 * en el registro, y que el botón y la acción están cableados.
 */
defined( 'ABSPATH' ) || exit;

use AsdeBalears\AreaPrivada\Eventos\Avisos;
use AsdeBalears\AreaPrivada\Eventos\AvisoImpagos;
use AsdeBalears\AreaPrivada\Frontend\TemplateLoader;

$fallos = 0;
$ok     = static function ( bool $cond, string $msg ) use ( &$fallos ): void {
	echo ( $cond ? 'OK   ' : 'FAIL ' ) . ' ' . $msg . "\n";
	if ( ! $cond ) {
		++$fallos;
	}
};
$raiz = dirname( __DIR__ );

try {
	echo "== Email a quien no ha pagado ==\n";
	$datos = array(
		'tipo'       => Avisos::IMPAGO,
		'grupo'      => 'Grupo Prueba',
		'evento'     => 'Acampada',
		'numero'     => 'E6840012',
		'falta'      => array( 'pago' ),
		'importe'    => '46,00 €',
		'referencia' => 'E6840012 F684001',
		'iban'       => 'ES91 2100 0418 4502 0005 1332',
		'titular'    => 'Asociación Grupo Prueba',
	);
	$html  = Avisos::html( $datos, 'Ana', 'Leo' );
	$ok( str_contains( $html, 'Leo' ) && str_contains( $html, 'Acampada' ), 'el email dice quién y de qué evento' );
	$ok( str_contains( $html, '46,00' ) && str_contains( $html, 'E6840012 F684001' ), 'lleva el importe pendiente y la referencia' );
	$ok( str_contains( $html, 'ES91 2100 0418 4502 0005 1332' ) && str_contains( $html, 'Asociación Grupo Prueba' ), 'lleva el IBAN del grupo y a nombre de quién está' );
	unset( $datos['iban'], $datos['titular'] );
	$sin = Avisos::html( $datos, 'Ana', 'Leo' );
	$ok( ! str_contains( $sin, 'ES91' ) && str_contains( $sin, '46,00' ), 'sin IBAN en los datos del grupo, el email sale igual pero sin la cuenta' );
	$ok( ! in_array( Avisos::IMPAGO, Avisos::TIPOS, true ), 'no es un aviso de la configuración (siempre se puede mandar a mano)' );

	echo "== Resumen para Tesorería y la dirección ==\n";
	$lista = array(
		array(
			'fila'       => array( 'id' => 1 ),
			'nombre'     => 'Leo Prueba',
			'seccion'    => '',
			'pendiente'  => 46.0,
			'referencia' => 'E6840012 F684001',
			'email'      => 'leo@example.invalid',
			'movil'      => '600000000',
			'tutores'    => array( array( 'nombre' => 'Marta', 'apellidos' => 'Prueba', 'email' => 'marta@example.invalid' ) ),
		),
	);
	$res = TemplateLoader::render( 'email/impagos-evento', array( 'grupo' => 'Grupo Prueba', 'evento' => 'Acampada', 'numero' => 'E6840012', 'saludo' => 'Eva', 'lista' => $lista, 'total' => '46,00 €' ) );
	$ok( str_contains( $res, 'Leo Prueba' ) && str_contains( $res, 'leo@example.invalid' ) && str_contains( $res, '600000000' ), 'el resumen lleva el nombre y el contacto del participante' );
	$ok( str_contains( $res, 'Marta Prueba' ) && str_contains( $res, 'marta@example.invalid' ), 'y el nombre y el email de sus tutores' );
	$ok( str_contains( $res, '46,00' ) && str_contains( $res, 'E6840012 F684001' ), 'con lo pendiente y la referencia de cada uno' );
	$prev = Avisos::html( array( 'tipo' => Avisos::RESUMEN_IMPAGOS, 'evento' => 'Acampada' ), 'Eva' );
	$ok( ! str_contains( $prev, 'leo@example.invalid' ) && str_contains( $prev, 'personal data' ) || str_contains( $prev, 'datos personales' ), 'la vista previa del registro no vuelve a componer los datos personales' );

	echo "== Cableado ==\n";
	$vista = (string) file_get_contents( $raiz . '/src/Frontend/Views/EventosView.php' );
	$tpl   = (string) file_get_contents( $raiz . '/templates/eventos/inscripciones.php' );
	$ok( str_contains( $vista, "case 'evento_avisar_impagos'" ) && str_contains( $vista, 'AvisoImpagos::enviar' ), 'la acción del formulario llama a AvisoImpagos::enviar (con la comprobación del nonce del evento)' );
	$ok( str_contains( $tpl, "campos( 'evento_avisar_impagos' )" ) && str_contains( $tpl, 'AvisoImpagos::puede' ), 'el botón está en Inscripciones y solo lo ve quien puede' );
	$ok( str_contains( $tpl, 'data-asde-confirmar' ), 'pide confirmación antes de enviar' );
	$ok( substr_count( $tpl, 'data-filtro="lista"' ) >= 2 && str_contains( $tpl, "? __( 'No'," ), 'el filtro de Inscripciones: Estado y Pago son desplegables (Pago, sí/no)' );
	$router = (string) file_get_contents( $raiz . '/src/Frontend/Router.php' );
	$js     = (string) file_get_contents( $raiz . '/assets/js/eventos.js' );
	$ok( str_contains( $tpl, 'data-asde-salida-dialogo' ) && str_contains( $tpl, 'value="imprimir"' ) && str_contains( $tpl, 'value="excel"' ) && 1 === substr_count( $tpl, 'data-asde-salida-abrir' ), 'Imprimir listado abre una ventana con las dos opciones (imprimir / Excel) y Aceptar' );
	$ok( str_contains( $router, "exportar_inscritos()" ) && str_contains( $vista, 'asde_inscritos_xlsx_' ) && str_contains( $tpl, 'asde_inscritos_xlsx_' ), 'el Excel de inscritos tiene su ruta y comprueba el nonce' );
	$ok( str_contains( $vista, 'Servicio::ve( $e, Ambito::actual() )' ) && str_contains( $vista, 'Xlsx::descargar' ), 'solo lo descarga quien ve el evento y sale como Excel' );
	$ok( str_contains( $js, 'data-asde-salida-dialogo' ) && str_contains( $js, "'excel' === elegido.value" ), 'eventos.js: Aceptar imprime o descarga el Excel según lo elegido' );
	$e = array( 'con_coste' => 0, 'estado' => 'publicado', 'cerrado_en' => null );
	$ok( ! AvisoImpagos::puede( $e, \AsdeBalears\AreaPrivada\Auth\Ambito::actual() ), 'un evento sin coste no tiene aviso de impagos' );
} catch ( Throwable $e ) {
	++$fallos;
	echo 'FAIL excepcion: ', $e->getMessage(), ' (', basename( $e->getFile() ), ':', $e->getLine(), ")\n";
}

echo $fallos ? "\n$fallos FALLOS\n" : "\nTODO OK (aviso a quienes no han pagado)\n";
