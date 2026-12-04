<?php
/**
 * Integration smoke test: run inside a real WordPress with the plugin active.
 * Usage: WP_LOAD=/path/to/wordpress/wp-load.php php tests/integration/smoke.php
 * WARNING: creates posts, headlines and views. Use a throwaway or staging site only.
 *
 * @package Advercio\NewsCore\Tests
 */
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (X11; Linux x86_64) Chrome/124 Safari/537.36';
if ( ! getenv( 'WP_LOAD' ) ) {
	fwrite( STDERR, "Set WP_LOAD to the path of wp-load.php of a THROWAWAY WordPress site.\n" );
	exit( 1 );
}
require getenv( 'WP_LOAD' );
use Advercio\NewsCore\{Breaking_News, Featured_News, Trending_News, Renderer, Settings, Installer, News_Labels, Article_Meta};

$pass = 0; $fail = 0;
function check( $name, $cond ) { global $pass, $fail; if ( $cond ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name\n"; } }

check( 'db version migrated', '1.0.0' === get_option( Installer::DB_VERSION_OPTION ) );
$labels = get_terms( array( 'taxonomy' => 'advercio_label', 'hide_empty' => false ) );
check( 'six default labels seeded', 6 === count( $labels ) );
check( 'label colour stored', '#A51D16' === News_Labels::color( get_term_by( 'name', 'बड़ी खबर', 'advercio_label' )->term_id ) );
check( 'post meta registered', registered_meta_key_exists( 'post', '_advercio_subtitle', 'post' ) );
check( 'blocks registered', WP_Block_Type_Registry::get_instance()->is_registered( 'advercio-news-core/trending-news' ) && WP_Block_Type_Registry::get_instance()->is_registered( 'advercio-news-core/category-news' ) );
check( 'shortcodes registered', shortcode_exists( 'advercio_breaking_news' ) && shortcode_exists( 'advercio_featured_news' ) && shortcode_exists( 'advercio_trending_news' ) );

// Content.
wp_set_current_user( 1 );
$cat = wp_insert_term( 'राजनीति', 'category' );
$ids = array();
for ( $i = 1; $i <= 5; $i++ ) {
	$ids[] = wp_insert_post( array( 'post_title' => "समाचार $i", 'post_content' => str_repeat( 'यह एक परीक्षण समाचार है ', 120 ), 'post_status' => 'publish', 'post_category' => array( $cat['term_id'] ) ) );
}
wp_set_object_terms( $ids[0], array( get_term_by( 'name', 'एक्सक्लूसिव', 'advercio_label' )->term_id ), 'advercio_label' );

// Breaking news.
$b1 = Breaking_News::save_item( Breaking_News::sanitize_item( array( 'headline' => 'पहली बड़ी खबर', 'post_id' => $ids[0], 'enabled' => '1', 'priority' => 1 ) ) );
$b2 = Breaking_News::save_item( Breaking_News::sanitize_item( array( 'headline' => 'External <b>link</b>', 'url' => 'https://example.com/x', 'enabled' => '1', 'priority' => 0 ) ) );
$b3 = Breaking_News::save_item( Breaking_News::sanitize_item( array( 'headline' => 'Future item', 'enabled' => '1', 'start' => wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS ) ) ) );
$b4 = Breaking_News::save_item( Breaking_News::sanitize_item( array( 'headline' => 'Disabled item' ) ) );
$active = Breaking_News::active_items();
check( 'breaking: only live enabled items', array( $b2, $b1 ) === wp_list_pluck( $active, 'id' ) );
check( 'breaking: headline sanitized', 'External link' === $active[0]['headline'] );
check( 'breaking: linked post permalink', get_permalink( $ids[0] ) === $active[1]['link'] );
$counts = Breaking_News::counts();
check( 'breaking: counts', 4 === $counts['total'] && 2 === $counts['active'] && 1 === $counts['scheduled'] );
Breaking_News::reorder( array( $b1, $b2 ) );
check( 'breaking: reorder', array( $b1, $b2 ) === wp_list_pluck( Breaking_News::active_items(), 'id' ) );
Breaking_News::set_enabled( $b1, false );
check( 'breaking: disable hides item', array( $b2 ) === wp_list_pluck( Breaking_News::active_items(), 'id' ) );
$html = do_shortcode( '[advercio_breaking_news mode="static" title="ताज़ा"]' );
check( 'breaking: shortcode renders static ticker', false !== strpos( $html, 'advercio-ticker--static' ) && false !== strpos( $html, 'ताज़ा' ) && false !== strpos( $html, 'rel="noopener noreferrer"' ) );

// Sync from article checkbox.
Breaking_News::sync_from_post( $ids[2], true );
$src = Breaking_News::find_by_source( $ids[2] );
check( 'breaking: article checkbox creates linked item', $src > 0 && in_array( $src, wp_list_pluck( Breaking_News::active_items(), 'id' ), true ) );
Breaking_News::sync_from_post( $ids[2], false );
check( 'breaking: unchecking disables it', ! in_array( $src, wp_list_pluck( Breaking_News::active_items(), 'id' ), true ) );

// Featured.
Featured_News::add( $ids[3] );
Featured_News::add( $ids[1] );
Featured_News::add( $ids[4], time() - 10 ); // expired
check( 'featured: order and expiry', array( $ids[3], $ids[1] ) === wp_list_pluck( Featured_News::get_posts( 10 ), 'ID' ) );
Featured_News::reorder( array( $ids[1], $ids[3] ) );
check( 'featured: reorder', array( $ids[1], $ids[3] ) === wp_list_pluck( Featured_News::get_posts( 10 ), 'ID' ) );
Featured_News::set_enabled( $ids[1], false );
check( 'featured: disable', array( $ids[3] ) === wp_list_pluck( Featured_News::get_posts( 10 ), 'ID' ) );
check( 'featured: admin list keeps all three', 3 === count( Featured_News::all_posts() ) );
check( 'featured: template tag', advercio_news_core_is_featured( $ids[3] ) && ! advercio_news_core_is_featured( $ids[4] ) );
$html = do_shortcode( '[advercio_featured_news layout="list"]' );
check( 'featured: shortcode', false !== strpos( $html, 'advercio-news--featured' ) && false !== strpos( $html, 'समाचार 4' ) );

// Views & trending.
wp_set_current_user( 0 );
check( 'views: first view counted', Trending_News::RESULT_COUNTED === Trending_News::track( $ids[0] ) );
check( 'views: duplicate blocked', Trending_News::RESULT_DUPLICATE === Trending_News::track( $ids[0] ) );
check( 'views: second article counted', Trending_News::RESULT_COUNTED === Trending_News::track( $ids[1] ) );
$_SERVER['HTTP_USER_AGENT'] = 'Googlebot/2.1';
check( 'views: bot excluded', Trending_News::RESULT_EXCLUDED === Trending_News::track( $ids[2] ) );
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 Chrome/124';
check( 'views: invalid post rejected', Trending_News::RESULT_INVALID === Trending_News::track( 999999 ) );
wp_set_current_user( 1 );
check( 'views: editor excluded', Trending_News::RESULT_EXCLUDED === Trending_News::track( $ids[3] ) );
wp_set_current_user( 0 );
for ( $i = 0; $i < 7; $i++ ) { Trending_News::record( $ids[4] ); }
Trending_News::record( $ids[0], wp_date( 'Y-m-d', time() - 3 * DAY_IN_SECONDS ) );
Trending_News::record( $ids[0], wp_date( 'Y-m-d', time() - 3 * DAY_IN_SECONDS ) );
Trending_News::flush_cache();
$day  = wp_list_pluck( wp_list_pluck( Trending_News::get_trending( 'day', 5 ), 'post' ), 'ID' );
$week = Trending_News::get_trending( 'week', 5 );
check( 'trending: day ranking', array( $ids[4], $ids[0], $ids[1] ) === $day || array( $ids[4], $ids[1], $ids[0] ) === $day );
check( 'trending: week ranking includes older views', $ids[4] === $week[0]['post']->ID && 3 === $week[1]['views'] && $ids[0] === $week[1]['post']->ID );
check( 'trending: all-time totals', 3 === Trending_News::get_views( $ids[0] ) && 7 === advercio_news_core_get_views( $ids[4] ) );
$stats = Trending_News::stats();
check( 'stats: totals', 11 === $stats['total'] && 9 === $stats['today'] && 11 === $stats['week'] );
check( 'trending: category filter', 3 === count( Trending_News::get_trending( 'all', 5, $cat['term_id'] ) ) );
$html = do_shortcode( '[advercio_trending_news period="week" show_rank="1" show_views="1"]' );
check( 'trending: shortcode with views', false !== strpos( $html, 'advercio-card-news__rank' ) && false !== strpos( $html, '7 views' ) );
check( 'trending: label badge rendered', false !== strpos( do_shortcode( '[advercio_trending_news period="all"]' ), 'एक्सक्लूसिव' ) );
check( 'purge keeps recent rows', 0 === Trending_News::purge_old( 30 ) );

// Latest / category.
check( 'latest shortcode', 3 === substr_count( do_shortcode( '[advercio_latest_news count="3"]' ), '<li class="advercio-news__item' ) );
check( 'category shortcode by slug', false !== strpos( do_shortcode( '[advercio_category_news category="' . get_term( $cat['term_id'] )->slug . '" count="2"]' ), 'राजनीति' ) );
check( 'block render', false !== strpos( render_block( array( 'blockName' => 'advercio-news-core/latest-news', 'attrs' => array( 'count' => 2 ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ), 'advercio-news--latest' ) );

// Reading time & meta.
check( 'reading time auto', Article_Meta::reading_time( $ids[0] ) >= 3 );
update_post_meta( $ids[0], '_advercio_subtitle', 'उपशीर्षक' );
check( 'template tag subtitle', 'उपशीर्षक' === advercio_news_core_get_meta( 'subtitle', $ids[0] ) );

// REST.
$r = rest_do_request( new WP_REST_Request( 'GET', '/advercio-news-core/v1/breaking' ) );
check( 'REST breaking public', 200 === $r->get_status() && 'External link' === $r->get_data()[0]['headline'] );
$req = new WP_REST_Request( 'POST', '/advercio-news-core/v1/breaking/order' );
$req->set_param( 'ids', array( $b2 ) );
check( 'REST reorder denied to anonymous', 401 === rest_do_request( $req )->get_status() );
wp_set_current_user( 1 );
check( 'REST reorder allowed to admin', 200 === rest_do_request( $req )->get_status() );
$sub = wp_insert_user( array( 'user_login' => 'sub', 'user_pass' => 'x-pass-12345', 'role' => 'author' ) );
wp_set_current_user( $sub );
check( 'REST reorder denied to author', 403 === rest_do_request( $req )->get_status() );
wp_set_current_user( 0 );
$r = rest_do_request( new WP_REST_Request( 'POST', '/advercio-news-core/v1/views/999999' ) );
check( 'REST view on missing post = 404', 404 === $r->get_status() );
$r = rest_do_request( new WP_REST_Request( 'GET', '/advercio-news-core/v1/trending' ) );
check( 'REST trending', 200 === $r->get_status() && count( $r->get_data() ) > 0 );
$r = rest_do_request( new WP_REST_Request( 'GET', '/advercio-news-core/v1/posts/search' ) );
check( 'REST search requires auth', in_array( $r->get_status(), array( 400, 401 ), true ) );

// Settings sanitize through real update_option path.
update_option( Settings::OPTION, array( 'breaking' => array( 'speed' => 99999, 'bg_color' => 'javascript:x' ) ) );
Settings::flush_cache();
check( 'settings: values clamped on read', 300 === Settings::get( 'breaking', 'speed' ) && '#A51D16' === Settings::get( 'breaking', 'bg_color' ) );

echo "\n$pass passed, $fail failed\n";
