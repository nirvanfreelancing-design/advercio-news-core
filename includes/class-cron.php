<?php
/**
 * Scheduled maintenance.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Daily housekeeping: purge old daily view rows, refresh caches.
 */
class Cron {

	/**
	 * Daily hook name.
	 */
	const DAILY = 'advercio_news_core_daily';

	/**
	 * Hourly hook name (cache refresh for schedule boundaries).
	 */
	const HOURLY = 'advercio_news_core_hourly';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( self::DAILY, array( __CLASS__, 'run_daily' ) );
		add_action( self::HOURLY, array( __CLASS__, 'run_hourly' ) );
	}

	/**
	 * Schedule events if missing.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::DAILY ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY );
		}
		if ( ! wp_next_scheduled( self::HOURLY ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', self::HOURLY );
		}
	}

	/**
	 * Remove scheduled events.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::DAILY );
		wp_clear_scheduled_hook( self::HOURLY );
	}

	/**
	 * Daily maintenance.
	 *
	 * @return void
	 */
	public static function run_daily() {
		Trending_News::purge_old( (int) Settings::get( 'trending', 'retention_days', 400 ) );
	}

	/**
	 * Hourly: refresh breaking news cache so resolved links stay current.
	 *
	 * @return void
	 */
	public static function run_hourly() {
		Breaking_News::flush_cache();
	}
}
