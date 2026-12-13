<?php
/**
 * Uninstall handler for PWL Export Data.
 *
 * Removes plugin settings from wp_options when deleted via WordPress Admin.
 *
 * @package PWL_Export_Data
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pwl_export_data_settings' );
