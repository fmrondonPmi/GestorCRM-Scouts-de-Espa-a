<?php
namespace AsdeBalears\AreaPrivada\Frontend\Views;

use AsdeBalears\AreaPrivada\Audit\Logger;
use AsdeBalears\AreaPrivada\Domain\DatosGrupo;
use AsdeBalears\AreaPrivada\Domain\Grupo;
use AsdeBalears\AreaPrivada\Domain\Grupos;
use AsdeBalears\AreaPrivada\Domain\NumeroSocio;
use AsdeBalears\AreaPrivada\Emails\Personalizacion;
use AsdeBalears\AreaPrivada\Frontend\Notices;
use AsdeBalears\AreaPrivada\Socios\Numeracion;

defined( 'ABSPATH' ) || exit;

/**
 * Datos del grupo (v0.56, doc 58): nombre, denominación fiscal, CIF, dirección, código postal,
 * población, provincia, email de contacto y nº de grupo, en un solo sitio. Los ve todo el que
 * entra al área privada; los cambia el equipo de Coordinación (asde_grupo_datos). La provincia,
 * el nº de grupo y 4 cifras incrementales forman el nº de socio/a local del grupo.
 */
final class DatosGrupoView extends View {

	public const CAP_EDITAR = 'asde_grupo_datos';

	public function render( string $content = '' ): string {
		if ( ! is_user_logged_in() ) {
			return $this->denegado();
		}
		$numero = Grupo::numero();
		if ( '' === $numero || ! Grupos::por_numero( $numero ) ) {
			return $this->denegado( __( 'The group was not found.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$editable = current_user_can( self::CAP_EDITAR );
		$url      = $this->url( 'grupo_datos' );
		// Pestañas (solo las ve quien puede cambiar los datos): «Datos» y «Personalización de emails».
		$emails = $editable && 'emails' === sanitize_key( wp_unslash( $_GET['pestana'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- solo elige qué pestaña se pinta.
		$tabs   = $editable ? $this->tpl(
			'grupo/pestanas',
			array(
				'url'    => $url,
				'activa' => $emails ? 'emails' : 'datos',
			)
		) : '';
		if ( $emails ) {
			$guardadas = Personalizacion::guardadas( $numero );
			$mensajes  = array();
			foreach ( Personalizacion::catalogo() as $clave => $m ) {
				$g          = $guardadas[ $clave ] ?? null;
				$mensajes[] = $m + array(
					'clave'         => $clave,
					'personalizado' => null !== $g,
					'asunto_actual' => $g['asunto'] ?? $m['asunto'],
					'cuerpo_actual' => $g['cuerpo'] ?? $m['cuerpo'],
				);
			}
			return $this->layout(
				'grupo_datos',
				$tabs . $this->tpl(
					'grupo/emails',
					array(
						'mensajes' => $mensajes,
						'url'      => $url,
					)
				)
			);
		}
		$d = DatosGrupo::de( $numero );
		return $this->layout(
			'grupo_datos',
			$tabs . $this->tpl(
				'grupo/datos',
				array(
					'd'        => $d,
					'editable' => current_user_can( self::CAP_EDITAR ),
					'faltan'   => DatosGrupo::faltan( $numero ),
					'ejemplo'  => NumeroSocio::configurado( $numero ) ? NumeroSocio::formatear( $numero, 1 ) : '',
					'url'      => $this->url( 'grupo_datos' ),
				)
			)
		);
	}

	/** Guarda o restaura un email personalizado (pestaña «Personalización de emails»). */
	private function guardar_email( string $accion ): void {
		check_admin_referer( 'asde_grupo_emails' );
		$volver = add_query_arg( 'pestana', 'emails', $this->url( 'grupo_datos' ) );
		$clave  = sanitize_key( $this->post( 'clave' ) );
		if ( 'restaurar_email_personalizado' === $accion ) {
			if ( Personalizacion::restaurar( $clave ) ) {
				Logger::log( 'email_personalizacion_restaurada', 'grupo', Grupo::numero(), array( 'mensaje' => $clave ) );
				Notices::add( 'success', __( 'The message is back to the original text.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
			}
			$this->redirect( $volver );
		}
		// El cuerpo es HTML del editor: no se pasa por sanitize_text_field; Personalizacion::guardar() lo limpia.
		$r = Personalizacion::guardar( $clave, $this->post( 'asunto' ), wp_unslash( $_POST['cuerpo'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce comprobado arriba; el HTML lo limpia Personalizacion::limpiar_cuerpo().
		if ( is_wp_error( $r ) ) {
			Notices::add( 'error', $r->get_error_message() );
		} else {
			Logger::log( 'email_personalizacion_guardada', 'grupo', Grupo::numero(), array( 'mensaje' => $clave ) );
			Notices::add( 'success', __( 'Message saved: from now on this email goes out with your text.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		}
		$this->redirect( $volver );
	}

	public function handle_post(): void {
		if ( ! current_user_can( self::CAP_EDITAR ) ) {
			wp_die( esc_html__( 'You do not have permission to change the group\'s details.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), 403 );
		}
		$accion = sanitize_key( $this->post( 'asde_action' ) );
		if ( in_array( $accion, array( 'guardar_email_personalizado', 'restaurar_email_personalizado' ), true ) ) {
			$this->guardar_email( $accion );
			return;
		}
		check_admin_referer( 'asde_grupo_datos' );
		$numero = Grupo::numero();
		$antes  = DatosGrupo::de( $numero );
		$nuevos = array(
			'nombre'         => $this->post( 'nombre' ),
			'denominacion'   => $this->post( 'denominacion' ),
			'cif'            => $this->post( 'cif' ),
			'sede'           => $this->post( 'sede' ),
			'cp'             => $this->post( 'cp' ),
			'poblacion'      => $this->post( 'poblacion' ),
			'provincia'      => $this->post( 'provincia' ),
			'email_contacto' => $this->post( 'email_contacto' ),
			'iban'           => $this->post( 'iban' ),
			'titular_cuenta' => $this->post( 'titular_cuenta' ),
		);

		// Cambiar la provincia de un grupo que ya tenía la suya cambia el principio de todos sus números de socio/a.
		$cambia_provincia = '' !== $antes['provincia'] && $nuevos['provincia'] !== $antes['provincia'];
		if ( $cambia_provincia && '1' !== $this->post( 'confirmar_provincia' ) ) {
			Notices::add( 'error', __( 'It has not been saved: to change the province, tick the confirmation box (CRM member numbers with the previous province will no longer be recognised as the group\'s).', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
			$this->redirect( $this->url( 'grupo_datos' ) );
		}

		$r = Grupos::guardar_datos( $numero, $nuevos );
		if ( is_wp_error( $r ) ) {
			Notices::add( 'error', $r->get_error_message() );
			$this->redirect( $this->url( 'grupo_datos' ) );
		}
		if ( $cambia_provincia ) {
			Numeracion::olvidar_cache(); // El análisis de los números usaba la provincia anterior.
		}
		$despues = DatosGrupo::de( $numero );
		$cambios = array_keys( array_filter( $despues, static fn( $v, $k ) => ( $antes[ $k ] ?? '' ) !== $v, ARRAY_FILTER_USE_BOTH ) );
		Logger::log( 'grupo_datos_guardados', 'grupo', $numero, array( 'campos' => $cambios ) );
		Notices::add( 'success', __( 'Group details saved.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) );
		$this->redirect( $this->url( 'grupo_datos' ) );
	}
}
