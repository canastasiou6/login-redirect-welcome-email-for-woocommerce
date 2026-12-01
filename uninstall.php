<?php
/**
 * Removes the plugin's settings when it is deleted.
 *
 * @package LoginRedirectWelcomeEmail
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'lrwe_settings' );
