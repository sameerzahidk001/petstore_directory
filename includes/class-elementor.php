<?php
/**
 * Elementor integration bootstrap.
 *
 * @package PetstoreDirectory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Petstore_Directory_Elementor
 */
class Petstore_Directory_Elementor {

	/**
	 * Wire Elementor hooks once Elementor is available.
	 */
	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register frontend stylesheet (enqueued by the widget when rendered).
	 */
	public static function register_assets() {
		wp_register_style(
			'petstore-directory-frontend',
			PETSTORE_DIRECTORY_URL . 'assets/css/frontend.css',
			array(),
			PETSTORE_DIRECTORY_VERSION
		);
	}

	/**
	 * Add a custom Elementor panel category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public static function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'petstore-directory',
			array(
				'title' => __( 'Petstore Directory', 'petstore-directory' ),
				'icon'  => 'fa fa-paw',
			)
		);
	}

	/**
	 * Register custom widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public static function register_widgets( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once PETSTORE_DIRECTORY_PATH . 'includes/widgets/class-pet-list-widget.php';
		$widgets_manager->register( new Petstore_Directory_Pet_List_Widget() );
	}
}
