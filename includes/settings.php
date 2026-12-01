<?php
/**
 * Settings page: WooCommerce → Login & Welcome Email.
 *
 * @package LoginRedirectWelcomeEmail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'woocommerce',
			__( 'Login & Welcome Email', 'login-redirect-welcome-email-for-woocommerce' ),
			__( 'Login & Welcome Email', 'login-redirect-welcome-email-for-woocommerce' ),
			'manage_woocommerce',
			'lrwe',
			'lrwe_render_settings'
		);
	},
	60
);

add_filter(
	'plugin_action_links_' . plugin_basename( LRWE_DIR . 'login-redirect-welcome-email-for-woocommerce.php' ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=lrwe' ) ) . '">' . esc_html__( 'Settings', 'login-redirect-welcome-email-for-woocommerce' ) . '</a>' );
		return $links;
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'lrwe',
			LRWE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'lrwe_sanitize',
			)
		);
	}
);

/** Clean every field before it is saved. */
function lrwe_sanitize( $in ) {
	$d   = lrwe_defaults();
	$in  = is_array( $in ) ? $in : array();
	$out = array();
	foreach ( array( 'redirect_login', 'rewrite_reset', 'welcome_email' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}
	$accent            = isset( $in['accent'] ) ? sanitize_hex_color( $in['accent'] ) : '';
	$out['accent']     = $accent ? $accent : $d['accent'];
	$out['banner_url'] = isset( $in['banner_url'] ) ? esc_url_raw( trim( $in['banner_url'] ) ) : '';
	foreach ( array( 'subject', 'heading', 'intro', 'button' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) && '' !== trim( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
	}
	return $out;
}

function lrwe_check( $key, $label ) {
	printf(
		'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>',
		esc_attr( LRWE_OPTION ),
		esc_attr( $key ),
		checked( 1, (int) lrwe_opt( $key ), false ),
		esc_html( $label )
	);
}

function lrwe_input( $key, $type = 'text', $class = 'regular-text' ) {
	printf(
		'<input type="%1$s" name="%2$s[%3$s]" id="lrwe-%3$s" value="%4$s" class="%5$s">',
		esc_attr( $type ),
		esc_attr( LRWE_OPTION ),
		esc_attr( $key ),
		esc_attr( lrwe_opt( $key ) ),
		esc_attr( $class )
	);
}

function lrwe_render_settings() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Login & Welcome Email', 'login-redirect-welcome-email-for-woocommerce' ); ?> <small style="font-size:13px;color:#646970">v<?php echo esc_html( LRWE_VERSION ); ?></small></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'lrwe' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Features', 'login-redirect-welcome-email-for-woocommerce' ); ?></th>
					<td>
						<?php lrwe_check( 'redirect_login', __( 'Send visitors from wp-login.php to My Account', 'login-redirect-welcome-email-for-woocommerce' ) ); ?><br>
						<?php lrwe_check( 'rewrite_reset', __( 'Open old wp-login.php reset links in the WooCommerce reset form', 'login-redirect-welcome-email-for-woocommerce' ) ); ?><br>
						<?php lrwe_check( 'welcome_email', __( 'Replace the WordPress new-user email with the branded welcome email', 'login-redirect-welcome-email-for-woocommerce' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lrwe-accent"><?php esc_html_e( 'Button colour', 'login-redirect-welcome-email-for-woocommerce' ); ?></label></th>
					<td><?php lrwe_input( 'accent', 'color', '' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="lrwe-banner_url"><?php esc_html_e( 'Banner image URL', 'login-redirect-welcome-email-for-woocommerce' ); ?></label></th>
					<td><?php lrwe_input( 'banner_url', 'url', 'large-text' ); ?><p class="description"><?php esc_html_e( 'Optional, 600 px wide. Copy the URL from the Media Library.', 'login-redirect-welcome-email-for-woocommerce' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="lrwe-subject"><?php esc_html_e( 'Subject', 'login-redirect-welcome-email-for-woocommerce' ); ?></label></th>
					<td><?php lrwe_input( 'subject', 'text', 'large-text' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="lrwe-heading"><?php esc_html_e( 'Heading', 'login-redirect-welcome-email-for-woocommerce' ); ?></label></th>
					<td><?php lrwe_input( 'heading', 'text', 'large-text' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="lrwe-intro"><?php esc_html_e( 'Introduction', 'login-redirect-welcome-email-for-woocommerce' ); ?></label></th>
					<td><?php lrwe_input( 'intro', 'text', 'large-text' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="lrwe-button"><?php esc_html_e( 'Button text', 'login-redirect-welcome-email-for-woocommerce' ); ?></label></th>
					<td><?php lrwe_input( 'button' ); ?><p class="description"><?php esc_html_e( 'Text fields accept {site} and {username}.', 'login-redirect-welcome-email-for-woocommerce' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
