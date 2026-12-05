<?php
namespace AsdeBalears\AreaPrivada\Tienda;

use AsdeBalears\AreaPrivada\Domain\Grupo;

defined( 'ABSPATH' ) || exit;

/**
 * Configuración de los pedidos de uniforme de cada grupo (opción
 * asde_ap_tienda_<grupo>): precio de la camisa, modelos y tallas, insignias
 * (nombre, dónde va, precio e imagen), guías de tallas y de colocación, si los
 * pedidos están abiertos y el texto que explica cómo pagar.
 *
 * Las imágenes son adjuntos de la biblioteca de medios de WordPress (su id).
 * Un precio de insignia vacío (null) es «por confirmar»: se puede pedir, y
 * Tesorería cobra el importe real al validar el pago.
 */
final class Config {

	private const OPTION = 'asde_ap_tienda_';

	/** Camisa scout oficial de ASDE: tallas de las tablas de medidas (2026-09-29). */
	public const MODELOS = array(
		'masculina' => array(
			'nombre' => 'Camisa masculina',
			'tallas' => array( '6', '8', '10', '12', '14', '16', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL' ),
		),
		'femenina'  => array(
			'nombre' => 'Camisa femenina',
			'tallas' => array( '12', '14', '16', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL' ),
		),
	);

	/** Para quién es cada modelo de ASDE (v0.29, inventario: «si es de chica o chico»). */
	/** Etiquetas traducidas al idioma de WordPress (doc 62). @return array<array-key, mixed> */
	public static function para_quien(): array {
		return array(
		'masculina' => __( 'boy', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
		'femenina'  => __( 'girl', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ),
	);
	}

	public const MAX_INSIGNIAS = 10;

	/** @return array{precio_camisa:float, modelos:array, tallas_especiales:string[], insignias:array, guia_insignias:int, abierto:bool, texto_pago:string} */
	public static function defaults(): array {
		$modelos = array();
		foreach ( self::MODELOS as $id => $m ) {
			$modelos[ $id ] = $m + array( 'guia' => 0 );
		}
		return array(
			'precio_camisa'     => 25.0,
			'modelos'           => $modelos,
			'tallas_especiales' => array( '3XL' ),
			'insignias'         => array(),
			'guia_insignias'    => 0,
			'abierto'           => true,
			'texto_pago'        => '',
			// v0.39 (doc 48, P-178): una cuenta y un Bizum por grupo.
			'iban'              => '',
			'bizum'             => '',
			// v0.39 (fase 4): la tienda pública (compra sin sesión) y los días que se espera el pago de esas compras.
			'publica'           => false,
			// v0.49 (doc 48, T5): texto del enlace a la tienda pública en el menú de la web ('' = sin enlace).
			'menu_tienda'       => '',
			// v0.46 (doc 48, T3): el grupo cobra con datáfono (en persona); apagado por defecto.
			'datafono'          => false,
			// v0.62: formas de pago que acepta el grupo (transferencia, bizum, fisico, datafono); por defecto las tres de siempre.
			'formas'            => array( 'transferencia', 'bizum', 'fisico' ),
			'dias_sin_pagar'    => 14,
			// v0.40 (fase 5): pedidos de socios sin pagar: recordatorio a los N días y cancelación a los M (0 = nunca).
			'dias_aviso_socios'    => 7,
			'dias_cancelar_socios' => 0,
			// v0.65 (petición del usuario, 2026-12-05): se paga al entregar, así que los pedidos sin pagar también pueden ir al pedido al proveedor; apagado por defecto.
			'pedir_sin_pagar'      => false,
		);
	}

	/** Configuración del grupo (lo guardado sobre los valores por defecto). */
	public static function de( string $grupo = '' ): array {
		$grupo = '' !== $grupo ? $grupo : Grupo::numero();
		$c     = (array) get_option( self::OPTION . $grupo, array() );
		$d     = self::defaults();
		$cfg   = array_merge( $d, array_intersect_key( $c, $d ) );

		$cfg['precio_camisa'] = max( 0.0, round( (float) $cfg['precio_camisa'], 2 ) );
		$modelos              = array();
		foreach ( (array) $cfg['modelos'] as $id => $m ) {
			$id     = sanitize_key( (string) $id );
			$tallas = array_values( array_filter( array_map( static fn( $t ) => mb_substr( trim( (string) $t ), 0, 10 ), (array) ( $m['tallas'] ?? array() ) ) ) );
			if ( '' !== $id && $tallas ) {
				$modelos[ $id ] = array(
					'nombre' => mb_substr( (string) ( $m['nombre'] ?? $id ), 0, 60 ),
					'tallas' => $tallas,
					'guia'   => (int) ( $m['guia'] ?? 0 ),
				);
			}
		}
		$cfg['modelos']           = $modelos ?: $d['modelos'];
		$cfg['tallas_especiales'] = array_values( array_filter( array_map( 'strval', (array) $cfg['tallas_especiales'] ) ) );
		$insignias                = array();
		foreach ( (array) $cfg['insignias'] as $id => $i ) {
			$id = sanitize_key( (string) $id );
			if ( '' === $id || '' === trim( (string) ( $i['nombre'] ?? '' ) ) ) {
				continue;
			}
			$insignias[ $id ] = array(
				'nombre' => mb_substr( (string) $i['nombre'], 0, 80 ),
				'lugar'  => mb_substr( (string) ( $i['lugar'] ?? '' ), 0, 60 ),
				'precio' => isset( $i['precio'] ) && '' !== $i['precio'] && null !== $i['precio'] ? max( 0.0, round( (float) $i['precio'], 2 ) ) : null,
				'imagen' => (int) ( $i['imagen'] ?? 0 ),
				'activa' => ! isset( $i['activa'] ) || (bool) $i['activa'],
			);
		}
		$cfg['insignias']      = $insignias;
		$cfg['guia_insignias'] = (int) $cfg['guia_insignias'];
		$cfg['abierto']        = (bool) $cfg['abierto'];
		$cfg['texto_pago']     = mb_substr( (string) $cfg['texto_pago'], 0, 600 );
		$cfg['iban']           = self::iban( (string) $cfg['iban'] );
		$cfg['bizum']          = self::bizum( (string) $cfg['bizum'] );
		$cfg['publica']        = (bool) $cfg['publica'];
		$cfg['menu_tienda']    = mb_substr( trim( (string) $cfg['menu_tienda'] ), 0, 40 );
		// Los grupos que ya tenían el datáfono activado lo conservan al estrenar la lista de formas.
		if ( ! array_key_exists( 'formas', $c ) && ! empty( $c['datafono'] ) ) {
			$cfg['formas'][] = 'datafono';
		}
		$cfg['formas']         = self::formas_validas( (array) $cfg['formas'] );
		$cfg['datafono']       = in_array( 'datafono', $cfg['formas'], true );
		$cfg['dias_sin_pagar'] = min( 90, max( 0, (int) $cfg['dias_sin_pagar'] ) );
		$cfg['dias_aviso_socios']    = min( 90, max( 0, (int) $cfg['dias_aviso_socios'] ) );
		$cfg['dias_cancelar_socios'] = min( 180, max( 0, (int) $cfg['dias_cancelar_socios'] ) );
		$cfg['pedir_sin_pagar']      = (bool) $cfg['pedir_sin_pagar'];
		return $cfg;
	}

	/**
	 * Se queda con las formas de pago que existen, sin repetir y en el orden de la tienda.
	 *
	 * @param array<int|string, mixed> $formas Claves de forma de pago.
	 * @return string[]
	 */
	public static function formas_validas( array $formas ): array {
		$formas = array_map( 'strval', $formas );
		return array_values( array_filter( array_keys( PedidosTable::formas() ), static fn( $f ) => in_array( $f, $formas, true ) ) );
	}

	/** IBAN en mayúsculas y con espacios cada cuatro cifras, o '' si no tiene pinta de IBAN. */
	public static function iban( string $iban ): string {
		$iban = strtoupper( preg_replace( '/\s+/', '', $iban ) );
		return preg_match( '/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban ) ? trim( chunk_split( $iban, 4, ' ' ) ) : '';
	}

	/** Teléfono de Bizum (9 a 15 cifras, con un + inicial opcional), o ''. */
	public static function bizum( string $telefono ): string {
		$t = preg_replace( '/[\s.-]+/', '', $telefono );
		return preg_match( '/^\+?\d{9,15}$/', $t ) ? $t : '';
	}

	public static function guardar( array $cfg, string $grupo = '' ): void {
		$grupo = '' !== $grupo ? $grupo : Grupo::numero();
		update_option( self::OPTION . $grupo, array_intersect_key( $cfg, self::defaults() ), false );
	}

	public static function borrar( string $grupo ): void {
		delete_option( self::OPTION . $grupo );
	}

	/** @return array<string, array> Insignias que se pueden pedir. */
	public static function insignias_activas( array $cfg ): array {
		return array_filter( $cfg['insignias'], static fn( array $i ) => $i['activa'] );
	}

	public static function talla_valida( array $cfg, string $modelo, string $talla ): bool {
		return isset( $cfg['modelos'][ $modelo ] ) && in_array( $talla, $cfg['modelos'][ $modelo ]['tallas'], true );
	}

	public static function es_especial( array $cfg, string $talla ): bool {
		return in_array( $talla, $cfg['tallas_especiales'], true );
	}

	/** «Camisa femenina (chica)»: el nombre del modelo y, en los dos de ASDE, para quién es (v0.29). */
	public static function nombre_modelo( array $cfg, string $modelo ): string {
		$nombre = (string) ( $cfg['modelos'][ $modelo ]['nombre'] ?? $modelo );
		return isset( self::para_quien()[ $modelo ] ) ? sprintf( '%s (%s)', $nombre, ( self::para_quien()[ $modelo ] ) ) : $nombre;
	}

	/**
	 * El modelo a partir de lo que se escribe (v0.29, importar el inventario): su clave
	 * («femenina»), su nombre («Camisa femenina») o para quién es («chica»). '' si no es ninguno.
	 */
	public static function modelo_de( string $texto, array $cfg ): string {
		$clave = static fn( string $s ): string => mb_strtolower( remove_accents( trim( $s ) ) );
		$t     = $clave( $texto );
		if ( '' === $t ) {
			return '';
		}
		foreach ( $cfg['modelos'] as $id => $m ) {
			if ( $t === (string) $id || $t === $clave( (string) $m['nombre'] ) || $t === $clave( self::nombre_modelo( $cfg, (string) $id ) ) ) {
				return (string) $id;
			}
		}
		foreach ( self::para_quien() as $id => $quien ) {
			if ( isset( $cfg['modelos'][ $id ] ) && ( $t === $quien || $t === $clave( $quien ) ) ) {
				return $id;
			}
		}
		return '';
	}

	/** La talla tal como está en el modelo («m» → «M»), o '' si el modelo no la tiene. */
	public static function talla_de( array $cfg, string $modelo, string $talla ): string {
		foreach ( (array) ( $cfg['modelos'][ $modelo ]['tallas'] ?? array() ) as $t ) {
			if ( 0 === strcasecmp( (string) $t, trim( $talla ) ) ) {
				return (string) $t;
			}
		}
		return '';
	}

	/** Identificador para una insignia nueva a partir de su nombre. */
	public static function id_para( string $nombre, array $existentes ): string {
		$base = substr( sanitize_key( remove_accents( str_replace( ' ', '-', strtolower( $nombre ) ) ) ), 0, 30 ) ?: 'insignia';
		$id   = $base;
		for ( $n = 2; isset( $existentes[ $id ] ); $n++ ) {
			$id = $base . '-' . $n;
		}
		return $id;
	}

	/**
	 * Tabla de medidas de la camisa de un modelo (v0.12.5): la imagen que el grupo haya
	 * puesto en la configuración o, si no, la de ASDE que va dentro del plugin
	 * (assets/img/medidas-camisa-<modelo>.png). '' si no hay ninguna.
	 */
	public static function guia_medidas( array $cfg, string $modelo ): string {
		$propia = self::imagen( (int) ( $cfg['modelos'][ $modelo ]['guia'] ?? 0 ), 'full' );
		if ( '' !== $propia ) {
			return $propia;
		}
		$fichero = 'assets/img/medidas-camisa-' . sanitize_key( $modelo ) . '.png';
		return is_readable( ASDE_AP_DIR . $fichero ) ? plugins_url( $fichero, ASDE_AP_FILE ) : '';
	}

	/** URL de una imagen de la configuración (adjunto), o ''. */
	public static function imagen( int $adjunto, string $tamano = 'medium' ): string {
		return $adjunto ? (string) wp_get_attachment_image_url( $adjunto, $tamano ) : '';
	}
}
