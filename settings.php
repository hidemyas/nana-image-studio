<?php
/**
 * Settings screen for site administrators.
 *
 * @package Nana_Image_Studio
 */

namespace YusufKaragoz\NanaStudio;

defined( 'ABSPATH' ) || exit;

/**
 * Render the settings form.
 */
function settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$options = config();
	$source  = key_info()[1];
	?>
	<div class="wrap" id="wpai-settings">
		<form class="wa wa-settings" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nana_studio_save">
			<?php wp_nonce_field( 'nana_studio', 'nonce' ); ?>
			<header>
				<div class="wa-brand"><img src="<?php echo esc_attr( logo_url() ); ?>" width="54" height="54" alt="">
					<div><strong><span>Nana</span> Image Studio</strong><small><?php echo esc_html__( 'Image studio', 'nana-image-studio' ); ?></small></div>
				</div>
				<a href="https://yusufkaragoz.tr/">Yusuf Karagöz ↗</a>
			</header>
			<fieldset class="wa-columns">
				<section>
					<h2><span class="dashicons dashicons-admin-network"></span><?php echo esc_html__( 'Gemini connection', 'nana-image-studio' ); ?></h2>
					<?php
					if ( get_option( 'nana_studio_key' ) && ! saved_key() ) :
						?>
						<p class="wa-error"><?php esc_html_e( 'The saved key cannot be decrypted. Enter it again or remove it.', 'nana-image-studio' ); ?></p><?php endif; ?><p id="wpai-source" data-source="<?php echo esc_html__( 'Key source', 'nana-image-studio' ); ?>" data-empty="<?php echo esc_html__( 'Not connected', 'nana-image-studio' ); ?>">
						<?php echo $source ? esc_html__( 'Key source', 'nana-image-studio' ) . ' · ' . esc_html( $source ) : esc_html__( 'Not connected', 'nana-image-studio' ); ?>
					</p>
					<?php if ( 'wp-config.php' !== $source ) : ?>
						<label class="wa-field"><?php echo esc_html__( 'API key', 'nana-image-studio' ); ?>
							<input name="key" type="password" autocomplete="new-password" placeholder="<?php echo $source ? '••••••••••••' : 'Google AI Studio'; ?>">
						</label>
						<label id="wpai-clear" <?php echo 'Nana Image Studio' !== $source ? 'hidden' : ''; ?>><input type="checkbox" name="clear" value="1"><?php echo esc_html__( 'Remove saved key', 'nana-image-studio' ); ?></label>
					<?php endif; ?>
					<p><?php echo esc_html__( 'Falls back to the WordPress Google connector when no key is saved.', 'nana-image-studio' ); ?></p>
					<label class="wa-field"><?php echo esc_html__( 'Image model', 'nana-image-studio' ); ?>
						<select name="model">
							<?php foreach ( MODELS as $id => $title ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $options['model'], $id ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<button type="button" class="wa-outline" id="wpai-test" hidden><?php echo esc_html__( 'Test connection', 'nana-image-studio' ); ?></button>
					<hr>
					<label class="wa-field"><?php echo esc_html__( 'Estimated USD per image', 'nana-image-studio' ); ?>
						<input name="rate" type="number" min="0" step="any" value="<?php echo esc_attr( $options['rate'] ); ?>">
					</label>
					<p><?php echo esc_html__( 'Set to 0 to hide estimates. Token counts come from Gemini.', 'nana-image-studio' ); ?></p>
					<a href="https://ai.google.dev/gemini-api/docs/pricing" target="_blank" rel="noreferrer"><?php echo esc_html__( 'Gemini pricing ↗', 'nana-image-studio' ); ?></a>
				</section>
				<section>
					<h2><span class="dashicons dashicons-editor-alignleft"></span><?php echo esc_html__( 'Prompt library', 'nana-image-studio' ); ?></h2>
					<p><?php echo esc_html__( 'The selected prompt is used for every new upload.', 'nana-image-studio' ); ?></p>
					<div id="wpai-rows">
					<?php foreach ( $options['prompts'] as $i => $row ) : ?>
						<article class="<?php echo $options['default'] === $i ? 'wa-selected' : ''; ?>">
							<div class="wa-line">
								<label><input type="radio" name="default" value="<?php echo (int) $i; ?>" required <?php checked( $options['default'], $i ); ?>><?php echo esc_html__( 'Default', 'nana-image-studio' ); ?></label>
								<button type="button" class="wa-link" hidden><?php echo esc_html__( 'Delete', 'nana-image-studio' ); ?></button>
							</div>
							<input type="text" required name="titles[]" maxlength="100" aria-label="<?php echo esc_html__( 'Prompt name', 'nana-image-studio' ); ?>" value="<?php echo esc_attr( $row[0] ); ?>">
							<textarea required name="texts[]" rows="3" maxlength="3000" aria-label="<?php echo esc_html__( 'Prompt text', 'nana-image-studio' ); ?>"><?php echo esc_textarea( $row[1] ); ?></textarea>
						</article>
					<?php endforeach; ?>
					</div>
					<button type="button" class="wa-outline" id="wpai-add" hidden><?php echo esc_html__( 'Add prompt', 'nana-image-studio' ); ?></button>
				</section>
			<?php access_fields( $options ); ?>
			</fieldset>
			<footer>
				<div role="status" id="wpai-status" data-saved="<?php echo esc_html__( 'Settings saved.', 'nana-image-studio' ); ?>" data-tested="<?php echo esc_html__( 'Model access verified.', 'nana-image-studio' ); ?>" data-error="<?php echo esc_html__( 'Request failed. Refresh the page.', 'nana-image-studio' ); ?>">
				<?php
				if ( isset( $_GET['wpai_saved'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wpai_saved'] ) ), 'nana_studio_saved' ) ) {
					echo esc_html__( 'Settings saved.', 'nana-image-studio' );}
				?>
				</div>
				<button type="submit" class="wa-primary"><?php echo esc_html__( 'Save settings', 'nana-image-studio' ); ?></button>
			</footer>
		</form>
	</div>
	<?php
}
/**
 * Render role, request and privacy settings.
 *
 * @param array $options Saved preferences.
 */
function access_fields( $options ) {
	$counts = usage();
	?>
	<section>
		<h2><?php esc_html_e( 'AI access', 'nana-image-studio' ); ?></h2>
		<p><?php esc_html_e( 'Administrators can generate images. Allow additional roles below. Local cropping requires media editing permission.', 'nana-image-studio' ); ?></p>
		<?php foreach ( wp_roles()->role_objects as $slug => $role ) : ?>
			<?php if ( $role->has_cap( 'upload_files' ) && ! $role->has_cap( 'manage_options' ) ) : ?>
				<label class="wa-field"><input type="checkbox" name="roles[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $options['roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( wp_roles()->role_names[ $slug ] ) ); ?></label>
			<?php endif; ?>
		<?php endforeach; ?>
		<hr>
		<label class="wa-field"><input type="checkbox" name="strip" value="1" <?php checked( $options['strip'] ); ?>> <?php esc_html_e( 'Remove metadata before sending to Google', 'nana-image-studio' ); ?></label>
		<p><?php esc_html_e( 'AI editing sends a copy of the image and instructions to Gemini. Metadata removal uses GD and re-encodes the copy. Google may charge for requests.', 'nana-image-studio' ); ?></p>
		<a href="https://ai.google.dev/gemini-api/terms"><?php esc_html_e( 'Gemini terms', 'nana-image-studio' ); ?></a> · <a href="https://policies.google.com/privacy"><?php esc_html_e( 'Google Privacy Policy', 'nana-image-studio' ); ?></a>
	</section>
	<section>
		<h2><?php esc_html_e( 'Site request limits', 'nana-image-studio' ); ?></h2>
		<p><?php esc_html_e( 'Each AI generation attempt counts, including failed requests. Connection tests and crops are excluded. Set 0 for unlimited requests.', 'nana-image-studio' ); ?></p>
		<label class="wa-field"><?php esc_html_e( 'Daily limit', 'nana-image-studio' ); ?><input type="number" min="0" name="daily" value="<?php echo (int) $options['daily']; ?>"></label>
		<p><?php esc_html_e( 'Today', 'nana-image-studio' ); ?> · <?php echo (int) $counts['daily']; ?></p>
		<label class="wa-field"><?php esc_html_e( 'Monthly limit', 'nana-image-studio' ); ?><input type="number" min="0" name="monthly" value="<?php echo (int) $options['monthly']; ?>"></label>
		<p><?php esc_html_e( 'This month', 'nana-image-studio' ); ?> · <?php echo (int) $counts['monthly']; ?></p>
	</section>
	<?php
}
