<?php
/**
 * Settings storage, defaults and saving rules.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin option.
 *
 * Everything lives in ONE option (devlab_ni_settings), loaded with the other
 * autoloaded options, so reading it needs no extra database query.
 */
class DevLab_NI_Settings {

	/**
	 * Name of the option that stores everything.
	 */
	const OPTION = 'devlab_ni_settings';

	/**
	 * Settings API option group.
	 */
	const GROUP = 'devlab_ni_group';

	/**
	 * Per-request cache of the normalised settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Notice codes already queued in this request (the sanitize callback can
	 * run twice when the option is created for the first time).
	 *
	 * @var array
	 */
	private static $notices_added = array();

	/**
	 * Hooks the settings into WordPress.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );

		// Keep the in-memory copy fresh if the option changes during a request.
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'delete_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Default values: show the list column.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'show_column' => 1,
		);
	}

	/**
	 * Returns the current settings (cached for the request).
	 *
	 * @return array {
	 *     @type int $show_column 1 to show the "Noindex" column in the lists.
	 * }
	 */
	public static function get() {
		if ( null === self::$cache ) {
			self::$cache = self::normalise( get_option( self::OPTION, array() ) );
		}

		return self::$cache;
	}

	/**
	 * Clears the in-memory copy.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Fills in defaults and forces the right type on every key.
	 *
	 * The database value is re-validated on every read, because it may have
	 * been written by WP-CLI, another plugin or a restore.
	 *
	 * @param mixed $stored Value read from the database.
	 * @return array Normalised settings.
	 */
	public static function normalise( $stored ) {
		$stored = is_array( $stored ) ? $stored : array();
		$out    = self::defaults();

		if ( array_key_exists( 'show_column', $stored ) ) {
			$out['show_column'] = self::to_flag( $stored['show_column'] );
		}

		return $out;
	}

	/**
	 * Turns a stored or submitted value into 1 or 0.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	private static function to_flag( $value ) {
		if ( is_string( $value ) ) {
			$value = strtolower( trim( $value ) );

			return in_array( $value, array( '1', 'true', 'on', 'yes' ), true ) ? 1 : 0;
		}

		return empty( $value ) ? 0 : 1;
	}

	/**
	 * Registers the option with the Settings API.
	 *
	 * The Settings API form posts to options.php, which checks the nonce and
	 * the manage_options capability before this option is touched.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize callback for the option.
	 *
	 * The Settings API has already run wp_unslash() on the submitted data. A key
	 * that is missing from the submission keeps its current value. Running
	 * this twice on the same data gives the same result (the Settings API can
	 * call it twice when the option is saved for the first time).
	 *
	 * @param mixed $input Submitted value.
	 * @return array Value to store.
	 */
	public function sanitize( $input ) {
		$new   = self::normalise( get_option( self::OPTION, array() ) );
		$input = is_array( $input ) ? $input : array();

		if ( array_key_exists( 'show_column', $input ) ) {
			$new['show_column'] = self::to_flag( $input['show_column'] );
		}

		$this->add_notice_once(
			'devlab_ni_saved',
			__( 'Settings saved.', 'devlab-noindex-toggle' ),
			'success'
		);

		return $new;
	}

	/**
	 * Queues a Settings API notice only once per request.
	 *
	 * @param string $code    Unique notice code.
	 * @param string $message Already translated, plain-text message.
	 * @param string $type    error|warning|success|info.
	 * @return void
	 */
	private function add_notice_once( $code, $message, $type ) {
		// add_settings_error() is an admin-only function; skip the notice if the
		// callback is ever reached from a context where it is not loaded.
		if ( isset( self::$notices_added[ $code ] ) || ! function_exists( 'add_settings_error' ) ) {
			return;
		}

		self::$notices_added[ $code ] = true;
		add_settings_error( 'devlab_ni_messages', $code, $message, $type );
	}
}
