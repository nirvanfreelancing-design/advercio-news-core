<?php
/**
 * Breaking news manager.
 *
 * Headlines are stored as a private custom post type (advercio_breaking) so they
 * benefit from native WordPress storage, revisions-free CRUD and export.
 * Priority = menu_order (lower is shown first).
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Breaking news data model and admin actions.
 */
class Breaking_News {

	/**
	 * Post type slug.
	 */
	const POST_TYPE = 'advercio_breaking';

	/**
	 * Admin page slug.
	 */
	const PAGE = 'advercio-news-breaking';

	/**
	 * Cache key for enabled items.
	 */
	const CACHE_KEY = 'advercio_news_core_breaking_items';

	/**
	 * Meta keys.
	 */
	const META_URL     = '_advercio_bn_url';
	const META_POST    = '_advercio_bn_post_id';
	const META_START   = '_advercio_bn_start';
	const META_END     = '_advercio_bn_end';
	const META_ENABLED = '_advercio_bn_enabled';
	const META_SOURCE  = '_advercio_bn_source_post'; // Set when created from an article's "Breaking" checkbox.

	/**
	 * Maximum headline length.
	 */
	const MAX_HEADLINE = 250;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
		add_action( 'admin_post_advercio_bn_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_advercio_bn_delete', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_advercio_bn_toggle', array( $this, 'handle_toggle' ) );
		add_action( 'before_delete_post', array( $this, 'on_post_deleted' ) );
		add_action( 'transition_post_status', array( $this, 'on_status_change' ), 10, 3 );
	}

	/**
	 * Register the private post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Breaking News', 'advercio-news-core' ),
					'singular_name' => __( 'Breaking News Item', 'advercio-news-core' ),
				),
				'public'              => false,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
				'can_export'          => true,
			)
		);
	}

	/**
	 * Clear cached items.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
		do_action( 'advercio_news_core_breaking_changed' );
	}

	/**
	 * Convert a stored post into an item array.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	public static function to_item( $post ) {
		$linked = (int) get_post_meta( $post->ID, self::META_POST, true );
		$url    = (string) get_post_meta( $post->ID, self::META_URL, true );
		return array(
			'id'          => (int) $post->ID,
			'headline'    => (string) $post->post_title,
			'post_id'     => $linked,
			'url'         => $url,
			'start'       => (int) get_post_meta( $post->ID, self::META_START, true ),
			'end'         => (int) get_post_meta( $post->ID, self::META_END, true ),
			'enabled'     => '1' === (string) get_post_meta( $post->ID, self::META_ENABLED, true ),
			'priority'    => (int) $post->menu_order,
			'source_post' => (int) get_post_meta( $post->ID, self::META_SOURCE, true ),
			'modified'    => (string) $post->post_modified_gmt,
		);
	}

	/**
	 * Resolve the link for an item: linked post permalink wins, else external URL.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string Empty string when the item has no link.
	 */
	public static function resolve_url( array $item ) {
		if ( ! empty( $item['post_id'] ) && 'publish' === get_post_status( (int) $item['post_id'] ) ) {
			$link = get_permalink( (int) $item['post_id'] );
			return $link ? $link : '';
		}
		return ! empty( $item['url'] ) ? (string) $item['url'] : '';
	}

	/**
	 * Schedule status of an item at a given time.
	 *
	 * @param array<string, mixed> $item Item.
	 * @param int                  $now  Unix timestamp.
	 * @return string active|scheduled|expired|disabled
	 */
	public static function status( array $item, $now ) {
		if ( empty( $item['enabled'] ) ) {
			return 'disabled';
		}
		if ( ! empty( $item['start'] ) && (int) $item['start'] > $now ) {
			return 'scheduled';
		}
		if ( ! empty( $item['end'] ) && (int) $item['end'] < $now ) {
			return 'expired';
		}
		return 'active';
	}

	/**
	 * All items for the admin list (ordered by priority).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all_items() {
		$posts = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded editorial list (admin).
				'orderby'          => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		return array_map( array( __CLASS__, 'to_item' ), $posts );
	}

	/**
	 * Enabled items (cached), regardless of schedule.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function enabled_items() {
		$items = get_transient( self::CACHE_KEY );
		if ( is_array( $items ) ) {
			return $items;
		}
		$items = array_values(
			array_filter(
				self::all_items(),
				static function ( $item ) {
					return $item['enabled'];
				}
			)
		);
		foreach ( $items as &$item ) {
			$item['link'] = self::resolve_url( $item );
		}
		unset( $item );
		set_transient( self::CACHE_KEY, $items, HOUR_IN_SECONDS );
		return $items;
	}

	/**
	 * Items to show right now.
	 *
	 * @param int $limit Maximum items (0 = setting).
	 * @return array<int, array<string, mixed>>
	 */
	public static function active_items( $limit = 0 ) {
		$limit = $limit > 0 ? (int) $limit : (int) Settings::get( 'breaking', 'max_items', 10 );
		$now   = time();
		$out   = array();
		foreach ( self::enabled_items() as $item ) {
			if ( 'active' === self::status( $item, $now ) ) {
				$out[] = $item;
				if ( count( $out ) >= $limit ) {
					break;
				}
			}
		}
		/**
		 * Filters the breaking news items about to be displayed.
		 *
		 * @param array $out   Items.
		 * @param int   $limit Limit.
		 */
		return (array) apply_filters( 'advercio_news_core_breaking_items', $out, $limit );
	}

	/**
	 * Counts for the dashboard.
	 *
	 * @return array{total: int, active: int, scheduled: int}
	 */
	public static function counts() {
		$now    = time();
		$counts = array(
			'total'     => 0,
			'active'    => 0,
			'scheduled' => 0,
		);
		foreach ( self::all_items() as $item ) {
			++$counts['total'];
			$status = self::status( $item, $now );
			if ( isset( $counts[ $status ] ) ) {
				++$counts[ $status ];
			}
		}
		return $counts;
	}

	/**
	 * Validate and normalise item data.
	 *
	 * @param array<string, mixed> $data Raw data (already unslashed).
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function sanitize_item( array $data ) {
		$headline = isset( $data['headline'] ) && is_scalar( $data['headline'] ) ? sanitize_text_field( (string) $data['headline'] ) : '';
		$headline = function_exists( 'mb_substr' ) ? mb_substr( $headline, 0, self::MAX_HEADLINE ) : substr( $headline, 0, self::MAX_HEADLINE );
		if ( '' === $headline ) {
			return new \WP_Error( 'advercio_bn_headline', __( 'Please enter a headline.', 'advercio-news-core' ) );
		}

		$post_id = isset( $data['post_id'] ) ? absint( $data['post_id'] ) : 0;
		if ( $post_id && 'post' !== get_post_type( $post_id ) ) {
			return new \WP_Error( 'advercio_bn_post', __( 'The linked article does not exist.', 'advercio-news-core' ) );
		}

		$url = '';
		if ( ! empty( $data['url'] ) && is_string( $data['url'] ) ) {
			$url = esc_url_raw( trim( $data['url'] ), array( 'http', 'https' ) );
			if ( '' === $url ) {
				return new \WP_Error( 'advercio_bn_url', __( 'The external URL is not valid. Use an http:// or https:// address.', 'advercio-news-core' ) );
			}
		}

		$start = isset( $data['start'] ) ? self::parse_local_datetime( $data['start'] ) : 0;
		$end   = isset( $data['end'] ) ? self::parse_local_datetime( $data['end'] ) : 0;
		if ( $start && $end && $end <= $start ) {
			return new \WP_Error( 'advercio_bn_dates', __( 'The end date must be after the start date.', 'advercio-news-core' ) );
		}

		return array(
			'headline' => $headline,
			'post_id'  => $post_id,
			'url'      => $url,
			'start'    => $start,
			'end'      => $end,
			'enabled'  => ! empty( $data['enabled'] ),
			'priority' => isset( $data['priority'] ) ? max( 0, min( 9999, (int) $data['priority'] ) ) : 0,
		);
	}

	/**
	 * Parse a "Y-m-d\TH:i" value in the site timezone into a UTC timestamp.
	 *
	 * @param mixed $value Raw value.
	 * @return int 0 when empty/invalid.
	 */
	public static function parse_local_datetime( $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return 0;
		}
		$date = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', trim( $value ), wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	/**
	 * Format a UTC timestamp for a datetime-local input in the site timezone.
	 *
	 * @param int $timestamp Timestamp.
	 * @return string
	 */
	public static function format_local_datetime( $timestamp ) {
		if ( ! $timestamp ) {
			return '';
		}
		return wp_date( 'Y-m-d\TH:i', (int) $timestamp );
	}

	/**
	 * Create or update an item.
	 *
	 * @param array<string, mixed> $item Sanitized item.
	 * @param int                  $id   Existing id (0 = create).
	 * @return int|\WP_Error Item id.
	 */
	public static function save_item( array $item, $id = 0 ) {
		$postarr = array(
			'post_type'   => self::POST_TYPE,
			'post_status' => 'publish',
			'post_title'  => $item['headline'],
			'menu_order'  => (int) $item['priority'],
		);
		if ( $id ) {
			if ( self::POST_TYPE !== get_post_type( $id ) ) {
				return new \WP_Error( 'advercio_bn_missing', __( 'Breaking news item not found.', 'advercio-news-core' ) );
			}
			$postarr['ID'] = (int) $id;
			$result        = wp_update_post( wp_slash( $postarr ), true );
		} else {
			$result = wp_insert_post( wp_slash( $postarr ), true );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$id = (int) $result;
		update_post_meta( $id, self::META_POST, (int) $item['post_id'] );
		update_post_meta( $id, self::META_URL, (string) $item['url'] );
		update_post_meta( $id, self::META_START, (int) $item['start'] );
		update_post_meta( $id, self::META_END, (int) $item['end'] );
		update_post_meta( $id, self::META_ENABLED, $item['enabled'] ? '1' : '0' );
		self::flush_cache();
		return $id;
	}

	/**
	 * Delete an item permanently.
	 *
	 * @param int $id Item id.
	 * @return bool
	 */
	public static function delete_item( $id ) {
		if ( self::POST_TYPE !== get_post_type( $id ) ) {
			return false;
		}
		$source = (int) get_post_meta( $id, self::META_SOURCE, true );
		$result = (bool) wp_delete_post( (int) $id, true );
		if ( $source ) {
			update_post_meta( $source, '_advercio_breaking', 0 );
		}
		self::flush_cache();
		return $result;
	}

	/**
	 * Enable or disable an item.
	 *
	 * @param int  $id      Item id.
	 * @param bool $enabled State.
	 * @return bool
	 */
	public static function set_enabled( $id, $enabled ) {
		if ( self::POST_TYPE !== get_post_type( $id ) ) {
			return false;
		}
		update_post_meta( (int) $id, self::META_ENABLED, $enabled ? '1' : '0' );
		$source = (int) get_post_meta( $id, self::META_SOURCE, true );
		if ( $source ) {
			update_post_meta( $source, '_advercio_breaking', $enabled ? 1 : 0 );
		}
		self::flush_cache();
		return true;
	}

	/**
	 * Save a new order. Ids are assigned menu_order 0..n in the given order.
	 *
	 * @param int[] $ids Item ids in display order.
	 * @return int Number of items updated.
	 */
	public static function reorder( array $ids ) {
		global $wpdb;
		$updated = 0;
		foreach ( array_values( array_unique( array_map( 'absint', $ids ) ) ) as $position => $id ) {
			if ( $id && self::POST_TYPE === get_post_type( $id ) ) {
				// Direct update avoids firing full save_post cycles for each row.
				$wpdb->update( $wpdb->posts, array( 'menu_order' => $position ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $id );
				++$updated;
			}
		}
		self::flush_cache();
		return $updated;
	}

	/**
	 * Find the item created from an article's "Breaking" checkbox.
	 *
	 * @param int $post_id Article id.
	 * @return int Item id or 0.
	 */
	public static function find_by_source( $post_id ) {
		$ids = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_key'         => self::META_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => (string) (int) $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Sync the article's "Breaking news" checkbox with a ticker item.
	 *
	 * @param int  $post_id  Article id.
	 * @param bool $breaking Checkbox state.
	 * @return void
	 */
	public static function sync_from_post( $post_id, $breaking ) {
		$existing = self::find_by_source( $post_id );
		if ( $breaking ) {
			if ( $existing ) {
				self::set_enabled( $existing, true );
				return;
			}
			$id = self::save_item(
				array(
					'headline' => get_the_title( $post_id ),
					'post_id'  => (int) $post_id,
					'url'      => '',
					'start'    => 0,
					'end'      => 0,
					'enabled'  => true,
					'priority' => 0,
				)
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, self::META_SOURCE, (int) $post_id );
			}
		} elseif ( $existing ) {
			self::set_enabled( $existing, false );
		}
	}

	/**
	 * Remove stale links when a linked article is deleted.
	 *
	 * @param int $post_id Deleted post id.
	 * @return void
	 */
	public function on_post_deleted( $post_id ) {
		if ( 'post' !== get_post_type( $post_id ) ) {
			return;
		}
		$source_item = self::find_by_source( $post_id );
		if ( $source_item ) {
			wp_delete_post( $source_item, true );
		}
		self::flush_cache();
	}

	/**
	 * Linked permalinks may change when an article changes status.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 * @return void
	 */
	public function on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && 'post' === $post->post_type ) {
			self::flush_cache();
		}
	}

	/**
	 * Redirect back to the manager with a notice code.
	 *
	 * @param string               $notice Notice code.
	 * @param array<string, mixed> $args   Extra query args.
	 * @return void
	 */
	private function redirect( $notice, array $args = array() ) {
		$url = add_query_arg(
			array_merge(
				array(
					'page'            => self::PAGE,
					'advercio_notice' => $notice,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Abort unless the current user may manage breaking news and the nonce is valid.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private function guard( $action ) {
		if ( ! current_user_can( Plugin::editor_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to manage breaking news.', 'advercio-news-core' ), 403 );
		}
		check_admin_referer( $action );
	}

	// phpcs:disable WordPress.Security.NonceVerification -- Every handler calls $this->guard() (capability + check_admin_referer) before acting on input.
	/**
	 * Handle create/update.
	 *
	 * @return void
	 */
	public function handle_save() {
		$this->guard( 'advercio_bn_save' );
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$data = array();
		foreach ( array( 'headline', 'post_id', 'url', 'start', 'end', 'enabled', 'priority' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				// Each value is validated/sanitized in sanitize_item().
				$data[ $key ] = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			}
		}
		$item = self::sanitize_item( $data );
		if ( is_wp_error( $item ) ) {
			set_transient( 'advercio_bn_error_' . get_current_user_id(), $item->get_error_message(), 60 );
			$this->redirect(
				'error',
				$id ? array(
					'action' => 'edit',
					'id'     => $id,
				) : array( 'action' => 'new' )
			);
		}
		if ( ! isset( $_POST['priority'] ) || '' === $_POST['priority'] ) {
			$existing         = $id ? get_post( $id ) : null;
			$item['priority'] = $existing ? (int) $existing->menu_order : count( self::all_items() );
		}
		$result = self::save_item( $item, $id );
		if ( is_wp_error( $result ) ) {
			set_transient( 'advercio_bn_error_' . get_current_user_id(), $result->get_error_message(), 60 );
			$this->redirect( 'error' );
		}
		$this->redirect( $id ? 'updated' : 'created' );
	}

	/**
	 * Handle delete.
	 *
	 * @return void
	 */
	public function handle_delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$this->guard( 'advercio_bn_delete_' . $id );
		$this->redirect( self::delete_item( $id ) ? 'deleted' : 'error' );
	}

	/**
	 * Handle enable/disable.
	 *
	 * @return void
	 */
	public function handle_toggle() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$this->guard( 'advercio_bn_toggle_' . $id );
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
			wp_die( esc_html__( 'You are not allowed to manage breaking news.', 'advercio-news-core' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view state.
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		// phpcs:enable
		$error = get_transient( 'advercio_bn_error_' . get_current_user_id() );
		if ( $error ) {
			delete_transient( 'advercio_bn_error_' . get_current_user_id() );
		}

		if ( 'new' === $action || ( 'edit' === $action && $id ) ) {
			$item = null;
			if ( $id ) {
				$post = get_post( $id );
				if ( ! $post || self::POST_TYPE !== $post->post_type ) {
					wp_die( esc_html__( 'Breaking news item not found.', 'advercio-news-core' ), 404 );
				}
				$item = self::to_item( $post );
			}
			include ADVERCIO_NEWS_CORE_PATH . 'admin/views/breaking-form.php';
			return;
		}

		$items = self::all_items();
		$now   = time();
		include ADVERCIO_NEWS_CORE_PATH . 'admin/views/breaking-list.php';
	}
}
