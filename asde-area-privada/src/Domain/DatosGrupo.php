<?php
namespace AsdeBalears\AreaPrivada\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Datos del grupo (v0.56, doc 58): UNA sola fuente para su nombre, denominación fiscal, CIF,
 * dirección, código postal, población, provincia, email de contacto y nº de grupo. La editan
 * Coordinación (asde_grupo_datos) en el área privada, y los leen las demás pantallas
 * (domiciliaciones SEPA, membrete de las listas, solicitar acceso, el nº de socio/a local…).
 *
 * Se guardan en el propio grupo (Domain\Grupos). Los datos que antes se escribían en la
 * configuración de las domiciliaciones SEPA (dirección del acreedor) se aprovechan mientras
 * el grupo no tenga los suyos, para que nada se pierda al unificar.
 */
final class DatosGrupo {

	/** @return array{numero:string, nombre:string, denominacion:string, cif:string, sede:string, cp:string, poblacion:string, provincia:string, provincia_nombre:string, email_contacto:string, iban:string, titular_cuenta:string} */
	public static function de( string $numero ): array {
		$g    = Grupos::por_numero( $numero ) ?? array();
		$sepa = (array) get_option( 'asde_ap_sepa_' . $numero, array() );
		$cual = static function ( ...$valores ): string {
			foreach ( $valores as $v ) {
				if ( '' !== trim( (string) $v ) ) {
					return trim( (string) $v );
				}
			}
			return '';
		};
		$provincia = Grupos::provincia( $numero );
		return array(
			'numero'           => $numero,
			'nombre'           => $cual( $g['nombre'] ?? '', $numero ),
			'denominacion'     => $cual( $g['denominacion'] ?? '' ),
			'cif'              => $cual( $g['cif'] ?? '' ),
			'sede'             => $cual( $g['sede'] ?? '', $sepa['calle'] ?? '' ),
			'cp'               => $cual( $g['cp'] ?? '', $sepa['cp'] ?? '' ),
			'poblacion'        => $cual( $g['poblacion'] ?? '', $sepa['poblacion'] ?? '' ),
			'provincia'        => $provincia,
			'provincia_nombre' => Provincias::nombre( $provincia ),
			'email_contacto'   => $cual( Grupos::email_contacto( $g ) ),
			'iban'             => \AsdeBalears\AreaPrivada\Sepa\Iban::formatear( $cual( $g['iban'] ?? '' ) ),
			'titular_cuenta'   => $cual( $g['titular_cuenta'] ?? '' ),
		);
	}

	/**
	 * Cuenta del grupo para los emails de pago (v0.66.1): IBAN y a nombre de quién está (por defecto, la denominación
	 * fiscal o el nombre del grupo). IBAN vacío si el grupo no lo ha escrito.
	 *
	 * @return array{iban:string, titular:string}
	 */
	public static function cuenta( string $numero ): array {
		$d = self::de( $numero );
		return array(
			'iban'    => $d['iban'],
			'titular' => '' !== $d['titular_cuenta'] ? $d['titular_cuenta'] : ( '' !== $d['denominacion'] ? $d['denominacion'] : $d['nombre'] ),
		);
	}

	/**
	 * Dirección en una línea: calle, código postal y población, provincia. Con los respaldos de de() (la dirección de las
	 * domiciliaciones SEPA y la provincia de la organización); la línea la monta Grupos::direccion() (doc 59, RC-PRE-1).
	 */
	public static function direccion( string $numero ): string {
		return Grupos::direccion( self::de( $numero ) );
	}

	/** Lo que falta para que el grupo pueda dar nº de socio/a y firmar documentos. @return string[] */
	public static function faltan( string $numero ): array {
		$d      = self::de( $numero );
		$faltan = array();
		if ( '' === $d['provincia'] ) {
			$faltan[] = __( 'the province (member numbers cannot be generated without it)', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
		}
		if ( '' === $d['cif'] ) {
			$faltan[] = __( 'the tax ID', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
		}
		if ( '' === $d['sede'] || '' === $d['cp'] || '' === $d['poblacion'] ) {
			$faltan[] = __( 'the full address (street, postcode and town)', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' );
		}
		return $faltan;
	}
}
