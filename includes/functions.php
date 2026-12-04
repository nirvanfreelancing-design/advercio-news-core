<?php
/**
 * Public template tags for themes (including the future VSK Awadh theme).
 *
 * Every function is guarded with function_exists() checks by callers being
 * recommended: `if ( function_exists( 'advercio_news_core_get_meta' ) ) { ... }`
 * so the theme keeps working when the plugin is inactive.
 *
 * @package Advercio\NewsCore
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\Article_Meta;
use Advercio\NewsCore\Featured_News;
use Advercio\NewsCore\News_Labels;
use Advercio\NewsCore\Renderer;
use Advercio\NewsCore\Trending_News;

/**
 * Get an article meta value.
 *
 * Supported keys: subtitle, reporter, editor, image_caption, image_credit,
 * update_note, reading_time, priority.
 *
 * @param string           $key  Key without the "_advercio_" prefix.
 * @param int|WP_Post|null $post Post (default: current).
 * @return string|int Empty string when unknown or not set.
 */
function advercio_news_core_get_meta( $key, $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( 'reading_time' === $key ) {
		return Article_Meta::reading_time( $post->ID );
	}
	if ( 'priority' === $key ) {
		return Article_Meta::sanitize_priority( get_post_meta( $post->ID, '_advercio_priority', true ) );
	}
	$allowed = array_keys( Article_Meta::text_fields() );
	$meta    = '_advercio_' . sanitize_key( $key );
	return in_array( $meta, $allowed, true ) ? (string) get_post_meta( $post->ID, $meta, true ) : '';
}

/**
 * Reading time in minutes.
 *
 * @param int|WP_Post|null $post Post.
 * @return int
 */
function advercio_news_core_reading_time( $post = null ) {
	return (int) advercio_news_core_get_meta( 'reading_time', $post );
}

/**
 * All-time view count.
 *
 * @param int|WP_Post|null $post Post.
 * @return int
 */
function advercio_news_core_get_views( $post = null ) {
	$post = get_post( $post );
	return $post ? Trending_News::get_views( $post->ID ) : 0;
}

/**
 * Editorial label term.
 *
 * @param int|WP_Post|null $post Post.
 * @return WP_Term|null
 */
function advercio_news_core_get_label( $post = null ) {
	$post = get_post( $post );
	return $post ? News_Labels::get_post_label( $post->ID ) : null;
}

/**
 * Editorial label badge HTML (escaped).
 *
 * @param int|WP_Post|null $post Post.
 * @return string
 */
function advercio_news_core_label_badge( $post = null ) {
	$post = get_post( $post );
	return $post ? News_Labels::badge_html( $post->ID ) : '';
}

/**
 * Whether a post is currently featured (enabled and not expired).
 *
 * @param int|WP_Post|null $post Post.
 * @return bool
 */
function advercio_news_core_is_featured( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return false;
	}
	return Featured_News::is_visible( Featured_News::status( $post->ID ), (int) get_post_meta( $post->ID, Featured_News::META_EXPIRY, true ), time() );
}

/**
 * Whether a post is flagged as breaking news.
 *
 * @param int|WP_Post|null $post Post.
 * @return bool
 */
function advercio_news_core_is_breaking( $post = null ) {
	$post = get_post( $post );
	return $post ? (bool) get_post_meta( $post->ID, '_advercio_breaking', true ) : false;
}

/**
 * Print the breaking news ticker (e.g. in header.php).
 *
 * @param array<string, mixed> $args Same keys as the block attributes.
 * @return void
 */
function advercio_news_core_breaking_ticker( $args = array() ) {
	echo Renderer::breaking_news( (array) $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
}
