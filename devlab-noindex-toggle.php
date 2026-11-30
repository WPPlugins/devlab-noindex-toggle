<?php
/**
 * Plugin Name:       DevLab Noindex Toggle
 * Plugin URI:        https://wordpress.org/plugins/devlab-noindex-toggle/
 * Description:       Hide a post or page from search engines with one checkbox, and get a warning before you hide your front page or a page linked in a menu.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DevLab
 * Author URI:        https://devlab.ia.br
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       devlab-noindex-toggle
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

define( 'DEVLAB_NI_VERSION', '0.1.0' );
define( 'DEVLAB_NI_FILE', __FILE__ );
define( 'DEVLAB_NI_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEVLAB_NI_URL', plugin_dir_url( __FILE__ ) );
define( 'DEVLAB_NI_SLUG', 'devlab-noindex-toggle' );

/**
 * Simple autoloader for the plugin's classes.
 *
 * Maps DevLab_NI_Some_Class to class-devlab-ni-some-class.php, looked up in
 * /includes first and /admin second.
 *
 * @param string $class_name Fully qualified class name being loaded.
 * @return void
 */
function devlab_ni_autoload( $class_name ) {
	if ( 0 !== strpos( $class_name, 'DevLab_NI_' ) ) {
		return;
	}

	$file = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

	foreach ( array( 'includes', 'admin' ) as $folder ) {
		$path = DEVLAB_NI_DIR . $folder . '/' . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
			return;
		}
	}
}
spl_autoload_register( 'devlab_ni_autoload' );

/**
 * Returns the single plugin instance.
 *
 * @return DevLab_NI_Plugin
 */
function devlab_ni() {
	return DevLab_NI_Plugin::instance();
}

/**
 * Creates the settings option with its defaults on activation, so the dashboard
 * never needs an extra query to find out that the option does not exist.
 *
 * @return void
 */
function devlab_ni_activate() {
	add_option( DevLab_NI_Settings::OPTION, DevLab_NI_Settings::defaults() );
}
register_activation_hook( __FILE__, 'devlab_ni_activate' );

devlab_ni();
