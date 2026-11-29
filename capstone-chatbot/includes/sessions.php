<?php
/**
 * Logs users out after CAPSTONE_CHATBOT_IDLE_MINUTES without activity.
 *
 * WordPress keeps each login as a session. We store the time of the last
 * request inside that session and destroy it once it has been idle too long.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Start the clock when the user logs in.
add_filter( 'attach_session_information', function ( $info ) {
	$info['capstone_last_activity'] = time();
	return $info;
} );

add_action( 'init', 'capstone_chatbot_check_idle', 1 );

function capstone_chatbot_check_idle() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$token = wp_get_session_token();
	if ( '' === $token ) {
		return; // Not a browser login (for example, an application password).
	}
	$manager = WP_Session_Tokens::get_instance( get_current_user_id() );
	$session = $manager->get( $token );
	if ( ! $session ) {
		return;
	}

	$now  = time();
	// Logins from before the plugin was turned on have no time yet; start now.
	$last = isset( $session['capstone_last_activity'] ) ? (int) $session['capstone_last_activity'] : $now;

	if ( $now - $last > CAPSTONE_CHATBOT_IDLE_MINUTES * MINUTE_IN_SECONDS ) {
		$manager->destroy( $token );
		wp_clear_auth_cookie();
		wp_set_current_user( 0 );
		return;
	}

	// An open admin tab sends "heartbeat" requests by itself. That isn't activity.
	$is_heartbeat = wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'heartbeat' === $_REQUEST['action']; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $is_heartbeat && isset( $session['capstone_last_activity'] ) ) {
		return;
	}

	// Write at most once a minute to keep database load low.
	if ( ! isset( $session['capstone_last_activity'] ) || $now - $last >= MINUTE_IN_SECONDS ) {
		$session['capstone_last_activity'] = $now;
		$manager->update( $token, $session );
	}
}
