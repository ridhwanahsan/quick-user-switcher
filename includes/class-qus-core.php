<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core Helper Class for Quick User Switcher.
 */
class QUS_Core {

	/**
	 * Check if the current user is an administrator or was originally an administrator.
	 */
	public static function is_admin_or_switched() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$original_user_id = self::get_original_user_id();
		if ( $original_user_id ) {
			$user = get_userdata( $original_user_id );
			return $user && in_array( 'administrator', $user->roles, true );
		}

		return false;
	}

	/**
	 * Set a secure cookie for the original user ID.
	 */
	public static function set_original_user_cookie( $user_id ) {
		$hash = wp_hash( $user_id . '|' . AUTH_SALT );
		$value = $user_id . '|' . $hash;
		setcookie( 'qus_original_user', $value, 0, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	}

	/**
	 * Get the original user ID from the cookie.
	 */
	public static function get_original_user_id() {
		if ( ! isset( $_COOKIE['qus_original_user'] ) ) {
			return false;
		}

		$cookie_value = sanitize_text_field( wp_unslash( $_COOKIE['qus_original_user'] ) );
		$parts        = explode( '|', $cookie_value );
		if ( count( $parts ) !== 2 ) {
			return false;
		}

		$user_id = absint( $parts[0] );
		$hash    = $parts[1];

		if ( wp_hash( $user_id . '|' . AUTH_SALT ) === $hash ) {
			return $user_id;
		}

		return false;
	}

	/**
	 * Clear the original user cookie.
	 */
	public static function clear_original_user_cookie() {
		setcookie( 'qus_original_user', '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN );
	}

	/**
	 * Perform the actual user switch.
	 */
	public static function perform_switch( $user_id ) {
		wp_clear_auth_cookie();
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id );
	}
}
