<?php
/**
 * Advercio News dashboard.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard screen with real statistics.
 */
class Dashboard {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {}

	/**
	 * Collect dashboard data.
	 *
	 * @param string $period Trending period.
	 * @return array<string, mixed>
	 */
	public static function data( $period ) {
		$counts = wp_count_posts( 'post' );
		return array(
			'published' => isset( $counts->publish ) ? (int) $counts->publish : 0,
			'scheduled' => isset( $counts->future ) ? (int) $counts->future : 0,
			'drafts'    => isset( $counts->draft ) ? (int) $counts->draft : 0,
			'breaking'  => Breaking_News::counts(),
			'featured'  => Featured_News::count_visible(),
			'views'     => Trending_News::stats(),
			'series'    => Trending_News::daily_series( 14 ),
			'trending'  => Trending_News::get_trending( $period, 8 ),
			'recent'    => get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 8,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				)
			),
			'updated'   => get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 8,
					'orderby'        => 'modified',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				)
			),
		);
	}

	/**
	 * Render the dashboard.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'advercio-news-core' ), 403 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$period = Trending_News::sanitize_period( isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '' );
		$data   = self::data( $period );
		include ADVERCIO_NEWS_CORE_PATH . 'admin/views/dashboard.php';
	}
}
