<?php
/**
 * Email a Tesorería y a la dirección del evento (v0.66.1): quién no ha pagado, con los datos de contacto del
 * participante y de sus tutores. Lleva datos personales: no se guarda en el registro de emails.
 *
 * @var string  $grupo
 * @var string  $evento
 * @var string  $numero  E6840012
 * @var string  $saludo
 * @var array[] $lista   AvisoImpagos::pendientes()
 * @var string  $total   Suma de lo pendiente, «138,00 €»
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- Plantilla: TemplateLoader::render() la incluye dentro de una función; sus variables son locales.
use AsdeBalears\AreaPrivada\Domain\Secciones;
use AsdeBalears\AreaPrivada\Frontend\Colores;
use AsdeBalears\AreaPrivada\Idiomas\Idioma;
use AsdeBalears\AreaPrivada\Tesoreria\Calculadora;

defined( 'ABSPATH' ) || exit;

$col   = Colores::para_email();
$p     = 'margin:0 0 16px;';
$celda = 'padding:8px 10px;border-bottom:1px solid ' . esc_attr( $col['fondo'] ) . ';vertical-align:top;font-size:13px;line-height:1.5;';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( Idioma::actual() ); ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;padding:0;background:<?php echo esc_attr( $col['fondo'] ); ?>;font-family:'Open Sans',Helvetica,Arial,sans-serif;color:<?php echo esc_attr( $col['texto'] ); ?>;">
	<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:<?php echo esc_attr( $col['fondo'] ); ?>;padding:24px 12px;">
		<tr><td align="center">
			<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:680px;background:<?php echo esc_attr( $col['tarjeta'] ); ?>;border-radius:6px;overflow:hidden;">
				<tr><td style="background:<?php echo esc_attr( $col['primary'] ); ?>;color:<?php echo esc_attr( $col['on_primary'] ); ?>;padding:20px 28px;font-size:18px;font-weight:600;">
					<?php echo esc_html( $grupo ); ?> · <?php esc_html_e( 'Events', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?>
				</td></tr>
				<tr><td style="padding:28px;font-size:15px;line-height:1.6;">
					<p style="<?php echo esc_attr( $p ); ?>"><?php echo wp_kses( $saludo ? sprintf( /* translators: %s: text */ __( 'Hello, %s:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), esc_html( $saludo ) ) : __( 'Hello:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), asde_html_permitido() ); ?></p>
					<p style="<?php echo esc_attr( $p ); ?>"><?php echo wp_kses( sprintf( /* translators: 1: text, 2: text, 3: number, 4: text */ __( 'A payment notice has just been sent for %1$s (%2$s). These %3$d sign-ups still have a payment pending, %4$s in total:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), '<strong>' . esc_html( $evento ) . '</strong>', esc_html( $numero ), count( $lista ), '<strong>' . esc_html( $total ) . '</strong>' ), asde_html_permitido() ); ?></p>
					<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:0 0 16px;">
						<tr style="text-align:left;font-size:12px;color:<?php echo esc_attr( $col['atenuado'] ); ?>;">
							<th style="padding:8px 10px;"><?php esc_html_e( 'Participant', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
							<th style="padding:8px 10px;"><?php esc_html_e( 'Pending', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
							<th style="padding:8px 10px;"><?php esc_html_e( 'Contact', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
							<th style="padding:8px 10px;"><?php esc_html_e( 'Tutors', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
						</tr>
						<?php foreach ( $lista as $l ) : ?>
							<tr>
								<td style="<?php echo esc_attr( $celda ); ?>"><strong><?php echo esc_html( $l['nombre'] ); ?></strong><?php if ( '' !== $l['seccion'] ) : ?><br><?php echo esc_html( Secciones::nombre( $l['seccion'] ) ); ?><?php endif; ?></td>
								<td style="<?php echo esc_attr( $celda ); ?>"><?php echo esc_html( Calculadora::euros( $l['pendiente'] ) ); ?><br><?php echo esc_html( $l['referencia'] ); ?></td>
								<td style="<?php echo esc_attr( $celda ); ?>">
									<?php if ( '' !== $l['email'] ) : ?><?php echo esc_html( $l['email'] ); ?><br><?php endif; ?>
									<?php if ( '' !== $l['movil'] ) : ?><?php echo esc_html( $l['movil'] ); ?><?php endif; ?>
									<?php if ( '' === $l['email'] && '' === $l['movil'] ) : ?>–<?php endif; ?>
								</td>
								<td style="<?php echo esc_attr( $celda ); ?>">
									<?php foreach ( $l['tutores'] as $t ) : ?>
										<?php echo esc_html( trim( $t['nombre'] . ' ' . $t['apellidos'] ) ); ?><?php if ( '' !== $t['email'] ) : ?><br><?php echo esc_html( $t['email'] ); ?><?php endif; ?><br>
									<?php endforeach; ?>
									<?php if ( ! $l['tutores'] ) : ?>–<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
					<p style="margin:0;font-size:13px;color:<?php echo esc_attr( $col['atenuado'] ); ?>;"><?php esc_html_e( 'This email contains personal data: please do not forward it or keep it longer than needed.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></p>
				</td></tr>
			</table>
		</td></tr>
	</table>
</body>
</html>
