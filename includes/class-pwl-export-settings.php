<?php
/**
 * Global Export Settings Page (Tools -> PrimeWebLabs Content Exporter)
 *
 * Controls export format, enabled post types/taxonomies, and included/excluded
 * fields for Posts/CPTs, Media, and Taxonomies.
 *
 * @package PrimeWebLabs_Content_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PWL_Export_Settings {

	/**
	 * Register admin menu and settings hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_tools_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Register the Tools -> PrimeWebLabs Content Exporter submenu page.
	 */
	public static function register_tools_page() {
		add_management_page(
			__( 'PrimeWebLabs Content Exporter', 'primeweblabs-content-exporter' ),
			__( 'PrimeWebLabs Content Exporter', 'primeweblabs-content-exporter' ),
			'manage_options',
			'primeweblabs-content-exporter',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register WordPress settings option and sanitizer.
	 */
	public static function register_settings() {
		register_setting(
			'pwl_export_data_group',
			PWL_EXPORT_DATA_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Available core/computed fields for Posts & Custom Post Types.
	 *
	 * @return array<string, string>
	 */
	public static function get_available_post_fields() {
		return array(
			'ID'                 => __( 'ID', 'primeweblabs-content-exporter' ),
			'post_title'         => __( 'Title (post_title)', 'primeweblabs-content-exporter' ),
			'post_name'          => __( 'Slug (post_name)', 'primeweblabs-content-exporter' ),
			'post_status'        => __( 'Status (post_status)', 'primeweblabs-content-exporter' ),
			'post_type'          => __( 'Post Type (post_type)', 'primeweblabs-content-exporter' ),
			'post_date'          => __( 'Published Date (post_date)', 'primeweblabs-content-exporter' ),
			'post_modified'      => __( 'Modified Date (post_modified)', 'primeweblabs-content-exporter' ),
			'post_author'        => __( 'Author (ID & Name)', 'primeweblabs-content-exporter' ),
			'post_parent'        => __( 'Parent ID (post_parent)', 'primeweblabs-content-exporter' ),
			'menu_order'         => __( 'Menu Order (menu_order)', 'primeweblabs-content-exporter' ),
			'post_excerpt'       => __( 'Excerpt (post_excerpt)', 'primeweblabs-content-exporter' ),
			'post_content'       => __( 'Content (post_content)', 'primeweblabs-content-exporter' ),
			'permalink'          => __( 'Permalink URL', 'primeweblabs-content-exporter' ),
			'featured_image_url' => __( 'Featured Image URL', 'primeweblabs-content-exporter' ),
			'taxonomies'         => __( 'Assigned Taxonomy Terms', 'primeweblabs-content-exporter' ),
		);
	}

	/**
	 * Available fields for Media (attachment).
	 *
	 * @return array<string, string>
	 */
	public static function get_available_media_fields() {
		return array(
			'ID'             => __( 'ID', 'primeweblabs-content-exporter' ),
			'title'          => __( 'Title', 'primeweblabs-content-exporter' ),
			'filename'       => __( 'Filename', 'primeweblabs-content-exporter' ),
			'file_url'       => __( 'File URL', 'primeweblabs-content-exporter' ),
			'mime_type'      => __( 'MIME Type', 'primeweblabs-content-exporter' ),
			'alt_text'       => __( 'Alt Text', 'primeweblabs-content-exporter' ),
			'caption'        => __( 'Caption', 'primeweblabs-content-exporter' ),
			'description'    => __( 'Description', 'primeweblabs-content-exporter' ),
			'uploaded_date'  => __( 'Uploaded Date', 'primeweblabs-content-exporter' ),
			'author'         => __( 'Uploaded By (Author)', 'primeweblabs-content-exporter' ),
			'parent_post_id' => __( 'Attached To Post ID', 'primeweblabs-content-exporter' ),
			'filesize'       => __( 'File Size (Bytes)', 'primeweblabs-content-exporter' ),
			'dimensions'     => __( 'Dimensions (Width x Height)', 'primeweblabs-content-exporter' ),
		);
	}

	/**
	 * Available fields for Taxonomies.
	 *
	 * @return array<string, string>
	 */
	public static function get_available_taxonomy_fields() {
		return array(
			'term_id'     => __( 'Term ID (term_id)', 'primeweblabs-content-exporter' ),
			'name'        => __( 'Name', 'primeweblabs-content-exporter' ),
			'slug'        => __( 'Slug', 'primeweblabs-content-exporter' ),
			'taxonomy'    => __( 'Taxonomy', 'primeweblabs-content-exporter' ),
			'description' => __( 'Description', 'primeweblabs-content-exporter' ),
			'parent'      => __( 'Parent Term (ID & Slug)', 'primeweblabs-content-exporter' ),
			'count'       => __( 'Assigned Count', 'primeweblabs-content-exporter' ),
			'term_link'   => __( 'Term Archive URL', 'primeweblabs-content-exporter' ),
		);
	}

	/**
	 * Discover all UI-visible Post Types (including post, page, CPTs, excluding attachment).
	 *
	 * @return array<string, WP_Post_Type>
	 */
	public static function get_discoverable_post_types() {
		$post_types = get_post_types( array( 'show_ui' => true ), 'objects' );
		unset( $post_types['attachment'], $post_types['wp_navigation'], $post_types['wp_block'] );
		return $post_types;
	}

	/**
	 * Discover all UI-visible Taxonomies.
	 *
	 * @return array<string, WP_Taxonomy>
	 */
	public static function get_discoverable_taxonomies() {
		return get_taxonomies( array( 'show_ui' => true ), 'objects' );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'format'                => 'csv',
			'enable_media'          => 1,
			'disabled_post_types'   => array(),
			'disabled_taxonomies'   => array(),
			'post_fields'           => array_keys( self::get_available_post_fields() ),
			'post_meta_mode'        => 'public', // none | public | all
			'post_meta_include'     => '',
			'post_meta_exclude'     => '',
			'media_fields'          => array_keys( self::get_available_media_fields() ),
			'media_meta_mode'       => 'none',
			'media_meta_include'    => '',
			'media_meta_exclude'    => '',
			'taxonomy_fields'       => array_keys( self::get_available_taxonomy_fields() ),
			'taxonomy_meta_mode'    => 'public',
			'taxonomy_meta_include' => '',
			'taxonomy_meta_exclude' => '',
		);
	}

	/**
	 * Get merged settings with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved    = get_option( PWL_EXPORT_DATA_OPTION, null );
		$defaults = self::get_defaults();

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Parse a comma/newline-separated list of meta keys into an array.
	 *
	 * @param string $raw Raw text input.
	 * @return array<int, string>
	 */
	public static function parse_key_list( $raw ) {
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}

		$parts = preg_split( '/[\r\n,]+/', $raw );
		$keys  = array();
		if ( is_array( $parts ) ) {
			foreach ( $parts as $part ) {
				$clean = sanitize_key( trim( $part ) );
				if ( '' !== $clean ) {
					$keys[] = $clean;
				}
			}
		}

		return array_values( array_unique( $keys ) );
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param array $input Raw submitted settings.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		$clean   = array();
		$format  = isset( $input['format'] ) ? sanitize_key( $input['format'] ) : 'csv';
		$clean['format'] = in_array( $format, array( 'csv', 'json' ), true ) ? $format : 'csv';

		$clean['enable_media'] = ! empty( $input['enable_media'] ) ? 1 : 0;

		$valid_pts = array_keys( self::get_discoverable_post_types() );
		$raw_dis_pt = isset( $input['disabled_post_types'] ) && is_array( $input['disabled_post_types'] ) ? $input['disabled_post_types'] : array();
		$clean['disabled_post_types'] = array_values( array_intersect( array_map( 'sanitize_key', $raw_dis_pt ), $valid_pts ) );

		$valid_txs = array_keys( self::get_discoverable_taxonomies() );
		$raw_dis_tx = isset( $input['disabled_taxonomies'] ) && is_array( $input['disabled_taxonomies'] ) ? $input['disabled_taxonomies'] : array();
		$clean['disabled_taxonomies'] = array_values( array_intersect( array_map( 'sanitize_key', $raw_dis_tx ), $valid_txs ) );

		// Fields allowlists.
		$valid_post_fields = array_keys( self::get_available_post_fields() );
		$raw_post_fields   = isset( $input['post_fields'] ) && is_array( $input['post_fields'] ) ? $input['post_fields'] : array();
		$clean['post_fields'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_post_fields ), $valid_post_fields ) );

		$valid_media_fields = array_keys( self::get_available_media_fields() );
		$raw_media_fields   = isset( $input['media_fields'] ) && is_array( $input['media_fields'] ) ? $input['media_fields'] : array();
		$clean['media_fields'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_media_fields ), $valid_media_fields ) );

		$valid_tax_fields = array_keys( self::get_available_taxonomy_fields() );
		$raw_tax_fields   = isset( $input['taxonomy_fields'] ) && is_array( $input['taxonomy_fields'] ) ? $input['taxonomy_fields'] : array();
		$clean['taxonomy_fields'] = array_values( array_intersect( array_map( 'sanitize_text_field', $raw_tax_fields ), $valid_tax_fields ) );

		// Meta modes & key lists.
		$valid_modes = array( 'none', 'public', 'all' );
		foreach ( array( 'post', 'media', 'taxonomy' ) as $prefix ) {
			$mode_key = $prefix . '_meta_mode';
			$inc_key  = $prefix . '_meta_include';
			$exc_key  = $prefix . '_meta_exclude';

			$mode_val = isset( $input[ $mode_key ] ) ? sanitize_key( $input[ $mode_key ] ) : 'public';
			$clean[ $mode_key ] = in_array( $mode_val, $valid_modes, true ) ? $mode_val : 'public';

			$clean[ $inc_key ] = isset( $input[ $inc_key ] ) ? sanitize_textarea_field( wp_unslash( $input[ $inc_key ] ) ) : '';
			$clean[ $exc_key ] = isset( $input[ $exc_key ] ) ? sanitize_textarea_field( wp_unslash( $input[ $exc_key ] ) ) : '';
		}

		return $clean;
	}

	/**
	 * Render checkbox group helper for a field set.
	 *
	 * @param string               $option_key Option subkey.
	 * @param array<string,string> $available  Key => Label map.
	 * @param array<int,string>    $selected   Selected keys.
	 */
	private static function render_field_checkboxes( $option_key, $available, $selected ) {
		?>
		<div class="pwl-export-field-actions">
			<button type="button" class="button button-small pwl-export-select-all" data-target="<?php echo esc_attr( $option_key ); ?>">
				<?php esc_html_e( 'Select All', 'primeweblabs-content-exporter' ); ?>
			</button>
			<button type="button" class="button button-small pwl-export-deselect-all" data-target="<?php echo esc_attr( $option_key ); ?>">
				<?php esc_html_e( 'Deselect All', 'primeweblabs-content-exporter' ); ?>
			</button>
		</div>
		<div class="pwl-export-checkbox-grid" data-group="<?php echo esc_attr( $option_key ); ?>">
			<?php foreach ( $available as $key => $label ) : ?>
				<label class="pwl-export-checkbox-item">
					<input
						type="checkbox"
						name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[' . $option_key . '][]' ); ?>"
						value="<?php echo esc_attr( $key ); ?>"
						<?php checked( in_array( $key, $selected, true ) ); ?>
					/>
					<span><?php echo esc_html( $label ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render Meta field controls for a given entity group.
	 *
	 * @param string $prefix   Entity prefix ('post', 'media', or 'taxonomy').
	 * @param array  $settings Current settings.
	 */
	private static function render_meta_controls( $prefix, $settings ) {
		$mode_key = $prefix . '_meta_mode';
		$inc_key  = $prefix . '_meta_include';
		$exc_key  = $prefix . '_meta_exclude';
		?>
		<div class="pwl-export-meta-box">
			<p>
				<label for="pwl-<?php echo esc_attr( $mode_key ); ?>"><strong><?php esc_html_e( 'Custom / Meta Fields:', 'primeweblabs-content-exporter' ); ?></strong></label><br />
				<select id="pwl-<?php echo esc_attr( $mode_key ); ?>" name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[' . $mode_key . ']' ); ?>">
					<option value="none" <?php selected( $settings[ $mode_key ], 'none' ); ?>><?php esc_html_e( 'Exclude all meta fields', 'primeweblabs-content-exporter' ); ?></option>
					<option value="public" <?php selected( $settings[ $mode_key ], 'public' ); ?>><?php esc_html_e( 'Include public meta fields (excludes keys starting with _)', 'primeweblabs-content-exporter' ); ?></option>
					<option value="all" <?php selected( $settings[ $mode_key ], 'all' ); ?>><?php esc_html_e( 'Include all meta fields (including _ private keys)', 'primeweblabs-content-exporter' ); ?></option>
				</select>
			</p>
			<div class="pwl-export-meta-lists">
				<div>
					<label for="pwl-<?php echo esc_attr( $inc_key ); ?>">
						<strong><?php esc_html_e( 'Force Include Meta Keys (optional)', 'primeweblabs-content-exporter' ); ?></strong>
					</label>
					<textarea
						id="pwl-<?php echo esc_attr( $inc_key ); ?>"
						name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[' . $inc_key . ']' ); ?>"
						rows="3"
						class="large-text code"
						placeholder="<?php esc_attr_e( 'e.g. _thumbnail_id, custom_field_key (comma or newline separated)', 'primeweblabs-content-exporter' ); ?>"
					><?php echo esc_textarea( $settings[ $inc_key ] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'If set, only these meta keys are exported; otherwise the mode selected above applies.', 'primeweblabs-content-exporter' ); ?></p>
				</div>
				<div>
					<label for="pwl-<?php echo esc_attr( $exc_key ); ?>">
						<strong><?php esc_html_e( 'Exclude Meta Keys (optional)', 'primeweblabs-content-exporter' ); ?></strong>
					</label>
					<textarea
						id="pwl-<?php echo esc_attr( $exc_key ); ?>"
						name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[' . $exc_key . ']' ); ?>"
						rows="3"
						class="large-text code"
						placeholder="<?php esc_attr_e( 'e.g. _edit_lock, _edit_last, rank_math_internal_links_processed', 'primeweblabs-content-exporter' ); ?>"
					><?php echo esc_textarea( $settings[ $exc_key ] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Meta keys listed here will always be excluded from exports.', 'primeweblabs-content-exporter' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the Tools -> PrimeWebLabs Content Exporter settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = self::get_settings();
		$post_types = self::get_discoverable_post_types();
		$taxonomies = self::get_discoverable_taxonomies();
		?>
		<div class="wrap pwl-export-settings-wrap">
			<h1><?php esc_html_e( 'PrimeWebLabs Content Exporter — Global Export Settings', 'primeweblabs-content-exporter' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Configure which fields are included or excluded when exporting Posts, Custom Post Types, Taxonomies, and Media Library items.', 'primeweblabs-content-exporter' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'pwl_export_data_group' ); ?>

				<div class="pwl-export-card">
					<h2><?php esc_html_e( 'General & Scope Settings', 'primeweblabs-content-exporter' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="pwl-export-format"><?php esc_html_e( 'Default Export Format', 'primeweblabs-content-exporter' ); ?></label>
							</th>
							<td>
								<select id="pwl-export-format" name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[format]' ); ?>">
									<option value="csv" <?php selected( $settings['format'], 'csv' ); ?>><?php esc_html_e( 'CSV (.csv — Excel / Google Sheets ready)', 'primeweblabs-content-exporter' ); ?></option>
									<option value="json" <?php selected( $settings['format'], 'json' ); ?>><?php esc_html_e( 'JSON (.json — Structured data)', 'primeweblabs-content-exporter' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Media Library Export Button', 'primeweblabs-content-exporter' ); ?></th>
							<td>
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[enable_media]' ); ?>"
										value="1"
										<?php checked( ! empty( $settings['enable_media'] ) ); ?>
									/>
									<?php esc_html_e( 'Show Export button on Media Library (upload.php)', 'primeweblabs-content-exporter' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Exclude Post Types from Export Button', 'primeweblabs-content-exporter' ); ?></th>
							<td>
								<div class="pwl-export-checkbox-grid">
									<?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
										<label class="pwl-export-checkbox-item">
											<input
												type="checkbox"
												name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[disabled_post_types][]' ); ?>"
												value="<?php echo esc_attr( $pt_slug ); ?>"
												<?php checked( in_array( $pt_slug, $settings['disabled_post_types'], true ) ); ?>
											/>
											<span><?php echo esc_html( $pt_obj->labels->name . ' (' . $pt_slug . ')' ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'All Post Types & CPTs have Export enabled by default. Check any you want to exclude.', 'primeweblabs-content-exporter' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Exclude Taxonomies from Export Button', 'primeweblabs-content-exporter' ); ?></th>
							<td>
								<div class="pwl-export-checkbox-grid">
									<?php foreach ( $taxonomies as $tx_slug => $tx_obj ) : ?>
										<label class="pwl-export-checkbox-item">
											<input
												type="checkbox"
												name="<?php echo esc_attr( PWL_EXPORT_DATA_OPTION . '[disabled_taxonomies][]' ); ?>"
												value="<?php echo esc_attr( $tx_slug ); ?>"
												<?php checked( in_array( $tx_slug, $settings['disabled_taxonomies'], true ) ); ?>
											/>
											<span><?php echo esc_html( $tx_obj->labels->name . ' (' . $tx_slug . ')' ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'All Taxonomies have Export enabled by default. Check any you want to exclude.', 'primeweblabs-content-exporter' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="pwl-export-card">
					<h2><?php esc_html_e( 'Posts & Custom Post Types — Included Fields', 'primeweblabs-content-exporter' ); ?></h2>
					<?php self::render_field_checkboxes( 'post_fields', self::get_available_post_fields(), $settings['post_fields'] ); ?>
					<?php self::render_meta_controls( 'post', $settings ); ?>
				</div>

				<div class="pwl-export-card">
					<h2><?php esc_html_e( 'Media Library (Attachments) — Included Fields', 'primeweblabs-content-exporter' ); ?></h2>
					<?php self::render_field_checkboxes( 'media_fields', self::get_available_media_fields(), $settings['media_fields'] ); ?>
					<?php self::render_meta_controls( 'media', $settings ); ?>
				</div>

				<div class="pwl-export-card">
					<h2><?php esc_html_e( 'Taxonomies — Included Fields', 'primeweblabs-content-exporter' ); ?></h2>
					<?php self::render_field_checkboxes( 'taxonomy_fields', self::get_available_taxonomy_fields(), $settings['taxonomy_fields'] ); ?>
					<?php self::render_meta_controls( 'taxonomy', $settings ); ?>
				</div>

				<?php submit_button( __( 'Save Export Settings', 'primeweblabs-content-exporter' ) ); ?>
			</form>

			<div class="pwl-export-card">
				<h2><?php esc_html_e( 'Quick Export', 'primeweblabs-content-exporter' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Export any Post Type, Media Library, or Taxonomy directly using your saved field settings above:', 'primeweblabs-content-exporter' ); ?></p>
				<div class="pwl-export-quick-links">
					<?php
					foreach ( $post_types as $pt_slug => $pt_obj ) :
						if ( in_array( $pt_slug, $settings['disabled_post_types'], true ) ) {
							continue;
						}
						$url = PWL_Export_Buttons::get_export_url( 'post_type', $pt_slug );
						?>
						<a href="<?php echo esc_url( $url ); ?>" class="button button-secondary">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: Post type plural label. */
									__( 'Export %s', 'primeweblabs-content-exporter' ),
									$pt_obj->labels->name
								)
							);
							?>
						</a>
					<?php endforeach; ?>

					<?php if ( ! empty( $settings['enable_media'] ) ) : ?>
						<a href="<?php echo esc_url( PWL_Export_Buttons::get_export_url( 'media', 'attachment' ) ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Export Media Library', 'primeweblabs-content-exporter' ); ?>
						</a>
					<?php endif; ?>

					<?php
					foreach ( $taxonomies as $tx_slug => $tx_obj ) :
						if ( in_array( $tx_slug, $settings['disabled_taxonomies'], true ) ) {
							continue;
						}
						$url = PWL_Export_Buttons::get_export_url( 'taxonomy', $tx_slug );
						?>
						<a href="<?php echo esc_url( $url ); ?>" class="button button-secondary">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: Taxonomy plural label. */
									__( 'Export %s (Taxonomy)', 'primeweblabs-content-exporter' ),
									$tx_obj->labels->name
								)
							);
							?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
