<?php
/**
 * Article metadata: subtitle, reporter, editor, image caption/credit,
 * reading time, editorial priority, featured/breaking status, label, update note.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Registers post meta (REST-enabled) and a meta box that works in both
 * the block editor and the classic editor. The normal editor is not replaced.
 */
class Article_Meta {

	/**
	 * Nonce action / field.
	 */
	const NONCE_ACTION = 'advercio_article_meta_save';
	const NONCE_FIELD  = 'advercio_article_meta_nonce';

	/**
	 * Editorial priority choices: value => label key.
	 */
	const PRIORITIES = array( 0, 1, 2, 3 );

	/**
	 * Text meta fields: meta key => max length.
	 *
	 * @return array<string, array{label: string, max: int, multiline: bool}>
	 */
	public static function text_fields() {
		return array(
			'_advercio_subtitle'      => array(
				'label'     => __( 'Subtitle', 'advercio-news-core' ),
				'max'       => 300,
				'multiline' => true,
			),
			'_advercio_reporter'      => array(
				'label'     => __( 'Reporter name', 'advercio-news-core' ),
				'max'       => 120,
				'multiline' => false,
			),
			'_advercio_editor'        => array(
				'label'     => __( 'Editor name', 'advercio-news-core' ),
				'max'       => 120,
				'multiline' => false,
			),
			'_advercio_image_caption' => array(
				'label'     => __( 'Featured image caption', 'advercio-news-core' ),
				'max'       => 300,
				'multiline' => false,
			),
			'_advercio_image_credit'  => array(
				'label'     => __( 'Featured image credit', 'advercio-news-core' ),
				'max'       => 120,
				'multiline' => false,
			),
			'_advercio_update_note'   => array(
				'label'     => __( 'Article update note', 'advercio-news-core' ),
				'max'       => 500,
				'multiline' => true,
			),
		);
	}

	/**
	 * Translated priority labels.
	 *
	 * @return array<int, string>
	 */
	public static function priority_labels() {
		return array(
			0 => __( 'Normal', 'advercio-news-core' ),
			1 => __( 'High', 'advercio-news-core' ),
			2 => __( 'Very high', 'advercio-news-core' ),
			3 => __( 'Top story', 'advercio-news-core' ),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_meta' ), 6 );
		add_action( 'add_meta_boxes_post', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register meta with WordPress (sanitization + REST exposure).
	 *
	 * @return void
	 */
	public function register_meta() {
		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', (int) $post_id );
		};

		foreach ( self::text_fields() as $key => $field ) {
			$max = $field['max'];
			register_post_meta(
				'post',
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'auth_callback'     => $auth,
					'sanitize_callback' => static function ( $value ) use ( $field, $max ) {
						return self::sanitize_text( $value, $max, $field['multiline'] );
					},
				)
			);
		}

		register_post_meta(
			'post',
			'_advercio_reading_time',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => static function ( $value ) {
					return max( 0, min( 600, absint( $value ) ) );
				},
			)
		);

		register_post_meta(
			'post',
			'_advercio_priority',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => array( __CLASS__, 'sanitize_priority' ),
			)
		);

		register_post_meta(
			'post',
			'_advercio_breaking',
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				// Breaking status changes front-page placement: editors only (same rule as the meta box).
				'auth_callback'     => static function () {
					return current_user_can( Plugin::editor_capability() );
				},
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
	}

	/**
	 * Sanitize a text value with a maximum length.
	 *
	 * @param mixed $value     Raw value.
	 * @param int   $max       Maximum characters.
	 * @param bool  $multiline Keep line breaks.
	 * @return string
	 */
	public static function sanitize_text( $value, $max, $multiline = false ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$clean = $multiline ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
		return function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, $max ) : substr( $clean, 0, $max );
	}

	/**
	 * Sanitize editorial priority (0-3).
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function sanitize_priority( $value ) {
		$value = is_numeric( $value ) ? (int) $value : 0;
		return in_array( $value, self::PRIORITIES, true ) ? $value : 0;
	}

	/**
	 * Estimate reading time in minutes. Works for Devanagari (splits on whitespace,
	 * not str_word_count which ignores non-Latin letters).
	 *
	 * @param string $content          Post content (HTML allowed).
	 * @param int    $words_per_minute Reading speed.
	 * @return int Minutes, minimum 1 for non-empty content.
	 */
	public static function calculate_reading_time( $content, $words_per_minute = 200 ) {
		$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $content ) ) );
		if ( '' === $text ) {
			return 0;
		}
		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$count = is_array( $words ) ? count( $words ) : 0;
		$wpm   = max( 1, (int) $words_per_minute );
		return max( 1, (int) ceil( $count / $wpm ) );
	}

	/**
	 * Reading time for a post (stored value or calculated).
	 *
	 * @param int $post_id Post id.
	 * @return int
	 */
	public static function reading_time( $post_id ) {
		$stored = (int) get_post_meta( (int) $post_id, '_advercio_reading_time', true );
		if ( $stored > 0 ) {
			return $stored;
		}
		$post = get_post( (int) $post_id );
		return $post ? self::calculate_reading_time( $post->post_content, (int) Settings::get( 'meta', 'words_per_minute', 200 ) ) : 0;
	}

	/**
	 * Add the meta box.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		add_meta_box(
			'advercio-article-meta',
			__( 'Advercio Article Details', 'advercio-news-core' ),
			array( $this, 'render_meta_box' ),
			'post',
			'normal',
			'high'
		);
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		$values = array();
		foreach ( array_keys( self::text_fields() ) as $key ) {
			$values[ $key ] = (string) get_post_meta( $post->ID, $key, true );
		}
		$reading_time = (int) get_post_meta( $post->ID, '_advercio_reading_time', true );
		$priority     = self::sanitize_priority( get_post_meta( $post->ID, '_advercio_priority', true ) );
		$featured     = Featured_News::status( $post->ID );
		$breaking     = (bool) get_post_meta( $post->ID, '_advercio_breaking', true );
		$label        = News_Labels::get_post_label( $post->ID );
		$labels       = get_terms(
			array(
				'taxonomy'   => News_Labels::TAXONOMY,
				'hide_empty' => false,
			)
		);
		$fields       = self::text_fields();
		$can_manage   = current_user_can( Plugin::editor_capability() );

		include ADVERCIO_NEWS_CORE_PATH . 'admin/views/meta-box.php';
	}

	/**
	 * Save meta box values.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Text fields.
		foreach ( self::text_fields() as $key => $field ) {
			$name = ltrim( $key, '_' );
			if ( ! isset( $_POST[ $name ] ) ) {
				continue;
			}
			// Sanitized in sanitize_text().
			$raw   = wp_unslash( $_POST[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$value = self::sanitize_text( $raw, $field['max'], $field['multiline'] );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}

		// Reading time: manual value, or auto-calculated when empty.
		$reading = isset( $_POST['advercio_reading_time'] ) ? absint( $_POST['advercio_reading_time'] ) : 0;
		if ( 0 === $reading && Settings::get( 'meta', 'auto_reading_time', true ) ) {
			$reading = self::calculate_reading_time( $post->post_content, (int) Settings::get( 'meta', 'words_per_minute', 200 ) );
			update_post_meta( $post_id, '_advercio_reading_time_auto', 1 );
		} else {
			delete_post_meta( $post_id, '_advercio_reading_time_auto' );
		}
		update_post_meta( $post_id, '_advercio_reading_time', min( 600, $reading ) );

		// Editorial priority.
		$priority = isset( $_POST['advercio_priority'] ) ? self::sanitize_priority( sanitize_text_field( wp_unslash( $_POST['advercio_priority'] ) ) ) : 0;
		update_post_meta( $post_id, '_advercio_priority', $priority );

		// Editorial label (single term, must exist).
		$taxonomy = get_taxonomy( News_Labels::TAXONOMY );
		if ( isset( $_POST['advercio_label'] ) && $taxonomy && current_user_can( $taxonomy->cap->assign_terms ) ) {
			$term_id = absint( $_POST['advercio_label'] );
			if ( $term_id && term_exists( $term_id, News_Labels::TAXONOMY ) ) {
				wp_set_object_terms( $post_id, array( $term_id ), News_Labels::TAXONOMY, false );
			} else {
				wp_set_object_terms( $post_id, array(), News_Labels::TAXONOMY, false );
			}
		}

		// Featured and breaking status: editors only (these change front-page placement).
		if ( current_user_can( Plugin::editor_capability() ) ) {
			$featured = ! empty( $_POST['advercio_featured'] );
			if ( $featured && ! Featured_News::status( $post_id ) ) {
				Featured_News::add( $post_id );
			} elseif ( ! $featured && Featured_News::status( $post_id ) ) {
				Featured_News::remove( $post_id );
			}

			$breaking = ! empty( $_POST['advercio_breaking'] );
			update_post_meta( $post_id, '_advercio_breaking', $breaking ? 1 : 0 );
			Breaking_News::sync_from_post( $post_id, $breaking );
		}
	}
}
