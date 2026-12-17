<?php
/**
 * Pestañas de Tesorería + selector de ronda.
 *
 * @var array<string, string> $items
 * @var string                $activo
 * @var string                $ronda
 * @var string[]              $rondas
 * @var array<string, string>  $enlaces Accesos directos a los informes de pagos (etiqueta => dirección; v0.37)
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- Plantilla: TemplateLoader::render() la incluye dentro de una función; sus variables son locales.
use AsdeBalears\AreaPrivada\Frontend\Pages;

defined( 'ABSPATH' ) || exit;
?>
<div class="asde-subnav">
	<ul class="asde-subnav__tabs">
		<?php foreach ( $items as $key => $label ) : ?>
			<li>
				<a href="<?php echo esc_url( Pages::url( $key, array( 'ronda' => $ronda ) ) ); ?>"<?php echo $key === $activo ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			</li>
		<?php endforeach; ?>
		<?php foreach ( ( $enlaces ?? array() ) as $etiqueta => $destino ) : ?>
			<?php /* v0.58: el informe del banco es una descarga (Excel): sin la transición de página de Enfold. */ ?>
			<?php if ( str_contains( $destino, 'formato=xlsx' ) ) : ?>
				<li class="asde-subnav__informe"><a class="no-transition" href="<?php echo esc_url( $destino ); ?>" data-asde-descarga><?php echo esc_html( $etiqueta ); ?> ↓</a></li>
			<?php else : ?>
				<li class="asde-subnav__informe"><a href="<?php echo esc_url( $destino ); ?>"><?php echo esc_html( $etiqueta ); ?> ↗</a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
	<form method="get" class="asde-subnav__ronda">
		<label for="asde-ronda"><?php esc_html_e( 'Round', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></label>
		<select id="asde-ronda" name="ronda" data-asde-autoenviar>
			<?php foreach ( $rondas as $r ) : ?>
				<option value="<?php echo esc_attr( $r ); ?>" <?php selected( $ronda, $r ); ?>><?php echo esc_html( $r ); ?></option>
			<?php endforeach; ?>
			<?php $siguiente = ( (int) substr( $rondas[0] ?? $ronda, 0, 4 ) + 1 ) . '-' . ( (int) substr( $rondas[0] ?? $ronda, 0, 4 ) + 2 ); ?>
			<?php if ( ! in_array( $siguiente, $rondas, true ) ) : ?>
				<option value="<?php echo esc_attr( $siguiente ); ?>" <?php selected( $ronda, $siguiente ); ?>><?php echo esc_html( sprintf( /* translators: %s: text */ __( '%s (prepare)', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ), $siguiente ) ); ?></option>
			<?php endif; ?>
		</select>
		<?php /* v0.66.5: sin <noscript> (en producción algo recortaba la página desde esa etiqueta); el botón solo se ve sin JavaScript (CSS). */ ?>
		<button type="submit" class="button asde-solo-sin-js"><?php esc_html_e( 'View', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></button>
	</form>
</div>
