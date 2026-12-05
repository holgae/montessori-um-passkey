<?php
/**
 * Plugin Name: Montessori Wiki – Passkey-Anmeldung
 * Description: Ergänzt Ultimate-Member-Formular 6 um die Passkey-Anmeldung von WP 2FA.
 * Version: 0.1.0
 * Requires PHP: 7.4
 */

namespace MontessoriWiki\Passkey;

defined( 'ABSPATH' ) || exit;

const REQUEST_ROUTE = '/wp-2fa-passkeys/v1/singin/request';
const RESPONSE_ROUTE = '/wp-2fa-passkeys/v1/singin/response';

add_filter( 'do_shortcode_tag', __NAMESPACE__ . '\\add_button', 10, 3 );
add_filter( 'rest_request_before_callbacks', __NAMESPACE__ . '\\require_approved_account', 10, 3 );

function add_button( $output, $tag, $attributes ) {
	if ( 'ultimatemember' !== $tag || '6' !== (string) ( $attributes['form_id'] ?? '' )
		|| is_user_logged_in() || ! is_ssl() || ! function_exists( 'UM' ) ) {
		return $output;
	}

	$routes = rest_get_server()->get_routes();
	if ( ! isset( $routes[ REQUEST_ROUTE ], $routes[ RESPONSE_ROUTE ] ) ) {
		return $output;
	}

	wp_enqueue_script( 'montessori-um-passkey', plugins_url( 'passkey.js', __FILE__ ), array(), '0.1.0', true );

	return '<div class="montessori-passkey" data-request="' . esc_url( rest_url( REQUEST_ROUTE ) )
		. '" data-response="' . esc_url( rest_url( RESPONSE_ROUTE ) ) . '" data-home="'
		. esc_url( home_url( '/' ) ) . '"><div data-um-login>' . $output
		. '</div><button type="button" class="wp-element-button" data-passkey-button hidden>'
		. 'Mit Passkey anmelden</button><p role="status" aria-live="polite" data-passkey-status hidden></p></div>';
}

function require_approved_account( $result, $handler, $request ) {
	$route = rtrim( $request->get_route(), '/' );
	if ( ! in_array( $route, array( REQUEST_ROUTE, RESPONSE_ROUTE ), true ) || is_wp_error( $result ) ) {
		return $result;
	}

	$params = $request->get_json_params();
	$identifier = $params['user'] ?? null;
	if ( ! function_exists( 'UM' ) || ! is_string( $identifier )
		|| $identifier !== $request->get_param( 'user' ) || '' === trim( $identifier )
		|| $identifier !== trim( $identifier ) ) {
		return denied();
	}

	$login = get_user_by( 'login', $identifier );
	$email = is_email( $identifier ) ? get_user_by( 'email', $identifier ) : false;
	if ( $login && $email && $login->ID !== $email->ID ) {
		return denied();
	}

	$user = $login ?: $email;
	if ( ! $user || 'approved' !== get_user_meta( $user->ID, 'account_status', true ) ) {
		return denied();
	}

	return $result;
}

function denied() {
	return new \WP_Error( 'invalid_credentials', 'Invalid credentials.', array( 'status' => 400 ) );
}
