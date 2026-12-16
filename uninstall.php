<?php
/**
 * Uninstall handler for PrimeWebLabs Content Exporter.
 *
 * Removes plugin settings from wp_options when deleted via WordPress Admin.
 *
 * @package PrimeWebLabs_Content_Exporter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pwl_export_data_settings' );
