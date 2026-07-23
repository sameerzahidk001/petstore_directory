<?php
/**
 * Admin settings page.
 *
 * @package PetstoreDirectory
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Petstore_Directory_Settings
 */
class Petstore_Directory_Settings {

	/**
	 * Hook admin UI.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Add Settings submenu.
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Petstore Directory', 'petstore-directory' ),
			__( 'Petstore Directory', 'petstore-directory' ),
			'manage_options',
			'petstore-directory',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register setting + fields.
	 */
	public static function register_settings() {
		register_setting(
			'petstore_directory_settings_group',
			Petstore_Directory_Plugin::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => Petstore_Directory_Plugin::default_settings(),
			)
		);

		add_settings_section(
			'petstore_directory_main',
			__( 'API Configuration', 'petstore-directory' ),
			static function () {
				echo '<p>' . esc_html__( 'Configure the Petstore API base URL and the default status filter used by the Elementor widget.', 'petstore-directory' ) . '</p>';
			},
			'petstore-directory'
		);

		add_settings_field(
			'api_base_url',
			__( 'API Base URL', 'petstore-directory' ),
			array( __CLASS__, 'render_api_base_url_field' ),
			'petstore-directory',
			'petstore_directory_main'
		);

		add_settings_field(
			'default_status',
			__( 'Default Status Filter', 'petstore-directory' ),
			array( __CLASS__, 'render_default_status_field' ),
			'petstore-directory',
			'petstore_directory_main'
		);
	}

	/**
	 * Sanitize and persist settings; bust cache when upstream config changes.
	 *
	 * @param array $input Raw form input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$previous = Petstore_Directory_Plugin::get_settings();
		$input    = is_array( $input ) ? $input : array();

		$clean = array(
			'api_base_url'   => Petstore_Directory_API_Client::sanitize_base_url(
				isset( $input['api_base_url'] ) ? $input['api_base_url'] : $previous['api_base_url']
			),
			'default_status' => Petstore_Directory_API_Client::sanitize_status(
				isset( $input['default_status'] ) ? $input['default_status'] : $previous['default_status']
			),
			'cache_ttl'      => Petstore_Directory_Plugin::CACHE_TTL,
		);

		if (
			$clean['api_base_url'] !== $previous['api_base_url']
			|| $clean['default_status'] !== $previous['default_status']
		) {
			Petstore_Directory_Plugin::clear_pet_cache();
		}

		return $clean;
	}

	/**
	 * API base URL field.
	 */
	public static function render_api_base_url_field() {
		$settings = Petstore_Directory_Plugin::get_settings();
		printf(
			'<input type="url" class="regular-text" name="%1$s[api_base_url]" value="%2$s" placeholder="https://petstore.swagger.io/v2" />',
			esc_attr( Petstore_Directory_Plugin::OPTION_KEY ),
			esc_attr( $settings['api_base_url'] )
		);
		echo '<p class="description">' . esc_html__( 'Example: https://petstore.swagger.io/v2 or https://petstore3.swagger.io/api/v3', 'petstore-directory' ) . '</p>';
	}

	/**
	 * Default status select.
	 */
	public static function render_default_status_field() {
		$settings = Petstore_Directory_Plugin::get_settings();
		$name     = Petstore_Directory_Plugin::OPTION_KEY . '[default_status]';

		echo '<select name="' . esc_attr( $name ) . '">';
		foreach ( Petstore_Directory_API_Client::allowed_statuses() as $status ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $status ),
				selected( $settings['default_status'], $status, false ),
				esc_html( ucfirst( $status ) )
			);
		}
		echo '</select>';
	}

	/**
	 * Render settings page markup.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'petstore_directory_settings_group' );
				do_settings_sections( 'petstore-directory' );
				submit_button( __( 'Save Settings', 'petstore-directory' ) );
				?>
			</form>
		</div>
		<?php
	}
}
