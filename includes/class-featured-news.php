<?php
/**
 * Featured news manager.
 *
 * Featured state lives in post meta on the article itself:
 * - _advercio_featured        'active' | 'disabled' (absent = not featured)
 * - _advercio_featured_order  int, lower first
 * - _advercio_featured_expiry int UTC timestamp, 0 = never
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Featured news data model and admin actions.
 */
class Featured_News {

	/**
	 * Admin page slug.
	 */
	const PAGE = 'advercio-news-featured';

	/**
	 * Meta keys.
	 */
	const META_STATUS = '_advercio_featured';
	const META_ORDER  = '_advercio_featured_order';
	const META_EXPIRY = '_advercio_featured_expiry';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_meta' ), 6 );
		add_action( 'admin_post_advercio_featured_add', array( $this, 'handle_add' ) );
		add_action( 'admin_post_advercio_featured_update', array( $this, 'handle_update' ) );
		add_action( 'admin_post_advercio_featured_remove', array( $this, 'handle_remove' ) );
		add_action( 'admin_post_advercio_featured_toggle', array( $this, 'handle_toggle' ) );
	}

	/**
	 * Register meta for REST visibility (read-only for non-editors via auth callback).
	 *
	 * @return void
	 */
	public function register_meta() {
		$auth = static function () {
			return current_user_can( Plugin::editor_capability() );
		};
		register_post_meta(
			'post',
			self::META_STATUS,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => static function ( $value ) {
					return in_array( $value, array( 'active', 'disabled' ), true ) ? $value : '';
				},
			)
		);
		register_post_meta(
			'post',
			self::META_EXPIRY,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'auth_callback'     => $auth,
				'sanitize_callback' => 'absint',
			)
		);
	}

	/**
	 * Featured status of a post.
	 *
	 * @param int $post_id Post id.
	 * @return string 'active', 'disabled' or '' (not featured).
	 */
	public static function status( $post_id ) {
		$status = (string) get_post_meta( (int) $post_id, self::META_STATUS, true );
		return in_array( $status, array( 'active', 'disabled' ), true ) ? $status : '';
	}

	/**
	 * Whether a featured entry is visible at a given time.
	 *
	 * @param string $status Status.
	 * @param int    $expiry Expiry timestamp (0 = never).
	 * @param int    $now    Current timestamp.
	 * @return bool
	 */
	public static function is_visible( $status, $expiry, $now ) {
		return 'active' === $status && ( 0 === (int) $expiry || (int) $expiry > $now );
	}

	/**
	 * Add a post to the featured list (at the end).
	 *
	 * @param int $post_id Post id.
	 * @param int $expiry  Expiry timestamp (null = default from settings).
	 * @return bool
	 */
	public static function add( $post_id, $expiry = null ) {
		$post_id = (int) $post_id;
		if ( 'post' !== get_post_type( $post_id ) ) {
			return false;
		}
		if ( null === $expiry ) {
			$days   = (int) Settings::get( 'featured', 'default_expiry_days', 0 );
			$expiry = $days > 0 ? time() + $days * DAY_IN_SECONDS : 0;
		}
		if ( '' === self::status( $post_id ) ) {
			update_post_meta( $post_id, self::META_ORDER, self::next_order() );
		}
		update_post_meta( $post_id, self::META_STATUS, 'active' );
		update_post_meta( $post_id, self::META_EXPIRY, max( 0, (int) $expiry ) );
		self::flush_cache();
		return true;
	}

	/**
	 * Remove a post from the featured list.
	 *
	 * @param int $post_id Post id.
	 * @return void
	 */
	public static function remove( $post_id ) {
		delete_post_meta( (int) $post_id, self::META_STATUS );
		delete_post_meta( (int) $post_id, self::META_ORDER );
		delete_post_meta( (int) $post_id, self::META_EXPIRY );
		self::flush_cache();
	}

	/**
	 * Enable or disable a featured entry without losing its position.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $enabled State.
	 * @return bool
	 */
	public static function set_enabled( $post_id, $enabled ) {
		if ( '' === self::status( $post_id ) ) {
			return false;
		}
		update_post_meta( (int) $post_id, self::META_STATUS, $enabled ? 'active' : 'disabled' );
		self::flush_cache();
		return true;
	}

	/**
	 * Save order for the given post ids.
	 *
	 * @param int[] $ids Post ids in display order.
	 * @return int Updated count.
	 */
	public static function reorder( array $ids ) {
		$updated = 0;
		foreach ( array_values( array_unique( array_map( 'absint', $ids ) ) ) as $position => $id ) {
			if ( $id && '' !== self::status( $id ) ) {
				update_post_meta( $id, self::META_ORDER, $position );
				++$updated;
			}
		}
		self::flush_cache();
		return $updated;
	}

	/**
	 * Next order position.
	 *
	 * @return int
	 */
	private static function next_order() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$max = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s",
				self::META_ORDER
			)
		);
		return null === $max ? 0 : (int) $max + 1;
	}

	/**
	 * Invalidate front-end caches.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		wp_cache_set( 'advercio_featured_last_changed', microtime(), 'advercio_news_core' );
		do_action( 'advercio_news_core_featured_changed' );
	}

	/**
	 * Every post on the featured list (admin view), ordered.
	 *
	 * @return \WP_Post[]
	 */
	public static function all_posts() {
		$query = new \WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page'      => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded editorial list (admin).
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'          => array(
					'status' => array(
						'key'     => self::META_STATUS,
						'value'   => array( 'active', 'disabled' ),
						'compare' => 'IN',
					),
					'order'  => array(
						'key'  => self::META_ORDER,
						'type' => 'NUMERIC',
					),
				),
				'orderby'             => array(
					'order' => 'ASC',
					'date'  => 'DESC',
				),
			)
		);
		return $query->posts;
	}

	/**
	 * Published, enabled, unexpired featured posts for display.
	 *
	 * @param int $limit       Max posts (0 = setting).
	 * @param int $category_id Optional category filter.
	 * @return \WP_Post[]
	 */
	public static function get_posts( $limit = 0, $category_id = 0 ) {
		$limit = $limit > 0 ? (int) $limit : (int) Settings::get( 'featured', 'max_items', 6 );
		$args  = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'          => array(
				'relation' => 'AND',
				'status'   => array(
					'key'   => self::META_STATUS,
					'value' => 'active',
				),
				'order'    => array(
					'key'  => self::META_ORDER,
					'type' => 'NUMERIC',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => self::META_EXPIRY,
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => self::META_EXPIRY,
						'value' => 0,
						'type'  => 'NUMERIC',
					),
					array(
						'key'     => self::META_EXPIRY,
						'value'   => time(),
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			),
			'orderby'             => array(
				'order' => 'ASC',
				'date'  => 'DESC',
			),
		);
		if ( $category_id ) {
			$args['cat'] = (int) $category_id;
		}
		$query = new \WP_Query( $args );
		return $query->posts;
	}

	/**
	 * Count of visible featured posts.
	 *
	 * @return int
	 */
	public static function count_visible() {
		return count( self::get_posts( 200 ) );
	}

	/**
	 * Guard admin actions.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private function guard( $action ) {
		if ( ! current_user_can( Plugin::editor_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to manage featured news.', 'advercio-news-core' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Redirect back to the manager.
	 *
	 * @param string $notice Notice code.
	 * @return void
	 */
	private function redirect( $notice ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'            => self::PAGE,
					'advercio_notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	// phpcs:disable WordPress.Security.NonceVerification -- Every handler calls $this->guard() (capability + check_admin_referer) before acting on input.
	/**
	 * Add selected posts.
	 *
	 * @return void
	 */
	public function handle_add() {
		$this->guard( 'advercio_featured_add' );
		$ids   = isset( $_POST['post_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['post_ids'] ) ) : array();
		$added = 0;
		foreach ( array_filter( $ids ) as $id ) {
			if ( current_user_can( 'edit_post', $id ) && self::add( $id ) ) {
				++$added;
			}
		}
		$this->redirect( $added ? 'featured_added' : 'nothing_selected' );
	}

	/**
	 * Update expiry dates (bulk form).
	 *
	 * @return void
	 */
	public function handle_update() {
		$this->guard( 'advercio_featured_update' );
		$expiries = isset( $_POST['expiry'] ) && is_array( $_POST['expiry'] ) ? wp_unslash( $_POST['expiry'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Parsed per item below.
		foreach ( $expiries as $post_id => $value ) {
			$post_id = absint( $post_id );
			if ( ! $post_id || '' === self::status( $post_id ) ) {
				continue;
			}
			$timestamp = Breaking_News::parse_local_datetime( is_string( $value ) ? sanitize_text_field( $value ) : '' );
			update_post_meta( $post_id, self::META_EXPIRY, $timestamp );
		}
		$order = isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
		if ( '' !== $order ) {
			self::reorder( array_map( 'absint', explode( ',', $order ) ) );
		}
		self::flush_cache();
		$this->redirect( 'updated' );
	}

	/**
	 * Remove a post from the list.
	 *
	 * @return void
	 */
	public function handle_remove() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$this->guard( 'advercio_featured_remove_' . $id );
		self::remove( $id );
		$this->redirect( 'featured_removed' );
	}

	/**
	 * Enable/disable an entry.
	 *
	 * @return void
	 */
	public function handle_toggle() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$this->guard( 'advercio_featured_toggle_' . $id );
		$enabled = isset( $_GET['enabled'] ) && '1' === $_GET['enabled'];
		$this->redirect( self::set_enabled( $id, $enabled ) ? ( $enabled ? 'enabled' : 'disabled' ) : 'error' );
	}
	// phpcs:enable WordPress.Security.NonceVerification

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( Plugin::editor_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to manage featured news.', 'advercio-news-core' ), 403 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search.
		$search  = isset( $_GET['advercio_search'] ) ? sanitize_text_field( wp_unslash( $_GET['advercio_search'] ) ) : '';
		$results = array();
		if ( '' !== $search ) {
			$results = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => array( 'publish', 'future' ),
					's'              => $search,
					'posts_per_page' => 20,
					'no_found_rows'  => true,
				)
			);
		}
		$featured = self::all_posts();
		$now      = time();
		include ADVERCIO_NEWS_CORE_PATH . 'admin/views/featured.php';
	}
}
