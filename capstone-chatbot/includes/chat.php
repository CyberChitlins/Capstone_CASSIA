<?php
/**
 * The chat page and the code that sends messages to the model.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------- The page ----------

// Logged-out visitors who open a page with the chatbot go to the login screen.
add_action( 'template_redirect', function () {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || ! has_shortcode( $post->post_content, 'capstone_chatbot' ) ) {
		return;
	}
	// Tell caching plugins and the browser not to keep a copy of this page.
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'Cache-Control: no-store, private, max-age=0' );

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( get_permalink( $post ) ) );
		exit;
	}
} );

add_shortcode( 'capstone_chatbot', 'capstone_chatbot_shortcode' );

function capstone_chatbot_shortcode() {
	// Second check, in case the page content is shown some other way.
	if ( ! is_user_logged_in() ) {
		return '<p><a href="' . esc_url( wp_login_url( (string) get_permalink() ) ) . '">Log in</a> to use the chatbot.</p>';
	}

	$base = plugins_url( '/', dirname( __DIR__ ) . '/capstone-chatbot.php' );
	wp_enqueue_style( 'capstone-chatbot', $base . 'assets/assistant.css', array(), CAPSTONE_CHATBOT_VERSION );
	wp_enqueue_script( 'capstone-chatbot', $base . 'assets/assistant.js', array(), CAPSTONE_CHATBOT_VERSION, true );
	// InfinityFree blocks web addresses with "chat" in the file name, so these files avoid it.
	// Note: the API key is never sent to the page.
	wp_localize_script( 'capstone-chatbot', 'capstoneChatbot', array(
		'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'capstone_chatbot' ),
		'loginUrl'   => wp_login_url( (string) get_permalink() ),
		'maxHistory' => CAPSTONE_CHATBOT_MAX_HISTORY,
	) );

	$user = wp_get_current_user();
	ob_start();
	?>
	<div class="capstone-chat">
		<div class="capstone-chat__top">
			<strong>Hi, <?php echo esc_html( $user->display_name ); ?></strong>
			<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log out</a>
		</div>
		<div class="capstone-chat__log" role="log" aria-live="polite"></div>
		<form class="capstone-chat__form">
			<input type="text" aria-label="Message" placeholder="Type a message" autocomplete="off" required maxlength="<?php echo (int) CAPSTONE_CHATBOT_MAX_MESSAGE; ?>">
			<button type="submit">Send</button>
		</form>
	</div>
	<?php
	return ob_get_clean();
}

// ---------- Sending a message ----------

// WordPress runs the "nopriv" action for logged-out visitors and the other
// one for logged-in users, so a logged-out visitor never reaches the model.
add_action( 'wp_ajax_nopriv_capstone_chatbot', 'capstone_chatbot_reject_logged_out' );
add_action( 'wp_ajax_capstone_chatbot', 'capstone_chatbot_handle_message' );

function capstone_chatbot_reject_logged_out() {
	wp_send_json_error( array( 'message' => 'Please log in to use the chatbot.' ), 401 );
}

function capstone_chatbot_handle_message() {
	if ( ! is_user_logged_in() ) {
		capstone_chatbot_reject_logged_out();
	}
	// The nonce proves the request came from our own chat page (CSRF protection).
	if ( ! check_ajax_referer( 'capstone_chatbot', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'This page is out of date. Refresh it and try again.' ), 400 );
	}

	$raw     = isset( $_POST['message'] ) && is_string( $_POST['message'] ) ? wp_unslash( $_POST['message'] ) : '';
	$message = trim( wp_check_invalid_utf8( $raw ) );
	if ( '' === $message || mb_strlen( $message ) > CAPSTONE_CHATBOT_MAX_MESSAGE ) {
		wp_send_json_error( array( 'message' => 'Messages must be 1 to ' . CAPSTONE_CHATBOT_MAX_MESSAGE . ' characters.' ), 400 );
	}

	$history_json = isset( $_POST['history'] ) && is_string( $_POST['history'] ) ? wp_unslash( $_POST['history'] ) : '[]';
	$reply        = capstone_chatbot_ask_model( $message, capstone_chatbot_clean_history( json_decode( $history_json, true ) ) );

	if ( is_wp_error( $reply ) ) {
		error_log( 'Capstone Chatbot: ' . $reply->get_error_message() );
		$text = 'The chatbot is not available right now. Please try again later.';
		if ( current_user_can( 'manage_options' ) ) {
			$text .= ' (Admin only: ' . $reply->get_error_message() . ')';
		}
		wp_send_json_error( array( 'message' => $text ), 502 );
	}
	wp_send_json_success( array( 'reply' => $reply ) );
}

/**
 * The history comes from the browser, so don't trust it: keep only recent
 * user/assistant text. A visitor can't add their own "system" instructions.
 */
function capstone_chatbot_clean_history( $history ) {
	$clean = array();
	if ( ! is_array( $history ) ) {
		return $clean;
	}
	foreach ( array_slice( $history, -CAPSTONE_CHATBOT_MAX_HISTORY ) as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['role'], $item['content'] ) || ! is_string( $item['content'] ) ) {
			continue;
		}
		if ( ! in_array( $item['role'], array( 'user', 'assistant' ), true ) ) {
			continue;
		}
		$clean[] = array(
			'role'    => $item['role'],
			'content' => mb_substr( $item['content'], 0, CAPSTONE_CHATBOT_MAX_MESSAGE * 2 ),
		);
	}
	return $clean;
}

/** Returns the reply text, or a WP_Error. */
function capstone_chatbot_ask_model( $message, $history ) {
	$settings = capstone_chatbot_settings();
	$key      = capstone_chatbot_api_key();
	if ( '' === $key || '' === $settings['model'] ) {
		return new WP_Error( 'not_set_up', 'Add the API key and model in Settings > Capstone Chatbot.' );
	}

	$messages = array_merge(
		array( array( 'role' => 'system', 'content' => $settings['system_prompt'] ) ),
		$history,
		array( array( 'role' => 'user', 'content' => $message ) )
	);

	$response = wp_safe_remote_post( $settings['base_url'] . '/chat/completions', array(
		'timeout'     => 25,
		'redirection' => 0,
		'headers'     => array(
			'Authorization' => 'Bearer ' . $key,
			'Content-Type'  => 'application/json',
		),
		'body'        => wp_json_encode( array(
			'model'      => $settings['model'],
			'messages'   => $messages,
			'max_tokens' => CAPSTONE_CHATBOT_MAX_TOKENS,
		) ),
	) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $status ) {
		return new WP_Error( 'bad_status', 'The AI service answered with status ' . $status . '.' );
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	$text = isset( $data['choices'][0]['message']['content'] ) ? $data['choices'][0]['message']['content'] : null;
	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		return new WP_Error( 'empty_reply', 'The AI service sent an empty or unexpected reply.' );
	}
	return trim( $text );
}
