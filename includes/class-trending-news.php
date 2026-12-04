<?php
/**
 * Article view tracking and trending rankings.
 *
 * Storage:
 * - {prefix}advercio_views_daily  (post_id, view_date) => views   — rankings by period
 * - {prefix}advercio_views_total  post_id => views                 — all-time totals
 * Each counted view costs two single-row upserts on primary keys.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * View tracking and rankings.
 */
class Trending_News {

	/**
	 * Admin page slug.
	 */
	const PAGE = 'advercio-news-trending';

	/**
	 * Supported periods => days (0 = all time, 1 = today).
	 */
	const PERIODS = array(
		'day'   => 1,
		'week'  => 7,
		'month' => 30,
		'all'   => 0,
	);

	/**
	 * Cache group / version key.
	 */
	const CACHE_GROUP = 'advercio_news_core';

	/**
	 * Result codes of track().
	 */
	const RESULT_COUNTED   = 'counted';
	const RESULT_DUPLICATE = 'duplicate';
	const RESULT_LIMITED   = 'rate_limited';
	const RESULT_EXCLUDED  = 'excluded';
	const RESULT_INVALID   = 'invalid';
	const RESULT_DISABLED  = 'disabled';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_tracker' ) );
		add_action( 'deleted_post', array( $this, 'delete_post_views' ) );
	}

	/**
	 * Enqueue the tracking beacon on single articles.
	 *
	 * Tracking happens client-side through the REST API so it keeps working
	 * behind full-page caches.
	 *
	 * @return void
	 */
	public function enqueue_tracker() {
		if ( ! Settings::get( 'trending', 'enabled', true ) || ! is_singular( 'post' ) || is_preview() ) {
			return;
		}
		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return;
		}
		if ( Settings::get( 'trending', 'exclude_editors', true ) && current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		wp_enqueue_script( 'advercio-news-core-views', ADVERCIO_NEWS_CORE_URL . 'assets/js/views.js', array(), ADVERCIO_NEWS_CORE_VERSION, true );
		wp_localize_script(
			'advercio-news-core-views',
			'advercioNewsCoreViews',
			array(
				'endpoint' => esc_url_raw( rest_url( Rest_Api::NAMESPACE_V1 . '/views/' . $post_id ) ),
				'postId'   => $post_id,
				'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'window'   => (int) Settings::get( 'trending', 'dedupe_minutes', 30 ) * 60,
			)
		);
		if ( function_exists( 'wp_script_add_data' ) ) {
			wp_script_add_data( 'advercio-news-core-views', 'strategy', 'defer' );
		}
	}

	/**
	 * Whether a user agent looks like a bot.
	 *
	 * @param string $user_agent User agent.
	 * @return bool
	 */
	public static function is_bot( $user_agent ) {
		if ( '' === trim( (string) $user_agent ) ) {
			return true;
		}
		$pattern = '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|embedly|quora link|whatsapp|telegrambot|preview|curl|wget|python-requests|httpclient|headless|lighthouse|pingdom|uptime|monitor/i';
		/**
		 * Filters the regular expression used to detect bots.
		 *
		 * @param string $pattern PCRE pattern.
		 */
		$pattern = (string) apply_filters( 'advercio_news_core_bot_pattern', $pattern );
		return (bool) preg_match( $pattern, (string) $user_agent );
	}

	/**
	 * Client IP. Uses REMOTE_ADDR only by default because forwarding headers can be spoofed.
	 * Sites behind a trusted proxy/CDN can use the advercio_news_core_client_ip filter.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Filters the detected client IP (e.g. to read CF-Connecting-IP behind Cloudflare).
		 *
		 * @param string $ip IP address.
		 */
		$ip = (string) apply_filters( 'advercio_news_core_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Validate, de-duplicate, rate-limit and record a view.
	 *
	 * @param int $post_id Post id.
	 * @return string One of the RESULT_* constants.
	 */
	public static function track( $post_id ) {
		if ( ! Settings::get( 'trending', 'enabled', true ) ) {
			return self::RESULT_DISABLED;
		}
		$post_id = (int) $post_id;
		$post    = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return self::RESULT_INVALID;
		}

		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( Settings::get( 'trending', 'exclude_bots', true ) && self::is_bot( $user_agent ) ) {
			return self::RESULT_EXCLUDED;
		}
		if ( Settings::get( 'trending', 'exclude_editors', true ) && current_user_can( 'edit_post', $post_id ) ) {
			return self::RESULT_EXCLUDED;
		}

		$fingerprint = View_Limiter::fingerprint(
			self::client_ip(),
			$user_agent,
			get_current_user_id(),
			wp_salt( 'nonce' ),
			gmdate( 'Y-m-d' )
		);

		$window = (int) Settings::get( 'trending', 'dedupe_minutes', 30 ) * MINUTE_IN_SECONDS;
		if ( ! View_Limiter::first_seen( 'd' . md5( $fingerprint . '|' . $post_id ), $window ) ) {
			return self::RESULT_DUPLICATE;
		}

		$limit = (int) Settings::get( 'trending', 'rate_limit', 60 );
		if ( ! View_Limiter::within_limit( 'r' . $fingerprint, $limit, HOUR_IN_SECONDS ) ) {
			return self::RESULT_LIMITED;
		}

		self::record( $post_id );
		return self::RESULT_COUNTED;
	}

	/**
	 * Persist one view (two primary-key upserts).
	 *
	 * @param int    $post_id Post id.
	 * @param string $date    Optional Y-m-d in site timezone.
	 * @return bool
	 */
	public static function record( $post_id, $date = '' ) {
		global $wpdb;
		$date  = '' !== $date ? $date : current_time( 'Y-m-d' );
		$daily = Installer::views_daily_table();
		$total = Installer::views_total_table();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are internal constants.
		$ok1 = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$daily} (post_id, view_date, views) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1",
				$post_id,
				$date
			)
		);
		$ok2 = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$total} (post_id, views, last_viewed) VALUES (%d, 1, %s) ON DUPLICATE KEY UPDATE views = views + 1, last_viewed = VALUES(last_viewed)",
				$post_id,
				current_time( 'mysql', true )
			)
		);
		// phpcs:enable

		/**
		 * Fires after a view was recorded.
		 *
		 * @param int $post_id Post id.
		 */
		do_action( 'advercio_news_core_view_recorded', $post_id );
		return false !== $ok1 && false !== $ok2;
	}

	/**
	 * First day (Y-m-d, site timezone) included in a period.
	 *
	 * @param string $period Period key.
	 * @param int    $now    Timestamp.
	 * @return string Empty string for all time.
	 */
	public static function period_start( $period, $now ) {
		$days = isset( self::PERIODS[ $period ] ) ? self::PERIODS[ $period ] : 7;
		if ( 0 === $days ) {
			return '';
		}
		$date = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() );
		return $date->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' );
	}

	/**
	 * Normalise a period key.
	 *
	 * @param mixed $period Raw period.
	 * @return string
	 */
	public static function sanitize_period( $period ) {
		$period = is_string( $period ) ? sanitize_key( $period ) : '';
		return isset( self::PERIODS[ $period ] ) ? $period : (string) Settings::get( 'trending', 'default_period', 'week' );
	}

	/**
	 * Cache version, bumped by maintenance actions.
	 *
	 * @return string
	 */
	private static function cache_version() {
		$version = get_option( 'advercio_news_core_views_cache_v', '1' );
		return (string) $version;
	}

	/**
	 * Invalidate all ranking caches.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		update_option( 'advercio_news_core_views_cache_v', (string) time(), false );
	}

	/**
	 * Top post ids with view counts for a period.
	 *
	 * @param string $period Period key.
	 * @param int    $limit  Max rows.
	 * @return array<int, int> post_id => views
	 */
	public static function top_ids( $period, $limit ) {
		global $wpdb;
		$period = self::sanitize_period( $period );
		$limit  = max( 1, min( 100, (int) $limit ) );
		$key    = 'advnc_top_' . md5( $period . '|' . $limit . '|' . self::cache_version() . '|' . current_time( 'Y-m-d' ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table names.
		if ( 'all' === $period ) {
			$table = Installer::views_total_table();
			$rows  = $wpdb->get_results(
				$wpdb->prepare( "SELECT post_id, views FROM {$table} ORDER BY views DESC LIMIT %d", $limit ),
				ARRAY_A
			);
		} else {
			$table = Installer::views_daily_table();
			$rows  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, SUM(views) AS views FROM {$table} WHERE view_date >= %s GROUP BY post_id ORDER BY views DESC LIMIT %d",
					self::period_start( $period, time() ),
					$limit
				),
				ARRAY_A
			);
		}
		// phpcs:enable

		$result = array();
		foreach ( (array) $rows as $row ) {
			$result[ (int) $row['post_id'] ] = (int) $row['views'];
		}
		set_transient( $key, $result, (int) Settings::get( 'trending', 'cache_minutes', 10 ) * MINUTE_IN_SECONDS );
		return $result;
	}

	/**
	 * Trending published posts, optionally limited to a category.
	 *
	 * Over-fetches ids so unpublished or filtered-out posts do not leave gaps.
	 *
	 * @param string $period      Period key.
	 * @param int    $limit       Number of posts.
	 * @param int    $category_id Category filter (0 = all).
	 * @return array<int, array{post: \WP_Post, views: int}>
	 */
	public static function get_trending( $period, $limit = 5, $category_id = 0 ) {
		$limit  = max( 1, min( 50, (int) $limit ) );
		$counts = self::top_ids( $period, $category_id ? 100 : min( 100, $limit * 3 ) );
		if ( empty( $counts ) ) {
			return array();
		}
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'post__in'            => array_keys( $counts ),
			'orderby'             => 'post__in',
			'posts_per_page'      => $limit,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);
		if ( $category_id ) {
			$args['cat'] = (int) $category_id;
		}
		$query = new \WP_Query( $args );
		$out   = array();
		foreach ( $query->posts as $post ) {
			$out[] = array(
				'post'  => $post,
				'views' => isset( $counts[ $post->ID ] ) ? $counts[ $post->ID ] : 0,
			);
		}
		return $out;
	}

	/**
	 * All-time views for a post.
	 *
	 * @param int $post_id Post id.
	 * @return int
	 */
	public static function get_views( $post_id ) {
		global $wpdb;
		$table = Installer::views_total_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT views FROM {$table} WHERE post_id = %d", (int) $post_id ) );
	}

	/**
	 * Aggregate stats for the dashboard.
	 *
	 * @return array{total: int, today: int, week: int, month: int}
	 */
	public static function stats() {
		global $wpdb;
		$key    = 'advnc_stats_' . md5( self::cache_version() . current_time( 'Y-m-d H' ) . floor( (int) current_time( 'i' ) / 5 ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$daily = Installer::views_daily_table();
		$total = Installer::views_total_table();
		$now   = time();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table names.
		$stats = array(
			'total' => (int) $wpdb->get_var( "SELECT COALESCE(SUM(views),0) FROM {$total}" ),
			'today' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(views),0) FROM {$daily} WHERE view_date >= %s", self::period_start( 'day', $now ) ) ),
			'week'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(views),0) FROM {$daily} WHERE view_date >= %s", self::period_start( 'week', $now ) ) ),
			'month' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(views),0) FROM {$daily} WHERE view_date >= %s", self::period_start( 'month', $now ) ) ),
		);
		// phpcs:enable
		set_transient( $key, $stats, 5 * MINUTE_IN_SECONDS );
		return $stats;
	}

	/**
	 * Daily totals for the last N days (for the dashboard chart).
	 *
	 * @param int $days Days.
	 * @return array<string, int> Y-m-d => views, oldest first, gaps filled with 0.
	 */
	public static function daily_series( $days = 14 ) {
		global $wpdb;
		$days  = max( 1, min( 90, (int) $days ) );
		$start = ( new \DateTimeImmutable( 'now', wp_timezone() ) )->modify( '-' . ( $days - 1 ) . ' days' );
		$table = Installer::views_daily_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT view_date, SUM(views) AS views FROM {$table} WHERE view_date >= %s GROUP BY view_date", $start->format( 'Y-m-d' ) ), ARRAY_A );
		$by_day = array();
		foreach ( (array) $rows as $row ) {
			$by_day[ $row['view_date'] ] = (int) $row['views'];
		}
		$series = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$day            = $start->modify( '+' . $i . ' days' )->format( 'Y-m-d' );
			$series[ $day ] = isset( $by_day[ $day ] ) ? $by_day[ $day ] : 0;
		}
		return $series;
	}

	/**
	 * Delete daily rows older than the retention window, in batches.
	 *
	 * @param int $retention_days Days to keep.
	 * @param int $batch          Rows per batch.
	 * @return int Rows deleted.
	 */
	public static function purge_old( $retention_days, $batch = 5000 ) {
		global $wpdb;
		$cutoff  = ( new \DateTimeImmutable( 'now', wp_timezone() ) )->modify( '-' . max( 1, (int) $retention_days ) . ' days' )->format( 'Y-m-d' );
		$table   = Installer::views_daily_table();
		$deleted = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows     = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE view_date < %s LIMIT %d", $cutoff, $batch ) );
			$deleted += $rows;
		} while ( $rows === $batch && $deleted < 500000 );
		return $deleted;
	}

	/**
	 * Remove all view statistics (maintenance action).
	 *
	 * @return void
	 */
	public static function reset_all() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Internal table names, no user input.
		$wpdb->query( 'TRUNCATE TABLE ' . Installer::views_daily_table() );
		$wpdb->query( 'TRUNCATE TABLE ' . Installer::views_total_table() );
		// phpcs:enable
		self::flush_cache();
	}

	/**
	 * Remove view rows when a post is permanently deleted.
	 *
	 * @param int $post_id Post id.
	 * @return void
	 */
	public function delete_post_views( $post_id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( Installer::views_daily_table(), array( 'post_id' => (int) $post_id ), array( '%d' ) );
		$wpdb->delete( Installer::views_total_table(), array( 'post_id' => (int) $post_id ), array( '%d' ) );
		// phpcs:enable
	}

	/**
	 * Render the trending admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to view statistics.', 'advercio-news-core' ), 403 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$period = self::sanitize_period( isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$category = isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0;
		$rows     = self::get_trending( $period, 25, $category );
		$stats    = self::stats();
		include ADVERCIO_NEWS_CORE_PATH . 'admin/views/trending.php';
	}
}
