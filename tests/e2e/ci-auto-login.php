<?php
/**
 * Plugin Name: WC Plugin Boilerplate E2E Auto Login
 * Description: Test-only mu-plugin emulating Studio's /studio-auto-login endpoint for CI.
 *
 * @package ThothProcess
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_prevent_automatic_wizard_redirect', '__return_true' );

add_action(
	'init',
	static function (): void {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$path = wp_parse_url( wp_unslash( (string) $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );

		if ( '/studio-auto-login' !== $path ) {
			return;
		}

		$user_id = 1;
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id );

		$redirect = isset( $_GET['redirect_to'] ) ? wp_unslash( (string) $_GET['redirect_to'] ) : '/wp-admin/'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! is_string( $redirect ) || ! str_starts_with( $redirect, '/' ) ) {
			$redirect = '/wp-admin/';
		}

		wp_safe_redirect( home_url( $redirect ) );
		exit;
	}
);
