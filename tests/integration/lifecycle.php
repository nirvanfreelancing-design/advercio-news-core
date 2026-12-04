<?php
/**
 * Lifecycle test (deactivate / reactivate / upgrade / uninstall data safety).
 * Usage: WP_LOAD=/path/to/wp-load.php php tests/integration/lifecycle.php <before|deactivate|reactivate|simulate-old-schema|after-upgrade|uninstall|uninstall-delete>
 * WARNING: "uninstall-delete" permanently deletes plugin data. Throwaway sites only.
 *
 * @package Advercio\NewsCore\Tests
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
if ( ! getenv( 'WP_LOAD' ) ) {
	fwrite( STDERR, "Set WP_LOAD to the path of wp-load.php of a THROWAWAY WordPress site.\n" );
	exit( 1 );
}
require getenv( 'WP_LOAD' );
require_once ABSPATH . 'wp-admin/includes/plugin.php';
global $wpdb;
$step = $argv[1];
$snapshot = function () use ( $wpdb ) {
	return array(
		'views'    => (int) $wpdb->get_var( "SELECT COALESCE(SUM(views),0) FROM {$wpdb->prefix}advercio_views_total" ),
		'breaking' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='advercio_breaking'" ),
		'meta'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_advercio\\_%'" ),
		'labels'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy='advercio_label'" ),
		'settings' => (bool) get_option( 'advercio_news_core_settings' ),
		'tables'   => count( $wpdb->get_col( "SHOW TABLES LIKE '%advercio_views%'" ) ),
	);
};
wp_set_current_user( 1 );
switch ( $step ) {
	case 'before':
		echo json_encode( $snapshot() ), PHP_EOL;
		break;
	case 'deactivate':
		deactivate_plugins( 'advercio-news-core/advercio-news-core.php' );
		echo 'cron after deactivate: ', var_export( wp_next_scheduled( 'advercio_news_core_daily' ), true ), PHP_EOL;
		echo json_encode( $snapshot() ), PHP_EOL;
		break;
	case 'reactivate':
		$r = activate_plugin( 'advercio-news-core/advercio-news-core.php' );
		echo is_wp_error( $r ) ? $r->get_error_message() : 'reactivated', PHP_EOL;
		echo json_encode( $snapshot() ), PHP_EOL;
		break;
	case 'simulate-old-schema':
		update_option( 'advercio_news_core_db_version', '0.9.0' );
		$s = get_option( 'advercio_news_core_settings' );
		unset( $s['display'] ); // Pretend an older version had no "display" section.
		$s['breaking']['title'] = 'कस्टम लेबल';
		update_option( 'advercio_news_core_settings', $s );
		echo 'schema set to 0.9.0', PHP_EOL;
		break;
	case 'after-upgrade':
		echo 'db_version=', get_option( 'advercio_news_core_db_version' ), PHP_EOL;
		$s = get_option( 'advercio_news_core_settings' );
		echo 'custom setting kept: ', $s['breaking']['title'], ' | new section added: ', isset( $s['display']['excerpt_words'] ) ? 'yes' : 'no', PHP_EOL;
		echo json_encode( $snapshot() ), PHP_EOL;
		break;
	case 'uninstall':
		deactivate_plugins( 'advercio-news-core/advercio-news-core.php' );
		uninstall_plugin( 'advercio-news-core/advercio-news-core.php' );
		echo 'uninstall (keep data) ', json_encode( $snapshot() ), PHP_EOL;
		break;
	case 'uninstall-delete':
		$s = get_option( 'advercio_news_core_settings' );
		$s['maintenance']['delete_on_uninstall'] = true;
		update_option( 'advercio_news_core_settings', $s );
		$posts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='post'" );
		uninstall_plugin( 'advercio-news-core/advercio-news-core.php' );
		echo 'uninstall (delete) ', json_encode( $snapshot() ), PHP_EOL;
		echo 'articles untouched: ', $posts === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='post'" ) ? 'yes' : 'NO', PHP_EOL;
		break;
}
