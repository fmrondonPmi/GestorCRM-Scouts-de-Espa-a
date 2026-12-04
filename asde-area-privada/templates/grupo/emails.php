<?php
/**
 * Datos del grupo → «Personalización de emails»: la lista de mensajes y la ventana para cambiar uno.
 *
 * @var array[]  $mensajes Catálogo de Emails\Personalizacion con 'clave', 'personalizado', 'asunto_actual' y 'cuerpo_actual'
 * @var string   $url      Dirección de Datos del grupo
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- Plantilla: TemplateLoader::render() la incluye dentro de una función; sus variables son locales.
use AsdeBalears\AreaPrivada\Emails\Personalizacion;

defined( 'ABSPATH' ) || exit;

?>
<section class="asde-card" data-asde-plegable="grupo-emails" data-asde-inicio="abierto">
	<h2><?php esc_html_e( 'Email customization', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></h2>
	<p><?php esc_html_e( 'Choose a message and write it your way: the subject and the text. The header with the group\'s name and colours is always added. Messages you do not change go out as always.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></p>

	<table class="asde-table asde-table--emails" data-asde-sin-paginar="catálogo fijo de mensajes">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Message', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Subject', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></span></th>
				<th scope="col"><?php esc_html_e( 'Visualize', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $mensajes as $m ) : ?>
				<?php
				$datos = array(
					'clave'         => $m['clave'],
					'etiqueta'      => $m['etiqueta'],
					'donde'         => $m['donde'],
					'asunto'        => $m['asunto_actual'],
					'cuerpo'        => $m['cuerpo_actual'],
					'personalizado' => $m['personalizado'],
					'variables'     => $m['variables'],
				);
				?>
				<?php $vista = Personalizacion::previsualizar( $m['clave'] ); ?>
				<tr>
					<th scope="row"><?php echo esc_html( $m['etiqueta'] ); ?></th>
					<td data-label="<?php echo esc_attr( esc_attr__( 'Subject', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>"><?php echo esc_html( $m['asunto_actual'] ); ?></td>
					<td><button type="button" class="button" data-asde-email-abrir="<?php echo esc_attr( (string) wp_json_encode( $datos ) ); ?>"><?php esc_html_e( 'Customize', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></button></td>
					<td><button type="button" class="button asde-button-secundario" data-asde-email-ver="<?php echo esc_attr( (string) wp_json_encode( array( 'etiqueta' => $m['etiqueta'], 'asunto' => (string) ( $vista['asunto'] ?? '' ), 'html' => (string) ( $vista['html'] ?? '' ) ) ) ); ?>"><?php esc_html_e( 'Visualize', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="asde-help"><?php esc_html_e( 'The customized text goes out the same in every language.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></p>
</section>

<dialog class="asde-modal asde-modal--email-vista" aria-labelledby="asde-email-vista-titulo" data-asde-email-vista>
	<div class="asde-modal__barra">
		<span class="asde-modal__titulo" id="asde-email-vista-titulo" data-asde-email-vista-titulo></span>
		<button type="button" class="asde-modal__cerrar" data-asde-cerrar aria-label="<?php echo esc_attr( esc_attr__( 'Close', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&times;</button>
	</div>
	<div class="asde-email-vista__cuerpo">
		<p class="asde-email-vista__asunto"><strong><?php esc_html_e( 'Subject', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?>:</strong> <span data-asde-email-vista-asunto></span></p>
		<iframe class="asde-email-vista__marco" sandbox="" title="<?php echo esc_attr( esc_attr__( 'Email preview', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" data-asde-email-vista-marco></iframe>
	</div>
</dialog>

<dialog class="asde-modal asde-modal--email" aria-labelledby="asde-email-titulo" data-asde-email-modal>
	<form method="post" action="<?php echo esc_url( add_query_arg( 'pestana', 'emails', $url ) ); ?>" class="asde-form asde-email-form" data-asde-email-form>
		<?php wp_nonce_field( 'asde_grupo_emails' ); ?>
		<input type="hidden" name="clave" value="" data-asde-email-clave>
		<div class="asde-modal__barra">
			<span class="asde-modal__titulo" id="asde-email-titulo" data-asde-email-titulo></span>
			<button type="button" class="asde-modal__cerrar" data-asde-cerrar aria-label="<?php echo esc_attr( esc_attr__( 'Close', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&times;</button>
		</div>
		<div class="asde-email-form__cuerpo">
			<p class="asde-email-form__donde"><strong><?php esc_html_e( 'Where it is sent:', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></strong> <span data-asde-email-donde></span></p>
			<p>
				<label for="asde-email-asunto"><?php esc_html_e( 'Subject', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></label>
				<input type="text" id="asde-email-asunto" name="asunto" maxlength="200" required data-asde-email-asunto>
			</p>
			<div class="asde-editor" data-asde-editor>
				<label id="asde-email-texto-etiqueta"><?php esc_html_e( 'Message', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></label>
				<div class="asde-editor__barra" role="toolbar" aria-label="<?php echo esc_attr( esc_attr__( 'Text formatting', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">
					<button type="button" data-asde-ed="bold" title="<?php echo esc_attr( esc_attr__( 'Bold', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Bold', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>"><strong>B</strong></button>
					<button type="button" data-asde-ed="italic" title="<?php echo esc_attr( esc_attr__( 'Italic', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Italic', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>"><em>I</em></button>
					<button type="button" data-asde-ed="underline" title="<?php echo esc_attr( esc_attr__( 'Underline', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Underline', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>"><u>U</u></button>
					<button type="button" data-asde-ed="insertUnorderedList" title="<?php echo esc_attr( esc_attr__( 'Bulleted list', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Bulleted list', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&bull;&nbsp;&mdash;</button>
					<button type="button" data-asde-ed="insertOrderedList" title="<?php echo esc_attr( esc_attr__( 'Numbered list', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Numbered list', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">1.&nbsp;&mdash;</button>
					<button type="button" data-asde-ed="link" data-asde-pregunta="<?php echo esc_attr( esc_attr__( 'Address of the link (https://…):', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" title="<?php echo esc_attr( esc_attr__( 'Link', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Link', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&#128279;</button>
					<button type="button" data-asde-ed="unlink" title="<?php echo esc_attr( esc_attr__( 'Remove link', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Remove link', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&#10005;&#128279;</button>
					<button type="button" data-asde-ed="undo" title="<?php echo esc_attr( esc_attr__( 'Undo', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Undo', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&#8630;</button>
					<button type="button" data-asde-ed="redo" title="<?php echo esc_attr( esc_attr__( 'Redo', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>" aria-label="<?php echo esc_attr( esc_attr__( 'Redo', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">&#8631;</button>
					<select data-asde-ed-variable aria-label="<?php echo esc_attr( esc_attr__( 'Insert a data field', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ) ); ?>">
						<option value=""><?php esc_html_e( 'Insert data…', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></option>
					</select>
				</div>
				<div class="asde-editor__area" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="asde-email-texto-etiqueta" data-asde-ed-area></div>
				<textarea name="cuerpo" hidden data-asde-ed-valor></textarea>
				<p class="asde-help"><?php esc_html_e( 'The words between braces, such as {grupo}, are replaced with the real data when the email is sent. Choose them from “Insert data…”.', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></p>
			</div>
			<p class="asde-form__acciones">
				<button type="submit" name="asde_action" value="guardar_email_personalizado" class="button button-primary"><?php esc_html_e( 'Save message', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></button>
				<button type="submit" name="asde_action" value="restaurar_email_personalizado" class="button asde-button-secundario" formnovalidate data-asde-email-restaurar hidden><?php esc_html_e( 'Back to the original text', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></button>
				<button type="button" class="button asde-button-secundario" data-asde-cerrar><?php esc_html_e( 'Cancel', 'asde-scouts-de-espana-gestor-crm-para-grupos-scouts' ); ?></button>
			</p>
		</div>
	</form>
</dialog>
