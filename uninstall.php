<?php
/**
 * Uninstall routine.
 *
 * Runs only when the plugin is DELETED from the Plugins screen (never on
 * deactivation or update). Data is removed only if the administrator enabled
 * "Delete all Advercio News Core data when the plugin is deleted"
 * (Settings → Database Maintenance). By default everything is kept.
 *
 * @package Advercio\NewsCore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove plugin data for the current site if the administrator opted in.
 *
 * @return void
 */
function advercio_news_core_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'advercio_news_core_settings' );
	$delete   = is_array( $settings ) && ! empty( $settings['maintenance']['delete_on_uninstall'] );

	// Scheduled events are always removed.
	wp_clear_scheduled_hook( 'advercio_news_core_daily' );
	wp_clear_scheduled_hook( 'advercio_news_core_hourly' );

	if ( ! $delete ) {
		return;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}advercio_views_daily" );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}advercio_views_total" );

	// Breaking news items (private post type) and their meta.
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'advercio_breaking' ) );
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}

	// Article meta written by the plugin (articles themselves are never deleted).
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_advercio_' ) . '%' ) );

	// Editorial labels.
	$terms = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", 'advercio_label' ) );
	foreach ( $terms as $term_id ) {
		$wpdb->delete( $wpdb->term_relationships, array( 'term_taxonomy_id' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = %s", $term_id, 'advercio_label' ) ) ) );
		$wpdb->delete(
			$wpdb->term_taxonomy,
			array(
				'term_id'  => (int) $term_id,
				'taxonomy' => 'advercio_label',
			)
		);
		$wpdb->delete( $wpdb->termmeta, array( 'term_id' => (int) $term_id ) );
		$wpdb->delete( $wpdb->terms, array( 'term_id' => (int) $term_id ) );
	}

	// Options and transients.
	foreach ( array( 'advercio_news_core_', '_transient_advercio', '_transient_timeout_advercio' ) as $advercio_news_core_prefix ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $advercio_news_core_prefix ) . '%' ) );
	}
	// phpcs:enable

	wp_cache_flush();
}

if ( is_multisite() ) {
	$advercio_news_core_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $advercio_news_core_sites as $advercio_news_core_site_id ) {
		switch_to_blog( (int) $advercio_news_core_site_id );
		advercio_news_core_uninstall_site();
		restore_current_blog();
	}
} else {
	advercio_news_core_uninstall_site();
}
