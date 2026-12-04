<?php
/**
 * Pestañas de «Datos del grupo» (solo las ve quien puede cambiar los datos).
 *
 * @var string $url    Dirección de la pantalla
 * @var string $activa datos | emails
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- Plantilla: TemplateLoader::render() la incluye dentro de una función; sus variables son locales.
defined( 'ABSPATH' ) || exit;

$items = array(
	'datos'  => array( $url, __( 'Group details', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
	'emails' => array( add_query_arg( 'pestana', 'emails', $url ), __( 'Email customization', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ),
);
?>
<div class="asde-subnav">
	<ul class="asde-subnav__tabs">
		<?php foreach ( $items as $clave => $item ) : ?>
			<li><a href="<?php echo esc_url( $item[0] ); ?>"<?php echo $clave === $activa ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html( $item[1] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</div>
