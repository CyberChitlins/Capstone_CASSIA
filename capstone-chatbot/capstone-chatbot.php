<?php
/**
 * Plugin Name: Capstone Chatbot
 * Description: A chatbot page for logged-in users, connected to a hosted Llama model. Use the shortcode [capstone_chatbot].
 * Version: 0.1.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // This file must be loaded by WordPress.
}

const CAPSTONE_CHATBOT_VERSION      = '0.1.1';
const CAPSTONE_CHATBOT_OPTION       = 'capstone_chatbot_settings';
const CAPSTONE_CHATBOT_IDLE_MINUTES = 30;   // Log users out after this long without activity.
const CAPSTONE_CHATBOT_MAX_MESSAGE  = 2000; // Characters in one message.
const CAPSTONE_CHATBOT_MAX_HISTORY  = 10;   // Earlier messages sent to the model for context.
const CAPSTONE_CHATBOT_MAX_TOKENS   = 500;  // Longest reply, to control cost.

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/sessions.php';
require_once __DIR__ . '/includes/chat.php';
