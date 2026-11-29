<?php
// Deleting the plugin also deletes its settings, including the saved API key.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'capstone_chatbot_settings' );
