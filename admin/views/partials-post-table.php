<?php
/**
 * Compact article table used on the dashboard.
 *
 * @package VSK\NewsCore
 *
 * @var \WP_Post[] $vsk_posts
 * @var string     $vsk_date_field 'date' or 'modified'.
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\News_Labels;
?>
<?php if ( empty( $vsk_posts ) ) : ?>
	<p class="vsk-empty-inline"><?php esc_html_e( 'No articles yet.', 'vsk-news-core' ); ?></p>
<?php else : ?>
	<ul class="vsk-list">
		<?php foreach ( $vsk_posts as $vsk_post ) : ?>
			<li class="vsk-list__item">
				<div class="vsk-list__main">
					<a class="vsk-row-title" href="<?php echo esc_url( (string) get_edit_post_link( $vsk_post ) ); ?>"><?php echo esc_html( get_the_title( $vsk_post ) ); ?></a>
					<?php echo wp_kses_post( News_Labels::badge_html( $vsk_post->ID ) ); ?>
				</div>
				<span class="vsk-muted">
					<?php
					$vsk_time = 'modified' === $vsk_date_field ? get_post_modified_time( 'U', true, $vsk_post ) : get_post_time( 'U', true, $vsk_post );
					/* translators: %s: human readable time difference. */
					echo esc_html( sprintf( __( '%s ago', 'vsk-news-core' ), human_time_diff( (int) $vsk_time ) ) );
					?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
