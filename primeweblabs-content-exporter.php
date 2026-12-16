<?php
/**
 * Plugin Name: PrimeWebLabs Content Exporter
 * Description: Adds CSV/JSON Export buttons to all Post Types (Posts, Pages, Custom Post Types), Taxonomies, and Media Library, with a global field inclusion/exclusion settings page under Tools.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Prime Web Labs
 * Author URI: https://primeweblabs.com
 * Text Domain: primeweblabs-content-exporter
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package PrimeWebLabs_Content_Exporter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PWL_EXPORT_DATA_VERSION', '1.0.0' );
define( 'PWL_EXPORT_DATA_FILE', __FILE__ );
define( 'PWL_EXPORT_DATA_DIR', plugin_dir_path( __FILE__ ) );
define( 'PWL_EXPORT_DATA_URL', plugin_dir_url( __FILE__ ) );
define( 'PWL_EXPORT_DATA_OPTION', 'pwl_export_data_settings' );

require_once PWL_EXPORT_DATA_DIR . 'includes/class-pwl-export-settings.php';
require_once PWL_EXPORT_DATA_DIR . 'includes/class-pwl-export-handler.php';
require_once PWL_EXPORT_DATA_DIR . 'includes/class-pwl-export-buttons.php';

/**
 * Initialize plugin components in WordPress admin.
 */
function pwl_export_data_init() {
	PWL_Export_Settings::init();
	PWL_Export_Handler::init();
	PWL_Export_Buttons::init();
}
add_action( 'plugins_loaded', 'pwl_export_data_init' );

/**
 * Add a quick "Settings" link on the Plugins list table.
 *
 * @param array $links Existing plugin action links.
 * @return array
 */
function pwl_export_data_plugin_action_links( $links ) {
	$settings_url  = admin_url( 'tools.php?page=primeweblabs-content-exporter' );
	$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Export Settings', 'primeweblabs-content-exporter' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'pwl_export_data_plugin_action_links' );
