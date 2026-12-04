<?php
/**
 * REST API endpoints (namespace advercio-news-core/v1).
 *
 * Public (read-only / rate-limited):
 *   POST /views/{id}        Count a view (deduplicated + rate limited).
 *   GET  /breaking          Live breaking headlines.
 *   GET  /trending          Trending articles.
 * Editors (capability-checked, cookie auth + wp_rest nonce):
 *   POST /breaking/order    Save headline order.
 *   POST /featured/order    Save featured order.
 *   GET  /posts/search      Article search for admin pickers.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes.
 */
class Rest_Api {

	/**
	 * Namespace.
	 */
	const NAMESPACE_V1 = 'advercio-news-core/v1';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Editor permission callback.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( Plugin::editor_capability() );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/views/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'track_view' ),
				// Public by design (visitors are anonymous); protected by validation, dedupe and rate limits.
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/breaking',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_breaking' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/trending',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_trending' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'period'   => array(
						'type'    => 'string',
						'enum'    => array_keys( Trending_News::PERIODS ),
						'default' => 'week',
					),
					'count'    => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 20,
						'default' => 5,
					),
					'category' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
			)
		);

		foreach ( array( 'breaking', 'featured' ) as $type ) {
			register_rest_route(
				self::NAMESPACE_V1,
				'/' . $type . '/order',
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_order' ),
					'permission_callback' => array( __CLASS__, 'can_edit' ),
					'args'                => array(
						'ids' => array(
							'type'     => 'array',
							'required' => true,
							'items'    => array( 'type' => 'integer' ),
							'maxItems' => 500,
						),
					),
				)
			);
		}

		register_rest_route(
			self::NAMESPACE_V1,
			'/posts/search',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search_posts' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'search' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * POST /views/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function track_view( $request ) {
		$result   = Trending_News::track( (int) $request['id'] );
		$status   = Trending_News::RESULT_INVALID === $result ? 404 : ( Trending_News::RESULT_LIMITED === $result ? 429 : 200 );
		$response = new \WP_REST_Response( array( 'result' => $result ), $status );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	/**
	 * GET /breaking.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_breaking() {
		$items = array();
		foreach ( Breaking_News::active_items() as $item ) {
			$items[] = array(
				'id'       => $item['id'],
				'headline' => $item['headline'],
				'url'      => isset( $item['link'] ) ? $item['link'] : Breaking_News::resolve_url( $item ),
			);
		}
		return new \WP_REST_Response( $items );
	}

	/**
	 * GET /trending.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_trending( $request ) {
		$out = array();
		foreach ( Trending_News::get_trending( (string) $request['period'], (int) $request['count'], (int) $request['category'] ) as $row ) {
			$out[] = array(
				'id'    => $row['post']->ID,
				'title' => html_entity_decode( get_the_title( $row['post'] ), ENT_QUOTES, 'UTF-8' ),
				'url'   => get_permalink( $row['post'] ),
				'views' => $row['views'],
			);
		}
		return new \WP_REST_Response( $out );
	}

	/**
	 * POST /{type}/order.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save_order( $request ) {
		$ids   = array_map( 'absint', (array) $request['ids'] );
		$count = false !== strpos( $request->get_route(), '/breaking/' ) ? Breaking_News::reorder( $ids ) : Featured_News::reorder( $ids );
		return new \WP_REST_Response( array( 'updated' => $count ) );
	}

	/**
	 * GET /posts/search.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function search_posts( $request ) {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'future' ),
				's'              => (string) $request['search'],
				'posts_per_page' => 20,
				'no_found_rows'  => true,
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$out[] = array(
				'id'       => $post->ID,
				'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'date'     => get_the_date( '', $post ),
				'featured' => Featured_News::status( $post->ID ),
			);
		}
		return new \WP_REST_Response( $out );
	}
}
