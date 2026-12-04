<?php
/**
 * Compact article table used on the dashboard.
 *
 * @package Advercio\NewsCore
 *
 * @var \WP_Post[] $advercio_posts
 * @var string     $advercio_date_field 'date' or 'modified'.
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\News_Labels;
?>
<?php if ( empty( $advercio_posts ) ) : ?>
	<p class="advercio-empty-inline"><?php esc_html_e( 'No articles yet.', 'advercio-news-core' ); ?></p>
<?php else : ?>
	<ul class="advercio-list">
		<?php foreach ( $advercio_posts as $advercio_post ) : ?>
			<li class="advercio-list__item">
				<div class="advercio-list__main">
					<a class="advercio-row-title" href="<?php echo esc_url( (string) get_edit_post_link( $advercio_post ) ); ?>"><?php echo esc_html( get_the_title( $advercio_post ) ); ?></a>
					<?php echo wp_kses_post( News_Labels::badge_html( $advercio_post->ID ) ); ?>
				</div>
				<span class="advercio-muted">
					<?php
					$advercio_time = 'modified' === $advercio_date_field ? get_post_modified_time( 'U', true, $advercio_post ) : get_post_time( 'U', true, $advercio_post );
					/* translators: %s: human readable time difference. */
					echo esc_html( sprintf( __( '%s ago', 'advercio-news-core' ), human_time_diff( (int) $advercio_time ) ) );
					?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
