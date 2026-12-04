<?php
/**
 * Shared front-end renderer for blocks and shortcodes.
 *
 * Markup uses BEM classes prefixed "advercio-" so the future VSK Awadh theme can
 * restyle everything; the bundled stylesheet can be disabled in Settings.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Renders news lists and the breaking ticker. All output is escaped here.
 */
class Renderer {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'enqueue_block_assets', array( $this, 'register_assets' ), 5 );
	}

	/**
	 * Register (not enqueue) front-end assets; they are enqueued on demand.
	 *
	 * @return void
	 */
	public function register_assets() {
		if ( ! wp_style_is( 'advercio-news-core', 'registered' ) ) {
			wp_register_style( 'advercio-news-core', ADVERCIO_NEWS_CORE_URL . 'assets/css/frontend.css', array(), ADVERCIO_NEWS_CORE_VERSION );
		}
		if ( ! wp_script_is( 'advercio-news-core-ticker', 'registered' ) ) {
			wp_register_script( 'advercio-news-core-ticker', ADVERCIO_NEWS_CORE_URL . 'assets/js/ticker.js', array(), ADVERCIO_NEWS_CORE_VERSION, true );
		}
	}

	/**
	 * Enqueue the stylesheet if enabled.
	 *
	 * @return void
	 */
	public static function enqueue_style() {
		if ( Settings::get( 'general', 'enable_frontend_css', true ) ) {
			if ( ! wp_style_is( 'advercio-news-core', 'registered' ) ) {
				wp_register_style( 'advercio-news-core', ADVERCIO_NEWS_CORE_URL . 'assets/css/frontend.css', array(), ADVERCIO_NEWS_CORE_VERSION );
			}
			wp_enqueue_style( 'advercio-news-core' );
		}
	}

	/**
	 * Whether output is for the block editor preview.
	 *
	 * @return bool
	 */
	public static function is_editor_preview() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' );
	}

	/**
	 * Empty state: visible to editors in the block editor, nothing on the website.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	public static function empty_state( $message ) {
		if ( self::is_editor_preview() ) {
			return '<div class="advercio-empty-block">' . esc_html( $message ) . '</div>';
		}
		return '';
	}

	/**
	 * Normalise list attributes (shared by blocks and shortcodes).
	 *
	 * @param array<string, mixed> $atts Raw attributes.
	 * @return array<string, mixed>
	 */
	public static function normalize_list_atts( array $atts ) {
		$bool = static function ( $value, $fallback ) {
			if ( null === $value || '' === $value ) {
				return (bool) $fallback;
			}
			if ( is_string( $value ) ) {
				return in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true );
			}
			return (bool) $value;
		};

		$layout  = isset( $atts['layout'] ) && in_array( $atts['layout'], array( 'grid', 'list', 'hero' ), true ) ? $atts['layout'] : 'grid';
		$sizes   = array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' );
		$size    = isset( $atts['imageSize'] ) && in_array( $atts['imageSize'], $sizes, true ) ? $atts['imageSize'] : (string) Settings::get( 'display', 'image_size', 'medium_large' );
		$columns = isset( $atts['columns'] ) ? (int) $atts['columns'] : 3;

		return array(
			'count'        => max( 1, min( 50, isset( $atts['count'] ) ? (int) $atts['count'] : 6 ) ),
			'category'     => isset( $atts['category'] ) ? absint( $atts['category'] ) : 0,
			'layout'       => $layout,
			'columns'      => max( 1, min( 6, $columns ) ),
			'showImage'    => $bool( isset( $atts['showImage'] ) ? $atts['showImage'] : null, Settings::get( 'display', 'show_image', true ) ),
			'showExcerpt'  => $bool( isset( $atts['showExcerpt'] ) ? $atts['showExcerpt'] : null, Settings::get( 'display', 'show_excerpt', true ) ),
			'showDate'     => $bool( isset( $atts['showDate'] ) ? $atts['showDate'] : null, Settings::get( 'display', 'show_date', true ) ),
			'showLabel'    => $bool( isset( $atts['showLabel'] ) ? $atts['showLabel'] : null, Settings::get( 'labels', 'show_in_blocks', true ) ),
			'showCategory' => $bool( isset( $atts['showCategory'] ) ? $atts['showCategory'] : null, false ),
			'showViews'    => $bool( isset( $atts['showViews'] ) ? $atts['showViews'] : null, false ),
			'showRank'     => $bool( isset( $atts['showRank'] ) ? $atts['showRank'] : null, false ),
			'imageSize'    => $size,
			'title'        => isset( $atts['title'] ) && is_scalar( $atts['title'] ) ? sanitize_text_field( (string) $atts['title'] ) : '',
			'period'       => isset( $atts['period'] ) ? Trending_News::sanitize_period( $atts['period'] ) : '',
			'offset'       => isset( $atts['offset'] ) ? max( 0, min( 50, (int) $atts['offset'] ) ) : 0,
			'className'    => isset( $atts['className'] ) && is_string( $atts['className'] ) ? $atts['className'] : '',
		);
	}

	/**
	 * Render a list of posts.
	 *
	 * @param \WP_Post[]           $posts   Posts.
	 * @param array<string, mixed> $atts    Normalised attributes.
	 * @param string               $variant Block variant (featured, trending, latest, category).
	 * @param array<int, int>      $views   Optional post_id => views.
	 * @param string               $title_url Optional URL for the section title.
	 * @return string
	 */
	public static function post_list( array $posts, array $atts, $variant, array $views = array(), $title_url = '' ) {
		self::enqueue_style();

		$classes = array(
			'advercio-news',
			'advercio-news--' . $variant,
			'advercio-news--' . $atts['layout'],
			'advercio-news--cols-' . (int) $atts['columns'],
		);
		foreach ( preg_split( '/\s+/', (string) $atts['className'] ) as $class ) {
			if ( '' !== $class ) {
				$classes[] = sanitize_html_class( $class );
			}
		}

		$excerpt_words = (int) Settings::get( 'display', 'excerpt_words', 25 );

		ob_start();
		?>
		<section class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<?php if ( '' !== $atts['title'] ) : ?>
				<h2 class="advercio-news__heading">
					<?php if ( $title_url ) : ?>
						<a href="<?php echo esc_url( $title_url ); ?>"><?php echo esc_html( $atts['title'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $atts['title'] ); ?>
					<?php endif; ?>
				</h2>
			<?php endif; ?>
			<ol class="advercio-news__list" role="list">
				<?php foreach ( array_values( $posts ) as $index => $post ) : ?>
					<?php
					$permalink = get_permalink( $post );
					$subtitle  = (string) get_post_meta( $post->ID, '_advercio_subtitle', true );
					?>
					<li class="advercio-news__item<?php echo 0 === $index ? ' advercio-news__item--first' : ''; ?>">
						<article class="advercio-card-news">
							<?php if ( $atts['showRank'] ) : ?>
								<span class="advercio-card-news__rank" aria-hidden="true"><?php echo esc_html( number_format_i18n( $index + 1 ) ); ?></span>
							<?php endif; ?>
							<?php if ( $atts['showImage'] && has_post_thumbnail( $post ) ) : ?>
								<a class="advercio-card-news__media" href="<?php echo esc_url( (string) $permalink ); ?>" tabindex="-1" aria-hidden="true">
									<?php
									echo get_the_post_thumbnail(
										$post,
										$atts['imageSize'],
										array(
											'class'   => 'advercio-card-news__image',
											'loading' => 0 === $index && 'hero' === $atts['layout'] ? 'eager' : 'lazy',
											'alt'     => '',
										)
									);
									?>
								</a>
							<?php endif; ?>
							<div class="advercio-card-news__body">
								<?php if ( $atts['showLabel'] || $atts['showCategory'] ) : ?>
									<div class="advercio-card-news__meta-top">
										<?php
										if ( $atts['showLabel'] ) {
											echo wp_kses_post( News_Labels::badge_html( $post->ID ) );
										}
										if ( $atts['showCategory'] ) {
											$cats = get_the_category( $post->ID );
											if ( $cats ) {
												printf( '<a class="advercio-card-news__cat" href="%s">%s</a>', esc_url( (string) get_category_link( $cats[0] ) ), esc_html( $cats[0]->name ) );
											}
										}
										?>
									</div>
								<?php endif; ?>
								<h3 class="advercio-card-news__title"><a href="<?php echo esc_url( (string) $permalink ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
								<?php if ( $atts['showExcerpt'] ) : ?>
									<p class="advercio-card-news__excerpt">
										<?php
										$text = '' !== $subtitle ? $subtitle : ( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content );
										echo esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), $excerpt_words, '…' ) );
										?>
									</p>
								<?php endif; ?>
								<?php if ( $atts['showDate'] || ( $atts['showViews'] && isset( $views[ $post->ID ] ) ) ) : ?>
									<div class="advercio-card-news__meta">
										<?php if ( $atts['showDate'] ) : ?>
											<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( (string) get_the_date( '', $post ) ); ?></time>
										<?php endif; ?>
										<?php if ( $atts['showViews'] && isset( $views[ $post->ID ] ) ) : ?>
											<span class="advercio-card-news__views">
												<?php
												/* translators: %s: number of views. */
												echo esc_html( sprintf( _n( '%s view', '%s views', $views[ $post->ID ], 'advercio-news-core' ), number_format_i18n( $views[ $post->ID ] ) ) );
												?>
											</span>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						</article>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Breaking news ticker.
	 *
	 * @param array<string, mixed> $atts Attributes: mode, title, count, speed, interval, colours.
	 * @return string
	 */
	public static function breaking_news( array $atts ) {
		if ( ! Settings::get( 'breaking', 'enabled', true ) && ! is_admin() ) {
			return self::empty_state( __( 'Breaking news output is disabled in Advercio News settings.', 'advercio-news-core' ) );
		}

		$mode     = isset( $atts['mode'] ) && in_array( $atts['mode'], array( 'scroll', 'static' ), true ) ? $atts['mode'] : (string) Settings::get( 'breaking', 'mode', 'scroll' );
		$title    = isset( $atts['title'] ) && '' !== $atts['title'] ? sanitize_text_field( (string) $atts['title'] ) : (string) Settings::get( 'breaking', 'title', '' );
		$count    = isset( $atts['count'] ) && (int) $atts['count'] > 0 ? (int) $atts['count'] : 0;
		$speed    = isset( $atts['speed'] ) && (int) $atts['speed'] > 0 ? max( 10, min( 300, (int) $atts['speed'] ) ) : (int) Settings::get( 'breaking', 'speed', 50 );
		$interval = isset( $atts['interval'] ) && (int) $atts['interval'] > 0 ? max( 2, min( 60, (int) $atts['interval'] ) ) : (int) Settings::get( 'breaking', 'interval', 5 );
		$colors   = array();
		foreach ( array(
			'bgColor'    => 'bg_color',
			'textColor'  => 'text_color',
			'labelColor' => 'label_color',
		) as $att => $setting ) {
			$value          = isset( $atts[ $att ] ) && is_string( $atts[ $att ] ) ? sanitize_hex_color( $atts[ $att ] ) : null;
			$colors[ $att ] = $value ? $value : (string) Settings::get( 'breaking', $setting, '' );
		}

		$items = Breaking_News::active_items( $count );
		if ( empty( $items ) ) {
			return self::empty_state( __( 'No live breaking news right now.', 'advercio-news-core' ) );
		}

		self::enqueue_style();
		wp_enqueue_script( 'advercio-news-core-ticker' );

		$style = sprintf(
			'--advercio-ticker-bg:%1$s;--advercio-ticker-text:%2$s;--advercio-ticker-label:%3$s;',
			esc_attr( $colors['bgColor'] ),
			esc_attr( $colors['textColor'] ),
			esc_attr( $colors['labelColor'] )
		);
		$class = 'advercio-ticker advercio-ticker--' . $mode;
		if ( ! empty( $atts['className'] ) && is_string( $atts['className'] ) ) {
			$class .= ' ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', $atts['className'] ) ) );
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class ); ?>" style="<?php echo esc_attr( $style ); ?>" data-mode="<?php echo esc_attr( $mode ); ?>" data-speed="<?php echo esc_attr( (string) $speed ); ?>" data-interval="<?php echo esc_attr( (string) $interval ); ?>" role="region" aria-label="<?php echo esc_attr( '' !== $title ? $title : __( 'Breaking news', 'advercio-news-core' ) ); ?>">
			<?php if ( '' !== $title ) : ?>
				<span class="advercio-ticker__label"><?php echo esc_html( $title ); ?></span>
			<?php endif; ?>
			<div class="advercio-ticker__viewport">
				<ul class="advercio-ticker__track" role="list">
					<?php foreach ( $items as $index => $item ) : ?>
						<?php $url = isset( $item['link'] ) ? (string) $item['link'] : Breaking_News::resolve_url( $item ); ?>
						<li class="advercio-ticker__item<?php echo 0 === $index ? ' is-active' : ''; ?>">
							<?php if ( '' !== $url ) : ?>
								<?php $external = 0 !== strpos( $url, home_url() ); ?>
								<a href="<?php echo esc_url( $url ); ?>"<?php echo $external ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $item['headline'] ); ?></a>
							<?php else : ?>
								<span><?php echo esc_html( $item['headline'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php if ( 'scroll' === $mode ) : ?>
				<button type="button" class="advercio-ticker__pause" aria-pressed="false"><span class="screen-reader-text"><?php esc_html_e( 'Pause ticker', 'advercio-news-core' ); ?></span><span aria-hidden="true">❚❚</span></button>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Featured news.
	 *
	 * @param array<string, mixed> $raw Raw attributes.
	 * @return string
	 */
	public static function featured_news( array $raw ) {
		if ( ! isset( $raw['count'] ) ) {
			$raw['count'] = (int) Settings::get( 'featured', 'max_items', 6 );
		}
		$atts  = self::normalize_list_atts( $raw );
		$posts = Featured_News::get_posts( $atts['count'], $atts['category'] );
		if ( empty( $posts ) ) {
			return self::empty_state( __( 'No featured articles. Add some in Advercio News → Featured News.', 'advercio-news-core' ) );
		}
		return self::post_list( $posts, $atts, 'featured' );
	}

	/**
	 * Trending news.
	 *
	 * @param array<string, mixed> $raw Raw attributes.
	 * @return string
	 */
	public static function trending_news( array $raw ) {
		if ( ! isset( $raw['count'] ) ) {
			$raw['count'] = 5;
		}
		if ( ! isset( $raw['layout'] ) ) {
			$raw['layout'] = 'list';
		}
		$atts   = self::normalize_list_atts( $raw );
		$period = '' !== $atts['period'] ? $atts['period'] : (string) Settings::get( 'trending', 'default_period', 'week' );
		$rows   = Trending_News::get_trending( $period, $atts['count'], $atts['category'] );
		if ( empty( $rows ) ) {
			return self::empty_state( __( 'No trending articles yet. Rankings appear once articles receive views.', 'advercio-news-core' ) );
		}
		$posts = array();
		$views = array();
		foreach ( $rows as $row ) {
			$posts[]                   = $row['post'];
			$views[ $row['post']->ID ] = $row['views'];
		}
		return self::post_list( $posts, $atts, 'trending', $views );
	}

	/**
	 * Latest news.
	 *
	 * @param array<string, mixed> $raw Raw attributes.
	 * @return string
	 */
	public static function latest_news( array $raw ) {
		$atts = self::normalize_list_atts( $raw );
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $atts['count'],
			'offset'              => $atts['offset'],
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);
		if ( $atts['category'] ) {
			$args['cat'] = $atts['category'];
		}
		$query = new \WP_Query( $args );
		if ( ! $query->have_posts() ) {
			return self::empty_state( __( 'No articles found.', 'advercio-news-core' ) );
		}
		return self::post_list( $query->posts, $atts, 'latest' );
	}

	/**
	 * News from one category, with a linked heading.
	 *
	 * @param array<string, mixed> $raw Raw attributes.
	 * @return string
	 */
	public static function category_news( array $raw ) {
		$atts = self::normalize_list_atts( $raw );
		if ( ! $atts['category'] ) {
			return self::empty_state( __( 'Select a category in the block settings.', 'advercio-news-core' ) );
		}
		$term = get_term( $atts['category'], 'category' );
		if ( ! $term instanceof \WP_Term ) {
			return self::empty_state( __( 'The selected category no longer exists.', 'advercio-news-core' ) );
		}
		if ( '' === $atts['title'] ) {
			$atts['title'] = $term->name;
		}
		$query = new \WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $atts['count'],
				'offset'              => $atts['offset'],
				'cat'                 => $term->term_id,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		if ( ! $query->have_posts() ) {
			return self::empty_state( __( 'No articles in this category yet.', 'advercio-news-core' ) );
		}
		$link = get_term_link( $term );
		return self::post_list( $query->posts, $atts, 'category', array(), is_wp_error( $link ) ? '' : $link );
	}
}
