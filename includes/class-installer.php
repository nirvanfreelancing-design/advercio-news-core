<?php
/**
 * Activation, deactivation, database schema and migrations.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Handles install and upgrade routines.
 *
 * Data safety rules:
 * - Activation and upgrades only ever ADD tables, columns, options or terms.
 * - Deactivation never deletes data (only unschedules cron events).
 * - Data is removed only by uninstall.php, and only when the administrator
 *   enabled "Delete all data on uninstall" in Settings > Maintenance.
 */
final class Installer {

	/**
	 * Option storing the installed database schema version.
	 */
	const DB_VERSION_OPTION = 'advercio_news_core_db_version';

	/**
	 * Option storing the plugin version that last ran migrations.
	 */
	const VERSION_OPTION = 'advercio_news_core_version';

	/**
	 * Lock transient preventing concurrent migrations.
	 */
	const LOCK = 'advercio_news_core_migrating';

	/**
	 * Default editorial labels (name => colour).
	 *
	 * @return array<string, string>
	 */
	public static function default_labels() {
		return array(
			'विशेष समाचार' => '#ED7015',
			'बड़ी खबर'     => '#A51D16',
			'एक्सक्लूसिव'  => '#142B45',
			'विश्लेषण'     => '#2E6B4F',
			'महत्वपूर्ण'   => '#B8860B',
			'संपादकीय'     => '#5B3A8C',
		);
	}

	/**
	 * Daily views table name.
	 *
	 * @return string
	 */
	public static function views_daily_table() {
		global $wpdb;
		return $wpdb->prefix . 'advercio_views_daily';
	}

	/**
	 * All-time views table name.
	 *
	 * @return string
	 */
	public static function views_total_table() {
		global $wpdb;
		return $wpdb->prefix . 'advercio_views_total';
	}

	/**
	 * Plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults(), '', true );
		}
		Cron::schedule();
		// Labels are seeded by the migration that runs on the next 'init'.
	}

	/**
	 * Plugin deactivation. Never removes data.
	 *
	 * @return void
	 */
	public static function deactivate() {
		Cron::unschedule();
	}

	/**
	 * Run migrations when the stored schema version is older than the code.
	 *
	 * Hooked late enough that taxonomies exist (init, priority 20).
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( ! did_action( 'init' ) ) {
			add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 20 );
			return;
		}

		$installed = (string) get_option( self::DB_VERSION_OPTION, '0' );
		if ( version_compare( $installed, ADVERCIO_NEWS_CORE_DB_VERSION, '>=' ) ) {
			return;
		}
		if ( get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );

		foreach ( self::migrations() as $version => $callback ) {
			if ( version_compare( $installed, $version, '<' ) ) {
				call_user_func( $callback );
				update_option( self::DB_VERSION_OPTION, $version, true );
				$installed = $version;
			}
		}

		update_option( self::VERSION_OPTION, ADVERCIO_NEWS_CORE_VERSION, true );
		Cron::schedule();
		delete_transient( self::LOCK );

		/**
		 * Fires after database migrations ran.
		 *
		 * @param string $installed New schema version.
		 */
		do_action( 'advercio_news_core_migrated', $installed );
	}

	/**
	 * Ordered list of migrations: schema version => callable.
	 *
	 * Rules for future migrations:
	 * - Never drop tables or columns holding editorial or view data.
	 * - Make every step idempotent (safe to run twice).
	 * - Bump ADVERCIO_NEWS_CORE_DB_VERSION in advercio-news-core.php to the new key.
	 *
	 * @return array<string, callable>
	 */
	public static function migrations() {
		return array(
			'1.0.0' => array( __CLASS__, 'migrate_1_0_0' ),
		);
	}

	/**
	 * Initial schema: tables, default settings, default labels.
	 *
	 * @return void
	 */
	public static function migrate_1_0_0() {
		self::create_tables();

		$stored = get_option( Settings::OPTION );
		$merged = Settings::merge_defaults( is_array( $stored ) ? $stored : array() );
		update_option( Settings::OPTION, $merged, true );

		self::seed_labels();
	}

	/**
	 * Create or update custom tables with dbDelta (non-destructive).
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$daily   = self::views_daily_table();
		$total   = self::views_total_table();

		// dbDelta requires this exact formatting (two spaces after PRIMARY KEY, one field per line).
		$sql = "CREATE TABLE {$daily} (
  post_id bigint(20) unsigned NOT NULL,
  view_date date NOT NULL,
  views int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (post_id,view_date),
  KEY date_views (view_date,views)
) {$charset};
CREATE TABLE {$total} (
  post_id bigint(20) unsigned NOT NULL,
  views bigint(20) unsigned NOT NULL DEFAULT 0,
  last_viewed datetime DEFAULT NULL,
  PRIMARY KEY  (post_id),
  KEY views (views)
) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Insert default labels that do not exist yet. Never overwrites edits.
	 *
	 * @return void
	 */
	public static function seed_labels() {
		if ( ! taxonomy_exists( News_Labels::TAXONOMY ) ) {
			return;
		}
		foreach ( self::default_labels() as $name => $color ) {
			if ( term_exists( $name, News_Labels::TAXONOMY ) ) {
				continue;
			}
			$term = wp_insert_term( $name, News_Labels::TAXONOMY );
			if ( ! is_wp_error( $term ) ) {
				update_term_meta( (int) $term['term_id'], News_Labels::COLOR_META, $color );
			}
		}
	}
}
