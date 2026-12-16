<?php
/**
 * Export Handler (admin-post.php?action=pwl_export_data)
 *
 * Streams CSV or JSON exports for any Post Type, Media Library, or Taxonomy
 * using the field inclusion/exclusion rules configured in Tools -> PrimeWebLabs Content Exporter.
 *
 * @package PrimeWebLabs_Content_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PWL_Export_Handler {

	/**
	 * Register admin-post export endpoint.
	 */
	public static function init() {
		add_action( 'admin_post_pwl_export_data', array( __CLASS__, 'handle_export' ) );
	}

	/**
	 * Process an export request.
	 */
	public static function handle_export() {
		check_admin_referer( 'pwl_export_data' );

		$entity_group = isset( $_GET['entity_group'] ) ? sanitize_key( wp_unslash( $_GET['entity_group'] ) ) : '';
		$entity_slug  = isset( $_GET['entity_slug'] ) ? sanitize_key( wp_unslash( $_GET['entity_slug'] ) ) : '';
		$settings     = PWL_Export_Settings::get_settings();
		$format       = in_array( $settings['format'], array( 'csv', 'json' ), true ) ? $settings['format'] : 'csv';

		if ( 'post_type' === $entity_group ) {
			$pt_obj = get_post_type_object( $entity_slug );
			if ( ! $pt_obj || ! $pt_obj->show_ui || 'attachment' === $entity_slug ) {
				wp_die( esc_html__( 'Invalid post type for export.', 'primeweblabs-content-exporter' ), '', array( 'response' => 400 ) );
			}
			if ( in_array( $entity_slug, $settings['disabled_post_types'], true ) ) {
				wp_die( esc_html__( 'Export is disabled for this post type in Export Settings.', 'primeweblabs-content-exporter' ), '', array( 'response' => 403 ) );
			}
			$cap = ! empty( $pt_obj->cap->edit_posts ) ? $pt_obj->cap->edit_posts : 'edit_posts';
			if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to export this post type.', 'primeweblabs-content-exporter' ), '', array( 'response' => 403 ) );
			}

			$rows = self::collect_post_rows( $entity_slug, $settings );
			self::send_download( $entity_slug, $format, $rows );
		} elseif ( 'media' === $entity_group ) {
			if ( empty( $settings['enable_media'] ) ) {
				wp_die( esc_html__( 'Media export is disabled in Export Settings.', 'primeweblabs-content-exporter' ), '', array( 'response' => 403 ) );
			}
			if ( ! current_user_can( 'upload_files' ) && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to export media.', 'primeweblabs-content-exporter' ), '', array( 'response' => 403 ) );
			}

			$rows = self::collect_media_rows( $settings );
			self::send_download( 'media', $format, $rows );
		} elseif ( 'taxonomy' === $entity_group ) {
			$tx_obj = get_taxonomy( $entity_slug );
			if ( ! $tx_obj || ! $tx_obj->show_ui ) {
				wp_die( esc_html__( 'Invalid taxonomy for export.', 'primeweblabs-content-exporter' ), '', array( 'response' => 400 ) );
			}
			if ( in_array( $entity_slug, $settings['disabled_taxonomies'], true ) ) {
				wp_die( esc_html__( 'Export is disabled for this taxonomy in Export Settings.', 'primeweblabs-content-exporter' ), '', array( 'response' => 403 ) );
			}
			$cap = ! empty( $tx_obj->cap->manage_terms ) ? $tx_obj->cap->manage_terms : 'manage_categories';
			if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to export this taxonomy.', 'primeweblabs-content-exporter' ), '', array( 'response' => 403 ) );
			}

			$rows = self::collect_taxonomy_rows( $entity_slug, $settings );
			self::send_download( $entity_slug, $format, $rows );
		}

		wp_die( esc_html__( 'Unsupported export target.', 'primeweblabs-content-exporter' ), '', array( 'response' => 400 ) );
	}

	/**
	 * Collect Post / Custom Post Type rows respecting field and meta settings.
	 *
	 * @param string $post_type Post type slug.
	 * @param array  $settings  Plugin settings.
	 * @return array<int, array<string, mixed>>
	 */
	private static function collect_post_rows( $post_type, $settings ) {
		$fields     = is_array( $settings['post_fields'] ) ? $settings['post_fields'] : array();
		$taxonomies = get_object_taxonomies( $post_type, 'objects' );
		$args       = array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'pending', 'draft', 'future', 'private' ),
			'posts_per_page' => 200,
			'paged'          => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);

		// Respect active list-table filters when passed (nonce verified in handle_export).
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['post_status'] ) ) {
			$post_status = sanitize_key( wp_unslash( $_GET['post_status'] ) );
			if ( 'all' !== $post_status ) {
				$args['post_status'] = $post_status;
			}
		}
		if ( ! empty( $_GET['s'] ) ) {
			$args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		}
		if ( ! empty( $_GET['m'] ) ) {
			$month_val = sanitize_text_field( wp_unslash( $_GET['m'] ) );
			if ( preg_match( '/^\d{6}$/', $month_val ) ) {
				$args['m'] = $month_val;
			}
		}
		if ( ! empty( $_GET['author'] ) ) {
			$args['author'] = (int) $_GET['author'];
		}

		$tax_query = array();
		foreach ( $taxonomies as $tx_slug => $tx_obj ) {
			$qv = ! empty( $tx_obj->query_var ) ? $tx_obj->query_var : $tx_slug;
			if ( ! empty( $_GET[ $qv ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_GET[ $qv ] ) );
				if ( '0' !== $val && '' !== $val ) {
					$tax_query[] = array(
						'taxonomy' => $tx_slug,
						'field'    => is_numeric( $val ) ? 'term_id' : 'slug',
						'terms'    => $val,
					);
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$rows = array();
		do {
			$posts = get_posts( $args );
			if ( empty( $posts ) ) {
				break;
			}

			foreach ( $posts as $post ) {
				$row = array();

				foreach ( $fields as $field ) {
					switch ( $field ) {
						case 'ID':
							$row['ID'] = (int) $post->ID;
							break;
						case 'post_title':
							$row['post_title'] = $post->post_title;
							break;
						case 'post_name':
							$row['post_name'] = $post->post_name;
							break;
						case 'post_status':
							$row['post_status'] = $post->post_status;
							break;
						case 'post_type':
							$row['post_type'] = $post->post_type;
							break;
						case 'post_date':
							$row['post_date'] = $post->post_date;
							break;
						case 'post_modified':
							$row['post_modified'] = $post->post_modified;
							break;
						case 'post_author':
							$author             = get_userdata( (int) $post->post_author );
							$row['post_author'] = $author ? $author->display_name . ' (#' . $author->ID . ')' : (string) $post->post_author;
							break;
						case 'post_parent':
							$row['post_parent'] = (int) $post->post_parent;
							break;
						case 'menu_order':
							$row['menu_order'] = (int) $post->menu_order;
							break;
						case 'post_excerpt':
							$row['post_excerpt'] = $post->post_excerpt;
							break;
						case 'post_content':
							$row['post_content'] = $post->post_content;
							break;
						case 'permalink':
							$row['permalink'] = get_permalink( $post->ID );
							break;
						case 'featured_image_url':
							$thumb_url                 = get_the_post_thumbnail_url( $post->ID, 'full' );
							$row['featured_image_url'] = $thumb_url ? $thumb_url : '';
							break;
						case 'taxonomies':
							foreach ( $taxonomies as $tx_slug => $tx_obj ) {
								$terms                    = wp_get_object_terms( $post->ID, $tx_slug, array( 'fields' => 'names' ) );
								$row[ 'tax_' . $tx_slug ] = ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? implode( ', ', $terms ) : '';
							}
							break;
					}
				}

				$meta_values = self::get_filtered_meta( 'post', $post->ID, $settings );
				foreach ( $meta_values as $meta_key => $meta_val ) {
					$row[ 'meta_' . $meta_key ] = $meta_val;
				}

				$rows[] = $row;
			}

			$args['paged']++;
		} while ( count( $posts ) === 200 );

		return $rows;
	}

	/**
	 * Collect Media Library (attachment) rows respecting field and meta settings.
	 *
	 * @param array $settings Plugin settings.
	 * @return array<int, array<string, mixed>>
	 */
	private static function collect_media_rows( $settings ) {
		$fields = is_array( $settings['media_fields'] ) ? $settings['media_fields'] : array();
		$args   = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 200,
			'paged'          => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['s'] ) ) {
			$args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		}
		if ( ! empty( $_GET['post_mime_type'] ) ) {
			$args['post_mime_type'] = sanitize_text_field( wp_unslash( $_GET['post_mime_type'] ) );
		}
		if ( ! empty( $_GET['m'] ) ) {
			$month_val = sanitize_text_field( wp_unslash( $_GET['m'] ) );
			if ( preg_match( '/^\d{6}$/', $month_val ) ) {
				$args['m'] = $month_val;
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$rows = array();
		do {
			$attachments = get_posts( $args );
			if ( empty( $attachments ) ) {
				break;
			}

			foreach ( $attachments as $att ) {
				$row       = array();
				$file_path = get_attached_file( $att->ID );
				$file_url  = wp_get_attachment_url( $att->ID );
				$att_meta  = wp_get_attachment_metadata( $att->ID );

				foreach ( $fields as $field ) {
					switch ( $field ) {
						case 'ID':
							$row['ID'] = (int) $att->ID;
							break;
						case 'title':
							$row['title'] = $att->post_title;
							break;
						case 'filename':
							$row['filename'] = $file_path ? wp_basename( $file_path ) : '';
							break;
						case 'file_url':
							$row['file_url'] = $file_url ? $file_url : '';
							break;
						case 'mime_type':
							$row['mime_type'] = $att->post_mime_type;
							break;
						case 'alt_text':
							$row['alt_text'] = (string) get_post_meta( $att->ID, '_wp_attachment_image_alt', true );
							break;
						case 'caption':
							$row['caption'] = $att->post_excerpt;
							break;
						case 'description':
							$row['description'] = $att->post_content;
							break;
						case 'uploaded_date':
							$row['uploaded_date'] = $att->post_date;
							break;
						case 'author':
							$author        = get_userdata( (int) $att->post_author );
							$row['author'] = $author ? $author->display_name . ' (#' . $author->ID . ')' : (string) $att->post_author;
							break;
						case 'parent_post_id':
							$row['parent_post_id'] = (int) $att->post_parent;
							break;
						case 'filesize':
							$size            = ( is_array( $att_meta ) && isset( $att_meta['filesize'] ) ) ? (int) $att_meta['filesize'] : ( ( $file_path && file_exists( $file_path ) ) ? (int) filesize( $file_path ) : 0 );
							$row['filesize'] = $size;
							break;
						case 'dimensions':
							$row['dimensions'] = ( is_array( $att_meta ) && ! empty( $att_meta['width'] ) && ! empty( $att_meta['height'] ) )
								? $att_meta['width'] . 'x' . $att_meta['height']
								: '';
							break;
					}
				}

				$meta_values = self::get_filtered_meta( 'media', $att->ID, $settings, 'post' );
				foreach ( $meta_values as $meta_key => $meta_val ) {
					$row[ 'meta_' . $meta_key ] = $meta_val;
				}

				$rows[] = $row;
			}

			$args['paged']++;
		} while ( count( $attachments ) === 200 );

		return $rows;
	}

	/**
	 * Collect Taxonomy term rows respecting field and meta settings.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @param array  $settings Plugin settings.
	 * @return array<int, array<string, mixed>>
	 */
	private static function collect_taxonomy_rows( $taxonomy, $settings ) {
		$fields = is_array( $settings['taxonomy_fields'] ) ? $settings['taxonomy_fields'] : array();
		$args   = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'term_id',
			'order'      => 'ASC',
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['s'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args['search'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		$rows = array();
		foreach ( $terms as $term ) {
			$row = array();

			foreach ( $fields as $field ) {
				switch ( $field ) {
					case 'term_id':
						$row['term_id'] = (int) $term->term_id;
						break;
					case 'name':
						$row['name'] = $term->name;
						break;
					case 'slug':
						$row['slug'] = $term->slug;
						break;
					case 'taxonomy':
						$row['taxonomy'] = $term->taxonomy;
						break;
					case 'description':
						$row['description'] = $term->description;
						break;
					case 'parent':
						if ( $term->parent > 0 ) {
							$parent_term   = get_term( $term->parent, $taxonomy );
							$row['parent'] = ( $parent_term && ! is_wp_error( $parent_term ) )
								? $parent_term->slug . ' (#' . $parent_term->term_id . ')'
								: (string) $term->parent;
						} else {
							$row['parent'] = '';
						}
						break;
					case 'count':
						$row['count'] = (int) $term->count;
						break;
					case 'term_link':
						$link             = get_term_link( $term );
						$row['term_link'] = ! is_wp_error( $link ) ? $link : '';
						break;
				}
			}

			$meta_values = self::get_filtered_meta( 'taxonomy', $term->term_id, $settings, 'term' );
			foreach ( $meta_values as $meta_key => $meta_val ) {
				$row[ 'meta_' . $meta_key ] = $meta_val;
			}

			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * Retrieve and filter object metadata according to plugin settings.
	 *
	 * @param string $prefix    Settings prefix ('post', 'media', 'taxonomy').
	 * @param int    $object_id Post ID or Term ID.
	 * @param array  $settings  Plugin settings.
	 * @param string $meta_type WordPress meta type ('post' or 'term').
	 * @return array<string, mixed>
	 */
	private static function get_filtered_meta( $prefix, $object_id, $settings, $meta_type = 'post' ) {
		$mode          = isset( $settings[ $prefix . '_meta_mode' ] ) ? $settings[ $prefix . '_meta_mode' ] : 'none';
		$include_keys  = PWL_Export_Settings::parse_key_list( $settings[ $prefix . '_meta_include' ] ?? '' );
		$exclude_keys  = PWL_Export_Settings::parse_key_list( $settings[ $prefix . '_meta_exclude' ] ?? '' );

		if ( 'none' === $mode && empty( $include_keys ) ) {
			return array();
		}

		$raw_meta = ( 'term' === $meta_type ) ? get_term_meta( $object_id ) : get_post_meta( $object_id );
		if ( ! is_array( $raw_meta ) || empty( $raw_meta ) ) {
			return array();
		}

		$filtered = array();
		foreach ( $raw_meta as $key => $values ) {
			if ( in_array( $key, $exclude_keys, true ) ) {
				continue;
			}

			if ( ! empty( $include_keys ) ) {
				if ( ! in_array( $key, $include_keys, true ) ) {
					continue;
				}
			} elseif ( 'public' === $mode && 0 === strpos( $key, '_' ) ) {
				continue;
			} elseif ( 'none' === $mode ) {
				continue;
			}

			$single_values = array();
			foreach ( (array) $values as $v ) {
				$unserialized    = maybe_unserialize( $v );
				$single_values[] = is_scalar( $unserialized ) || null === $unserialized
					? $unserialized
					: wp_json_encode( $unserialized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			}

			$filtered[ $key ] = ( 1 === count( $single_values ) ) ? $single_values[0] : wp_json_encode( $single_values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		}

		return $filtered;
	}

	/**
	 * Stream the final CSV or JSON file download.
	 *
	 * @param string                           $slug   Entity slug for filename.
	 * @param string                           $format 'csv' or 'json'.
	 * @param array<int, array<string, mixed>> $rows   Export rows.
	 */
	private static function send_download( $slug, $format, $rows ) {
		$filename = sanitize_file_name( $slug . '-export-' . gmdate( 'Y-m-d-His' ) . '.' . $format );

		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );

		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
			echo wp_json_encode( $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			exit;
		}

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		// UTF-8 BOM for Excel compatibility.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fwrite( $output, "\xEF\xBB\xBF" );

		// Build unified header columns across all rows (since meta keys can vary per item).
		$columns = array();
		foreach ( $rows as $row ) {
			foreach ( array_keys( $row ) as $col ) {
				if ( ! in_array( $col, $columns, true ) ) {
					$columns[] = $col;
				}
			}
		}

		if ( ! empty( $columns ) ) {
			fputcsv( $output, array_map( array( __CLASS__, 'escape_csv_cell' ), $columns ) );
			foreach ( $rows as $row ) {
				$line = array();
				foreach ( $columns as $col ) {
					$val    = isset( $row[ $col ] ) ? $row[ $col ] : '';
					$str    = is_scalar( $val ) || null === $val
						? (string) $val
						: wp_json_encode( $val, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
					$line[] = self::escape_csv_cell( $str );
				}
				fputcsv( $output, $line );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $output );
		exit;
	}

	/**
	 * Neutralize spreadsheet formula injection in CSV cells.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function escape_csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && preg_match( '/^[=+\-@\t\r]/', $value ) && ! is_numeric( $value ) ) {
			return "'" . $value;
		}
		return $value;
	}
}
