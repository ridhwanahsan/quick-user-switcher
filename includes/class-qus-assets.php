<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Assets Management Class.
 */
class QUS_Assets {

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function enqueue_assets() {
		if ( ! QUS_Core::is_admin_or_switched() ) {
			return;
		}

		// Main Switcher Assets.
		$enable_frontend = get_option( 'qus_enable_frontend', 0 );
		if ( is_admin() || $enable_frontend ) {
			if ( ! is_admin() ) {
				wp_enqueue_style( 'dashicons' );
			}
			wp_enqueue_style( 'qus-switcher', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/switcher.css', array(), '1.0.0' );
			wp_enqueue_script( 'qus-switcher', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/switcher.js', array( 'jquery' ), '1.0.0', true );
		}

		// Switch Back Assets (Always load if switched).
		$original_user_id = QUS_Core::get_original_user_id();
		if ( $original_user_id && get_current_user_id() !== $original_user_id ) {
			wp_enqueue_style( 'qus-switch-back', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/switch-back.css', array(), '1.0.0' );
		}

		$handle = ( is_admin() || $enable_frontend ) ? 'qus-switcher' : 'jquery';
		
		wp_localize_script( $handle, 'qusData', array(
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'qus_nonce' ),
			'enableShortcut' => get_option( 'qus_enable_shortcut', 1 ),
		) );
	}
}
