<?php
/**
 * Plugin Name: Quick User Switcher
 * Description: Allow administrators to quickly switch between users from the WordPress admin dashboard using a modular popup UI.
 * Version: 1.1.0
 * Author: ridhwanahsann
 * License: GPL2
 * Text Domain: quick-user-switcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Plugin Constants.
define( 'QUS_PATH', plugin_dir_path( __FILE__ ) );
define( 'QUS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Bootstrap the Plugin.
 */
class Quick_User_Switcher_Plugin {

	/**
	 * Instance of this class.
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_modules();
	}

	/**
	 * Load necessary files.
	 */
	private function load_dependencies() {
		require_once QUS_PATH . 'includes/class-qus-core.php';
		require_once QUS_PATH . 'includes/class-qus-settings.php';
		require_once QUS_PATH . 'includes/class-qus-assets.php';
		require_once QUS_PATH . 'includes/class-qus-switcher.php';
		require_once QUS_PATH . 'includes/class-qus-switch-back.php';
	}

	/**
	 * Initialize feature modules.
	 */
	private function init_modules() {
		new QUS_Settings();
		new QUS_Assets();
		new QUS_Switcher();
		new QUS_Switch_Back();
	}
}

// Start the plugin.
Quick_User_Switcher_Plugin::get_instance();
