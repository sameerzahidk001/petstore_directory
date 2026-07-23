<?php
/**
 * Plugin Name:       Petstore Directory
 * Plugin URI:        https://github.com/dbsync-assessment/wp-petstore-directory
 * Description:       Fetches pet listings from the Swagger Petstore API and displays them via a custom Elementor widget.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DBSync Assessment Candidate
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       petstore-directory
 *
 * @package PetstoreDirectory
 */

defined( 'ABSPATH' ) || exit;

define( 'PETSTORE_DIRECTORY_VERSION', '1.0.0' );
define( 'PETSTORE_DIRECTORY_FILE', __FILE__ );
define( 'PETSTORE_DIRECTORY_PATH', plugin_dir_path( __FILE__ ) );
define( 'PETSTORE_DIRECTORY_URL', plugin_dir_url( __FILE__ ) );

require_once PETSTORE_DIRECTORY_PATH . 'includes/class-plugin.php';

/**
 * Bootstrap the plugin.
 *
 * @return Petstore_Directory_Plugin
 */
function petstore_directory() {
	return Petstore_Directory_Plugin::instance();
}

register_activation_hook( __FILE__, array( 'Petstore_Directory_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Petstore_Directory_Plugin', 'deactivate' ) );

petstore_directory();
