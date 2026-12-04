<?php
/**
 * Editorial labels taxonomy (विशेष समाचार, बड़ी खबर ...).
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the advercio_label taxonomy with a colour term meta field,
 * a Posts list column and a filter dropdown.
 */
class News_Labels {

	/**
	 * Taxonomy slug.
	 */
	const TAXONOMY = 'advercio_label';

	/**
	 * Term meta key holding the label colour.
	 */
	const COLOR_META = 'advercio_label_color';

	/**
	 * Fallback label colour.
	 */
	const DEFAULT_COLOR = '#ED7015';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_taxonomy' ), 5 );

		add_action( self::TAXONOMY . '_add_form_fields', array( $this, 'add_color_field' ) );
		add_action( self::TAXONOMY . '_edit_form_fields', array( $this, 'edit_color_field' ) );
		add_action( 'created_' . self::TAXONOMY, array( $this, 'save_color' ) );
		add_action( 'edited_' . self::TAXONOMY, array( $this, 'save_color' ) );
		add_filter( 'manage_edit-' . self::TAXONOMY . '_columns', array( $this, 'term_columns' ) );
		add_filter( 'manage_' . self::TAXONOMY . '_custom_column', array( $this, 'term_column_content' ), 10, 3 );

		add_filter( 'manage_post_posts_columns', array( $this, 'post_columns' ) );
		add_action( 'manage_post_posts_custom_column', array( $this, 'post_column_content' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'posts_filter_dropdown' ), 10, 2 );
	}

	/**
	 * Register the taxonomy.
	 *
	 * @return void
	 */
	public function register_taxonomy() {
		$cap = Plugin::editor_capability();

		register_taxonomy(
			self::TAXONOMY,
			array( 'post' ),
			array(
				'labels'             => array(
					'name'          => __( 'Editorial Labels', 'advercio-news-core' ),
					'singular_name' => __( 'Editorial Label', 'advercio-news-core' ),
					'search_items'  => __( 'Search Labels', 'advercio-news-core' ),
					'all_items'     => __( 'All Labels', 'advercio-news-core' ),
					'edit_item'     => __( 'Edit Label', 'advercio-news-core' ),
					'update_item'   => __( 'Update Label', 'advercio-news-core' ),
					'add_new_item'  => __( 'Add New Label', 'advercio-news-core' ),
					'new_item_name' => __( 'New Label Name', 'advercio-news-core' ),
					'menu_name'     => __( 'Editorial Labels', 'advercio-news-core' ),
					'not_found'     => __( 'No labels found.', 'advercio-news-core' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => false, // Linked from the Advercio News menu instead.
				'show_in_nav_menus'  => true,
				'show_admin_column'  => false, // Custom coloured column below.
				'show_in_rest'       => true,
				'meta_box_cb'        => false, // Assigned through the Advercio article meta box (single label).
				'rewrite'            => array( 'slug' => 'label' ),
				'capabilities'       => array(
					'manage_terms' => $cap,
					'edit_terms'   => $cap,
					'delete_terms' => $cap,
					'assign_terms' => 'edit_posts',
				),
			)
		);

		register_term_meta(
			self::TAXONOMY,
			self::COLOR_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => array( __CLASS__, 'sanitize_color' ),
				'show_in_rest'      => true,
				'auth_callback'     => static function () use ( $cap ) {
					return current_user_can( $cap );
				},
			)
		);
	}

	/**
	 * Sanitize a colour, falling back to the default.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_color( $value ) {
		$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : null;
		return $color ? $color : self::DEFAULT_COLOR;
	}

	/**
	 * Colour of a label term.
	 *
	 * @param int $term_id Term id.
	 * @return string
	 */
	public static function color( $term_id ) {
		return self::sanitize_color( get_term_meta( (int) $term_id, self::COLOR_META, true ) );
	}

	/**
	 * Primary editorial label for a post.
	 *
	 * @param int $post_id Post id.
	 * @return \WP_Term|null
	 */
	public static function get_post_label( $post_id ) {
		$terms = get_the_terms( (int) $post_id, self::TAXONOMY );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return null;
		}
		return reset( $terms );
	}

	/**
	 * Badge HTML for a post's label (escaped).
	 *
	 * @param int $post_id Post id.
	 * @return string
	 */
	public static function badge_html( $post_id ) {
		$term = self::get_post_label( $post_id );
		if ( ! $term ) {
			return '';
		}
		return sprintf(
			'<span class="advercio-label advercio-label--%1$s" style="--advercio-label-color:%2$s">%3$s</span>',
			esc_attr( $term->slug ),
			esc_attr( self::color( $term->term_id ) ),
			esc_html( $term->name )
		);
	}

	/**
	 * Colour field on "Add label".
	 *
	 * @return void
	 */
	public function add_color_field() {
		wp_nonce_field( 'advercio_label_color', 'advercio_label_color_nonce' );
		?>
		<div class="form-field">
			<label for="advercio-label-color"><?php esc_html_e( 'Label colour', 'advercio-news-core' ); ?></label>
			<input type="text" id="advercio-label-color" name="advercio_label_color" value="<?php echo esc_attr( self::DEFAULT_COLOR ); ?>" class="advercio-color-picker" data-default-color="<?php echo esc_attr( self::DEFAULT_COLOR ); ?>" />
			<p><?php esc_html_e( 'Background colour of the label badge.', 'advercio-news-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Colour field on "Edit label".
	 *
	 * @param \WP_Term $term Term.
	 * @return void
	 */
	public function edit_color_field( $term ) {
		$color = self::color( $term->term_id );
		wp_nonce_field( 'advercio_label_color', 'advercio_label_color_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="advercio-label-color"><?php esc_html_e( 'Label colour', 'advercio-news-core' ); ?></label></th>
			<td>
				<input type="text" id="advercio-label-color" name="advercio_label_color" value="<?php echo esc_attr( $color ); ?>" class="advercio-color-picker" data-default-color="<?php echo esc_attr( self::DEFAULT_COLOR ); ?>" />
				<p class="description"><?php esc_html_e( 'Background colour of the label badge.', 'advercio-news-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the colour term meta.
	 *
	 * @param int $term_id Term id.
	 * @return void
	 */
	public function save_color( $term_id ) {
		if ( ! isset( $_POST['advercio_label_color_nonce'], $_POST['advercio_label_color'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['advercio_label_color_nonce'] ) ), 'advercio_label_color' ) ) {
			return;
		}
		if ( ! current_user_can( Plugin::editor_capability() ) ) {
			return;
		}
		update_term_meta( (int) $term_id, self::COLOR_META, self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['advercio_label_color'] ) ) ) );
	}

	/**
	 * Add colour column to the label list.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function term_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'name' === $key ) {
				$new['advercio_color'] = __( 'Preview', 'advercio-news-core' );
			}
		}
		return $new;
	}

	/**
	 * Render the colour preview column.
	 *
	 * @param string $content Existing content.
	 * @param string $column  Column id.
	 * @param int    $term_id Term id.
	 * @return string
	 */
	public function term_column_content( $content, $column, $term_id ) {
		if ( 'advercio_color' !== $column ) {
			return $content;
		}
		$term = get_term( (int) $term_id, self::TAXONOMY );
		if ( ! $term instanceof \WP_Term ) {
			return $content;
		}
		return sprintf(
			'<span class="advercio-label" style="--advercio-label-color:%1$s">%2$s</span>',
			esc_attr( self::color( $term->term_id ) ),
			esc_html( $term->name )
		);
	}

	/**
	 * Add the label column to Posts.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function post_columns( $columns ) {
		if ( ! Settings::get( 'labels', 'admin_column', true ) ) {
			return $columns;
		}
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['advercio_label'] = __( 'Label', 'advercio-news-core' );
			}
		}
		return $new;
	}

	/**
	 * Render the label column on Posts.
	 *
	 * @param string $column  Column id.
	 * @param int    $post_id Post id.
	 * @return void
	 */
	public function post_column_content( $column, $post_id ) {
		if ( 'advercio_label' !== $column ) {
			return;
		}
		$html = self::badge_html( $post_id );
		echo $html ? wp_kses_post( $html ) : '<span aria-hidden="true">—</span>';
	}

	/**
	 * Filter dropdown on the Posts screen.
	 *
	 * @param string $post_type Post type.
	 * @param string $which     Position.
	 * @return void
	 */
	public function posts_filter_dropdown( $post_type, $which = 'top' ) {
		if ( 'post' !== $post_type || 'top' !== $which || ! Settings::get( 'labels', 'admin_column', true ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$selected = isset( $_GET[ self::TAXONOMY ] ) ? sanitize_title( wp_unslash( $_GET[ self::TAXONOMY ] ) ) : '';
		wp_dropdown_categories(
			array(
				'taxonomy'        => self::TAXONOMY,
				'name'            => self::TAXONOMY,
				'value_field'     => 'slug',
				'selected'        => $selected,
				'show_option_all' => __( 'All labels', 'advercio-news-core' ),
				'hide_empty'      => false,
				'hide_if_empty'   => true,
			)
		);
	}
}
