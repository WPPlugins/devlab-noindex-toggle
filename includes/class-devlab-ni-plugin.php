<?php
/**
 * Plugin bootstrap.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin's components together.
 */
class DevLab_NI_Plugin {

	/**
	 * Single instance.
	 *
	 * @var DevLab_NI_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance, creating it on first use.
	 *
	 * @return DevLab_NI_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers the components. Private: use DevLab_NI_Plugin::instance().
	 */
	private function __construct() {
		// Saving rules (sanitising, defaults) live in the settings class.
		new DevLab_NI_Settings();

		// Prints the robots directive on the public site. On a dashboard
		// request it is not needed, so it is not loaded.
		if ( ! is_admin() ) {
			new DevLab_NI_Robots();
		}

		// The checkbox, the list column and the settings screen only exist in
		// the dashboard.
		if ( is_admin() ) {
			new DevLab_NI_Meta_Box();
			new DevLab_NI_Columns();
			new DevLab_NI_Admin();
		}
	}
}
