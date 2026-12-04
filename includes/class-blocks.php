<?php
/**
 * Gutenberg blocks (dynamic, server-side rendered).
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the five Advercio blocks from blocks/<name>/block.json.
 * The editor script is plain ES5 using wp.* globals: no build step is required.
 */
class Blocks {

	/**
	 * Block directory => render callback.
	 *
	 * @return array<string, callable>
	 */
	public static function blocks() {
		return array(
			'breaking-news' => array( Renderer::class, 'breaking_news' ),
			'featured-news' => array( Renderer::class, 'featured_news' ),
			'trending-news' => array( Renderer::class, 'trending_news' ),
			'latest-news'   => array( Renderer::class, 'latest_news' ),
			'category-news' => array( Renderer::class, 'category_news' ),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_blocks' ), 20 );
		add_filter( 'block_categories_all', array( $this, 'add_category' ) );
	}

	/**
	 * Register editor assets and block types.
	 *
	 * @return void
	 */
	public function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'advercio-news-core-blocks',
			ADVERCIO_NEWS_CORE_URL . 'blocks/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n', 'wp-data', 'wp-core-data' ),
			ADVERCIO_NEWS_CORE_VERSION,
			true
		);
		wp_localize_script(
			'advercio-news-core-blocks',
			'advercioNewsCoreBlocks',
			array(
				'breakingDefaults' => array(
					'mode'  => Settings::get( 'breaking', 'mode', 'scroll' ),
					'title' => Settings::get( 'breaking', 'title', '' ),
				),
			)
		);
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'advercio-news-core-blocks', 'advercio-news-core', ADVERCIO_NEWS_CORE_PATH . 'languages' );
		}
		if ( ! wp_style_is( 'advercio-news-core', 'registered' ) ) {
			wp_register_style( 'advercio-news-core', ADVERCIO_NEWS_CORE_URL . 'assets/css/frontend.css', array(), ADVERCIO_NEWS_CORE_VERSION );
		}
		wp_register_style( 'advercio-news-core-blocks-editor', ADVERCIO_NEWS_CORE_URL . 'blocks/editor.css', array( 'advercio-news-core' ), ADVERCIO_NEWS_CORE_VERSION );

		foreach ( self::blocks() as $dir => $callback ) {
			register_block_type(
				ADVERCIO_NEWS_CORE_PATH . 'blocks/' . $dir,
				array(
					'render_callback' => static function ( $attributes ) use ( $callback ) {
						return call_user_func( $callback, is_array( $attributes ) ? $attributes : array() );
					},
				)
			);
		}
	}

	/**
	 * Add a "Advercio News" block category.
	 *
	 * @param array<int, array<string, string>> $categories Categories.
	 * @return array<int, array<string, string>>
	 */
	public function add_category( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'advercio-news',
				'title' => __( 'Advercio News', 'advercio-news-core' ),
				'icon'  => null,
			)
		);
		return $categories;
	}
}
