<?php
/**
 * Admin Export Buttons Injector
 *
 * Adds Export buttons to all Post Types (edit.php), Taxonomies (edit-tags.php),
 * and Media Library (upload.php), and loads assets for Tools -> PrimeWebLabs Content Exporter.
 *
 * @package PrimeWebLabs_Content_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PWL_Export_Buttons {

	/**
	 * Register admin asset hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Build a nonce-protected export URL for a given entity.
	 *
	 * @param string $entity_group 'post_type', 'media', or 'taxonomy'.
	 * @param string $entity_slug  Post type slug, 'attachment', or taxonomy slug.
	 * @param array  $extra_args   Optional active filter query parameters.
	 * @return string
	 */
	public static function get_export_url( $entity_group, $entity_slug, $extra_args = array() ) {
		$args = array_merge(
			array(
				'action'       => 'pwl_export_data',
				'entity_group' => $entity_group,
				'entity_slug'  => $entity_slug,
			),
			$extra_args
		);

		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'pwl_export_data' );
	}

	/**
	 * Enqueue admin CSS/JS on list tables and the Tools settings page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public static function enqueue_admin_assets( $hook_suffix ) {
		$is_settings_page = ( 'tools_page_primeweblabs-content-exporter' === $hook_suffix );
		$is_list_screen   = in_array( $hook_suffix, array( 'edit.php', 'upload.php', 'edit-tags.php' ), true );

		if ( ! $is_settings_page && ! $is_list_screen ) {
			return;
		}

		wp_enqueue_style(
			'primeweblabs-content-exporter-admin',
			PWL_EXPORT_DATA_URL . 'assets/css/admin-export.css',
			array(),
			PWL_EXPORT_DATA_VERSION
		);

		wp_enqueue_script(
			'primeweblabs-content-exporter-admin',
			PWL_EXPORT_DATA_URL . 'assets/js/admin-export.js',
			array(),
			PWL_EXPORT_DATA_VERSION,
			true
		);

		if ( $is_list_screen ) {
			$export_config = self::resolve_current_screen_export( $hook_suffix );
			if ( $export_config ) {
				wp_localize_script( 'primeweblabs-content-exporter-admin', 'pwlExportData', $export_config );
			}
		}
	}

	/**
	 * Resolve export button URL and label for the current admin list screen.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return array<string, string>|null
	 */
	private static function resolve_current_screen_export( $hook_suffix ) {
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$settings = PWL_Export_Settings::get_settings();
		$format   = strtoupper( $settings['format'] ?? 'csv' );

		if ( 'edit.php' === $hook_suffix && $screen && ! empty( $screen->post_type ) ) {
			$post_type = $screen->post_type;
			$pt_obj    = get_post_type_object( $post_type );

			if ( ! $pt_obj || ! $pt_obj->show_ui || 'attachment' === $post_type ) {
				return null;
			}
			if ( in_array( $post_type, $settings['disabled_post_types'], true ) ) {
				return null;
			}

			$cap = ! empty( $pt_obj->cap->edit_posts ) ? $pt_obj->cap->edit_posts : 'edit_posts';
			if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
				return null;
			}

			$filters = self::collect_active_post_filters( $post_type );
			return array(
				'url'   => self::get_export_url( 'post_type', $post_type, $filters ),
				'label' => sprintf(
					/* translators: 1: Post type label, 2: Export format */
					__( 'Export %1$s (%2$s)', 'primeweblabs-content-exporter' ),
					$pt_obj->labels->name,
					$format
				),
			);
		}

		if ( 'upload.php' === $hook_suffix ) {
			if ( empty( $settings['enable_media'] ) ) {
				return null;
			}
			if ( ! current_user_can( 'upload_files' ) && ! current_user_can( 'manage_options' ) ) {
				return null;
			}

			$filters = array();
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			foreach ( array( 's', 'post_mime_type', 'm' ) as $param ) {
				if ( ! empty( $_GET[ $param ] ) ) {
					$filters[ $param ] = sanitize_text_field( wp_unslash( $_GET[ $param ] ) );
				}
			}
			// phpcs:enable WordPress.Security.NonceVerification.Recommended

			return array(
				'url'   => self::get_export_url( 'media', 'attachment', $filters ),
				'label' => sprintf(
					/* translators: %s: Export format */
					__( 'Export Media (%s)', 'primeweblabs-content-exporter' ),
					$format
				),
			);
		}

		if ( 'edit-tags.php' === $hook_suffix && $screen && ! empty( $screen->taxonomy ) ) {
			$taxonomy = $screen->taxonomy;
			$tx_obj   = get_taxonomy( $taxonomy );

			if ( ! $tx_obj || ! $tx_obj->show_ui ) {
				return null;
			}
			if ( in_array( $taxonomy, $settings['disabled_taxonomies'], true ) ) {
				return null;
			}

			$cap = ! empty( $tx_obj->cap->manage_terms ) ? $tx_obj->cap->manage_terms : 'manage_categories';
			if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
				return null;
			}

			$filters = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! empty( $_GET['s'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$filters['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
			}

			return array(
				'url'   => self::get_export_url( 'taxonomy', $taxonomy, $filters ),
				'label' => sprintf(
					/* translators: 1: Taxonomy label, 2: Export format */
					__( 'Export %1$s (%2$s)', 'primeweblabs-content-exporter' ),
					$tx_obj->labels->name,
					$format
				),
			);
		}

		return null;
	}

	/**
	 * Collect active list-table filter parameters for edit.php exports.
	 *
	 * @param string $post_type Post type slug.
	 * @return array<string, string>
	 */
	private static function collect_active_post_filters( $post_type ) {
		$filters = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		foreach ( array( 's', 'post_status', 'm', 'author' ) as $param ) {
			if ( ! empty( $_GET[ $param ] ) ) {
				$filters[ $param ] = sanitize_text_field( wp_unslash( $_GET[ $param ] ) );
			}
		}

		$taxonomies = get_object_taxonomies( $post_type, 'objects' );
		foreach ( $taxonomies as $tx_slug => $tx_obj ) {
			$qv = ! empty( $tx_obj->query_var ) ? $tx_obj->query_var : $tx_slug;
			if ( ! empty( $_GET[ $qv ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_GET[ $qv ] ) );
				if ( '0' !== $val && '' !== $val ) {
					$filters[ $qv ] = $val;
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return $filters;
	}
}
