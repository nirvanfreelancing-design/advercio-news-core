<?php
/**
 * Shortcodes mirroring the blocks.
 *
 * [advercio_breaking_news mode="scroll|static" title="" count="10" speed="50" interval="5"]
 * [advercio_featured_news count="6" layout="grid|list|hero" columns="3" category="0"]
 * [advercio_trending_news period="day|week|month|all" count="5" show_rank="1" show_views="0"]
 * [advercio_latest_news count="6" category="0" offset="0"]
 * [advercio_category_news category="12" count="4" title=""]
 * Common: show_image, show_excerpt, show_date, show_label, show_category, image_size, class.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode handlers.
 */
class Shortcodes {

	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'advercio_breaking_news', array( $this, 'breaking' ) );
		add_shortcode( 'advercio_featured_news', array( $this, 'featured' ) );
		add_shortcode( 'advercio_trending_news', array( $this, 'trending' ) );
		add_shortcode( 'advercio_latest_news', array( $this, 'latest' ) );
		add_shortcode( 'advercio_category_news', array( $this, 'category' ) );
	}

	/**
	 * Map snake_case shortcode attributes to the camelCase block attributes.
	 *
	 * Only attributes the user actually set are passed through, so settings defaults apply otherwise.
	 *
	 * @param mixed $atts Raw shortcode attributes.
	 * @return array<string, mixed>
	 */
	public static function map_atts( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();
		$map  = array(
			'count'         => 'count',
			'category'      => 'category',
			'layout'        => 'layout',
			'columns'       => 'columns',
			'show_image'    => 'showImage',
			'show_excerpt'  => 'showExcerpt',
			'show_date'     => 'showDate',
			'show_label'    => 'showLabel',
			'show_category' => 'showCategory',
			'show_views'    => 'showViews',
			'show_rank'     => 'showRank',
			'image_size'    => 'imageSize',
			'title'         => 'title',
			'period'        => 'period',
			'offset'        => 'offset',
			'class'         => 'className',
			'mode'          => 'mode',
			'speed'         => 'speed',
			'interval'      => 'interval',
			'bg_color'      => 'bgColor',
			'text_color'    => 'textColor',
			'label_color'   => 'labelColor',
		);
		$out  = array();
		foreach ( $map as $from => $to ) {
			if ( isset( $atts[ $from ] ) && is_scalar( $atts[ $from ] ) ) {
				$out[ $to ] = sanitize_text_field( (string) $atts[ $from ] );
			}
		}
		// Allow category slugs (including Hindi slugs) as well as ids. sanitize_title()
		// is applied to the raw value because sanitize_text_field() strips %-encoded octets.
		if ( isset( $atts['category'] ) && is_scalar( $atts['category'] ) && ! is_numeric( $atts['category'] ) ) {
			$term            = get_term_by( 'slug', sanitize_title( (string) $atts['category'] ), 'category' );
			$out['category'] = $term ? (int) $term->term_id : 0;
		}
		return $out;
	}

	/**
	 * [advercio_breaking_news].
	 *
	 * @param mixed $atts Attributes.
	 * @return string
	 */
	public function breaking( $atts ) {
		return Renderer::breaking_news( self::map_atts( $atts ) );
	}

	/**
	 * [advercio_featured_news].
	 *
	 * @param mixed $atts Attributes.
	 * @return string
	 */
	public function featured( $atts ) {
		return Renderer::featured_news( self::map_atts( $atts ) );
	}

	/**
	 * [advercio_trending_news].
	 *
	 * @param mixed $atts Attributes.
	 * @return string
	 */
	public function trending( $atts ) {
		return Renderer::trending_news( self::map_atts( $atts ) );
	}

	/**
	 * [advercio_latest_news].
	 *
	 * @param mixed $atts Attributes.
	 * @return string
	 */
	public function latest( $atts ) {
		return Renderer::latest_news( self::map_atts( $atts ) );
	}

	/**
	 * [advercio_category_news].
	 *
	 * @param mixed $atts Attributes.
	 * @return string
	 */
	public function category( $atts ) {
		return Renderer::category_news( self::map_atts( $atts ) );
	}
}
