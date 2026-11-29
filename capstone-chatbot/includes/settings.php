<?php
/**
 * Settings -> Capstone Chatbot (administrators only).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function capstone_chatbot_settings() {
	$defaults = array(
		'base_url'      => 'https://openrouter.ai/api/v1',
		'model'         => '',
		'api_key'       => '',
		'system_prompt' => 'You are a helpful assistant. Keep answers short and clear. Say so when you are not sure.',
	);
	return wp_parse_args( (array) get_option( CAPSTONE_CHATBOT_OPTION, array() ), $defaults );
}

/** A key in wp-config.php wins over one saved on the settings page. */
function capstone_chatbot_api_key() {
	if ( defined( 'CAPSTONE_CHATBOT_API_KEY' ) ) {
		return (string) constant( 'CAPSTONE_CHATBOT_API_KEY' );
	}
	$settings = capstone_chatbot_settings();
	return $settings['api_key'];
}

add_action( 'admin_menu', function () {
	add_options_page( 'Capstone Chatbot', 'Capstone Chatbot', 'manage_options', 'capstone-chatbot', 'capstone_chatbot_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'capstone_chatbot', CAPSTONE_CHATBOT_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'capstone_chatbot_sanitize_settings',
	) );
} );

function capstone_chatbot_sanitize_settings( $input ) {
	$input = (array) $input;
	$old   = capstone_chatbot_settings();
	$new   = $old;

	if ( isset( $input['base_url'] ) ) {
		// https only, so the API key is never sent unencrypted.
		$url = untrailingslashit( esc_url_raw( trim( $input['base_url'] ), array( 'https' ) ) );
		if ( '' === $url ) {
			add_settings_error( CAPSTONE_CHATBOT_OPTION, 'bad_url', 'The API address must start with https://' );
		} else {
			$new['base_url'] = $url;
		}
	}
	if ( isset( $input['model'] ) ) {
		$new['model'] = sanitize_text_field( $input['model'] );
	}
	if ( isset( $input['system_prompt'] ) ) {
		$new['system_prompt'] = sanitize_textarea_field( $input['system_prompt'] );
	}

	// The saved key is never shown again, so a blank box means "keep it".
	if ( ! empty( $input['delete_key'] ) ) {
		$new['api_key'] = '';
	} elseif ( ! empty( $input['api_key'] ) ) {
		$new['api_key'] = trim( sanitize_text_field( $input['api_key'] ) );
	}

	return $new;
}

function capstone_chatbot_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s         = capstone_chatbot_settings();
	$name      = CAPSTONE_CHATBOT_OPTION;
	$in_config = defined( 'CAPSTONE_CHATBOT_API_KEY' );
	?>
	<div class="wrap">
		<h1>Capstone Chatbot</h1>
		<p>Put <code>[capstone_chatbot]</code> on a page to show the chat. Only logged-in users can open that page.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'capstone_chatbot' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="cc-url">API address</label></th>
					<td>
						<input id="cc-url" class="regular-text" type="url" required name="<?php echo esc_attr( $name ); ?>[base_url]" value="<?php echo esc_attr( $s['base_url'] ); ?>">
						<p class="description">Any OpenAI-compatible service. Leave off <code>/chat/completions</code>.</p>
					</td>
				</tr>
				<tr>
					<th><label for="cc-model">Model</label></th>
					<td>
						<input id="cc-model" class="regular-text" name="<?php echo esc_attr( $name ); ?>[model]" value="<?php echo esc_attr( $s['model'] ); ?>">
						<p class="description">Copy the exact model ID from the service's model list.</p>
					</td>
				</tr>
				<tr>
					<th><label for="cc-key">API key</label></th>
					<td>
						<?php if ( $in_config ) : ?>
							<p>Set in <code>wp-config.php</code>.</p>
						<?php else : ?>
							<input id="cc-key" class="regular-text" type="password" autocomplete="new-password" name="<?php echo esc_attr( $name ); ?>[api_key]" value="">
							<p class="description"><?php echo '' === $s['api_key'] ? 'No key saved.' : 'A key is saved. Leave blank to keep it.'; ?></p>
							<?php if ( '' !== $s['api_key'] ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[delete_key]" value="1"> Delete the saved key</label>
							<?php endif; ?>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th><label for="cc-prompt">Instructions for the bot</label></th>
					<td><textarea id="cc-prompt" class="large-text" rows="5" name="<?php echo esc_attr( $name ); ?>[system_prompt]"><?php echo esc_textarea( $s['system_prompt'] ); ?></textarea></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
