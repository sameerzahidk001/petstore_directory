<?php
/**
 * Main plugin bootstrap.
 *
 * @package PetstoreDirectory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Petstore_Directory_Plugin
 */
final class Petstore_Directory_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Petstore_Directory_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Option key for plugin settings.
	 */
	const OPTION_KEY = 'petstore_directory_settings';

	/**
	 * Transient key prefix for cached API responses.
	 */
	const CACHE_PREFIX = 'petstore_directory_pets_';

	/**
	 * Cache TTL in seconds (15 minutes).
	 */
	const CACHE_TTL = 15 * MINUTE_IN_SECONDS;

	/**
	 * Get singleton instance.
	 *
	 * @return Petstore_Directory_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();
		$this->hooks();
	}

	/**
	 * Load dependent classes.
	 */
	private function includes() {
		require_once PETSTORE_DIRECTORY_PATH . 'includes/class-api-client.php';
		require_once PETSTORE_DIRECTORY_PATH . 'includes/class-settings.php';
		require_once PETSTORE_DIRECTORY_PATH . 'includes/class-elementor.php';
	}

	/**
	 * Register WordPress hooks.
	 */
	private function hooks() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( 'Petstore_Directory_Settings', 'init' ) );
		add_action( 'plugins_loaded', array( 'Petstore_Directory_Elementor', 'init' ) );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'petstore-directory',
			false,
			dirname( plugin_basename( PETSTORE_DIRECTORY_FILE ) ) . '/languages'
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'api_base_url'    => 'https://petstore.swagger.io/v2',
			'default_status'  => 'available',
			'cache_ttl'       => self::CACHE_TTL,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::default_settings() );
	}

	/**
	 * Activation callback — seed defaults.
	 */
	public static function activate() {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::default_settings() );
		}
	}

	/**
	 * Deactivation callback — clear cached pet responses.
	 */
	public static function deactivate() {
		self::clear_pet_cache();
	}

	/**
	 * Delete all petstore transients we own.
	 */
	public static function clear_pet_cache() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . self::CACHE_PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::CACHE_PREFIX ) . '%'
			)
		);
	}
}
