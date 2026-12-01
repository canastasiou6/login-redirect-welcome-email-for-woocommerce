<?php
/**
 * Plugin Name:       Login Redirect & Welcome Email for WooCommerce
 * Plugin URI:        https://github.com/canastasiou6/login-redirect-welcome-email-for-woocommerce
 * Description:       Sends customers from wp-login.php to the WooCommerce My Account page, rewrites old password-reset links to the WooCommerce reset form, and replaces the plain WordPress new-user email with a branded HTML welcome email. Built for stores that use Google Sign-In or other social login plugins, whose new accounts skip WooCommerce's own welcome email.
 * Version:           0.1.0-beta
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Christodoulos Anastasiou
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       login-redirect-welcome-email-for-woocommerce
 *
 * @package LoginRedirectWelcomeEmail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LRWE_VERSION', '0.1.0-beta' );
define( 'LRWE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LRWE_OPTION', 'lrwe_settings' );

/* ------------------------------------------------------------------------
 * Settings
 * --------------------------------------------------------------------- */

/** Default settings. Filterable with `lrwe_default_settings`. */
function lrwe_defaults() {
	return apply_filters(
		'lrwe_default_settings',
		array(
			'redirect_login' => 1,
			'rewrite_reset'  => 1,
			'welcome_email'  => 1,
			'accent'         => '#2271B1',
			'banner_url'     => '',
			'subject'        => __( 'Welcome to {site}: set your password', 'login-redirect-welcome-email-for-woocommerce' ),
			'heading'        => __( 'Welcome to {site}', 'login-redirect-welcome-email-for-woocommerce' ),
			'intro'          => __( 'Thank you for registering on {site}. Your account has been created successfully.', 'login-redirect-welcome-email-for-woocommerce' ),
			'button'         => __( 'Set your password', 'login-redirect-welcome-email-for-woocommerce' ),
		)
	);
}

/** Saved settings merged over the defaults. */
function lrwe_opt( $key ) {
	static $opts = null;
	if ( null === $opts ) {
		$saved = get_option( LRWE_OPTION, array() );
		$opts  = wp_parse_args( is_array( $saved ) ? $saved : array(), lrwe_defaults() );
	}
	return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
}

/** Replace {site} and {username} in a setting. */
function lrwe_text( $key, $blogname, $username = '' ) {
	return strtr(
		(string) lrwe_opt( $key ),
		array(
			'{site}'     => $blogname,
			'{username}' => $username,
		)
	);
}

/* ------------------------------------------------------------------------
 * 1. wp-login.php → My Account
 * --------------------------------------------------------------------- */

/** wp-login.php actions that must keep working (logout, password reset, etc.). */
function lrwe_allowed_actions() {
	return apply_filters(
		'lrwe_allowed_login_actions',
		array( 'logout', 'rp', 'resetpass', 'lostpassword', 'retrievepassword', 'register', 'confirm_admin_email', 'postpass' )
	);
}

add_action(
	'init',
	function () {
		global $pagenow;
		if ( ! lrwe_opt( 'redirect_login' ) || ! function_exists( 'wc_get_page_permalink' ) || 'wp-login.php' !== $pagenow || is_user_logged_in() ) {
			return;
		}
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $action, lrwe_allowed_actions(), true ) ) {
			return;
		}
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}
);

/* ------------------------------------------------------------------------
 * 2. Old wp-login.php reset links → WooCommerce reset form
 * --------------------------------------------------------------------- */

/** The WooCommerce password-reset URL for a key and login. */
function lrwe_reset_url( $key, $login ) {
	return add_query_arg(
		array(
			'key'   => $key,
			'login' => rawurlencode( $login ),
		),
		wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) )
	);
}

add_action(
	'login_init',
	function () {
		if ( ! lrwe_opt( 'rewrite_reset' ) || ! function_exists( 'wc_get_page_permalink' ) ) {
			return;
		}
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reset links carry their own key.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( ! in_array( $action, array( 'rp', 'resetpass' ), true ) ) {
			return;
		}
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		$login = isset( $_GET['login'] ) ? sanitize_user( wp_unslash( $_GET['login'] ) ) : '';
		// phpcs:enable
		if ( '' === $key || '' === $login ) {
			return;
		}
		wp_safe_redirect( lrwe_reset_url( $key, $login ) );
		exit;
	}
);

/* ------------------------------------------------------------------------
 * 3. Branded welcome email for accounts created outside WooCommerce
 * --------------------------------------------------------------------- */

/** The welcome email body for a user. Filterable with `lrwe_email_html`. */
function lrwe_email_html( $user, $blogname, $reset_url ) {
	$accent  = sanitize_hex_color( lrwe_opt( 'accent' ) );
	$accent  = $accent ? $accent : '#2271B1';
	$login   = $user->user_login;
	$heading = lrwe_text( 'heading', $blogname, $login );
	$account = wc_get_page_permalink( 'myaccount' );
	$p       = 'margin:0 0 20px 0;color:#4A544F;font-size:16px;line-height:1.5;';
	$banner  = (string) lrwe_opt( 'banner_url' );

	$html  = '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . esc_html( $heading ) . '</title></head>';
	$html .= '<body style="font-family:Helvetica,Arial,sans-serif;background-color:#f4f4f4;margin:0;padding:40px 20px;">';
	if ( '' !== $banner ) {
		$html .= '<table width="100%" border="0" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;"><tr><td style="line-height:0;font-size:0;">'
			. '<img src="' . esc_url( $banner ) . '" alt="' . esc_attr( $blogname ) . '" width="600" style="width:100%;height:auto;display:block;border:0;"></td></tr></table>';
	}
	$html .= '<table width="100%" border="0" cellspacing="0" cellpadding="0" style="max-width:600px;margin:20px auto 0 auto;background-color:#ffffff;border-radius:16px;overflow:hidden;">';
	$html .= '<tr><td style="padding:40px 40px 30px 40px;">';
	$html .= '<h1 style="margin:0 0 20px 0;color:#121815;font-size:24px;font-weight:bold;line-height:1.3;">' . esc_html( $heading ) . '</h1>';
	/* translators: %s: username */
	$html .= '<p style="' . $p . '">' . esc_html( sprintf( __( 'Hi %s,', 'login-redirect-welcome-email-for-woocommerce' ), $login ) ) . '</p>';
	$html .= '<p style="' . $p . '">' . esc_html( lrwe_text( 'intro', $blogname, $login ) ) . '</p>';
	/* translators: %s: username */
	$html .= '<p style="' . $p . '">' . sprintf( esc_html__( 'Username: %s', 'login-redirect-welcome-email-for-woocommerce' ), '<b>' . esc_html( $login ) . '</b>' ) . '</p>';
	$html .= '<p style="' . $p . '">' . esc_html__( 'To finish setting up your account and choose your password, click the button below:', 'login-redirect-welcome-email-for-woocommerce' ) . '</p>';
	$html .= '<table width="100%" border="0" cellspacing="0" cellpadding="0"><tr><td align="center"><a href="' . esc_url( $reset_url ) . '" style="background-color:' . esc_attr( $accent ) . ';color:#ffffff;padding:14px 28px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block;font-size:16px;">' . esc_html( lrwe_text( 'button', $blogname, $login ) ) . '</a></td></tr></table>';
	$html .= '<p style="margin:25px 0 0 0;color:#999999;font-size:14px;text-align:center;">' . esc_html__( 'If the button does not work, copy and paste this address into your browser:', 'login-redirect-welcome-email-for-woocommerce' ) . '</p>';
	$html .= '<p style="margin:10px 0 25px 0;font-size:12px;text-align:center;word-break:break-all;"><a href="' . esc_url( $reset_url ) . '" style="color:' . esc_attr( $accent ) . ';">' . esc_html( $reset_url ) . '</a></p>';
	$html .= '<p style="margin:0 0 10px 0;color:#4A544F;font-size:14px;line-height:1.5;">' . esc_html__( 'You can view your orders, change your password and more from your account:', 'login-redirect-welcome-email-for-woocommerce' ) . '</p>';
	$html .= '<p style="margin:0;font-size:14px;"><a href="' . esc_url( $account ) . '" style="color:' . esc_attr( $accent ) . ';font-weight:bold;">' . esc_html__( 'My account', 'login-redirect-welcome-email-for-woocommerce' ) . '</a></p>';
	$html .= '</td></tr>';
	/* translators: 1: year, 2: site name */
	$html .= '<tr><td style="padding:20px 30px;background-color:#f8f9fa;border-top:1px solid #eeeeee;text-align:center;"><p style="margin:0;color:#999999;font-size:12px;">' . esc_html( sprintf( __( '© %1$s %2$s. All rights reserved.', 'login-redirect-welcome-email-for-woocommerce' ), wp_date( 'Y' ), $blogname ) ) . '</p></td></tr>';
	$html .= '</table></body></html>';

	return apply_filters( 'lrwe_email_html', $html, $user, $reset_url );
}

add_filter(
	'wp_new_user_notification_email',
	function ( $email, $user, $blogname ) {
		if ( ! lrwe_opt( 'welcome_email' ) || ! function_exists( 'wc_get_page_permalink' ) || ! ( $user instanceof WP_User ) ) {
			return $email;
		}
		$key = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return $email;
		}
		$email['headers'] = array( 'Content-Type: text/html; charset=UTF-8' );
		$email['subject'] = lrwe_text( 'subject', $blogname, $user->user_login );
		$email['message'] = lrwe_email_html( $user, $blogname, lrwe_reset_url( $key, $user->user_login ) );
		return $email;
	},
	10,
	3
);

if ( is_admin() ) {
	require_once LRWE_DIR . 'includes/settings.php';
}
