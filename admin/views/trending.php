<?php
/**
 * Trending rankings view.
 *
 * @package VSK\NewsCore
 *
 * @var string                                         $period
 * @var int                                            $category
 * @var array<int, array{post: \WP_Post, views: int}> $rows
 * @var array<string, int>                             $stats
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\News_Labels;
use VSK\NewsCore\Trending_News;

$vsk_title    = __( 'Trending News', 'vsk-news-core' );
$vsk_subtitle = __( 'Rankings by counted article views. Updated every few minutes.', 'vsk-news-core' );
$vsk_actions  = array();
$vsk_periods  = array(
	'day'   => __( 'Today', 'vsk-news-core' ),
	'week'  => __( 'Last 7 days', 'vsk-news-core' ),
	'month' => __( 'Last 30 days', 'vsk-news-core' ),
	'all'   => __( 'All time', 'vsk-news-core' ),
);
?>
<div class="wrap vsk-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<section class="vsk-card">
		<form method="get" class="vsk-toolbar" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( Trending_News::PAGE ); ?>" />
			<label>
				<span class="vsk-toolbar__label"><?php esc_html_e( 'Period', 'vsk-news-core' ); ?></span>
				<select name="period">
					<?php foreach ( $vsk_periods as $vsk_key => $vsk_label ) : ?>
						<option value="<?php echo esc_attr( $vsk_key ); ?>" <?php selected( $period, $vsk_key ); ?>><?php echo esc_html( $vsk_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span class="vsk-toolbar__label"><?php esc_html_e( 'Category', 'vsk-news-core' ); ?></span>
				<?php
				wp_dropdown_categories(
					array(
						'name'            => 'cat',
						'selected'        => $category,
						'show_option_all' => __( 'All categories', 'vsk-news-core' ),
						'hide_empty'      => true,
					)
				);
				?>
			</label>
			<button type="submit" class="vsk-btn"><?php esc_html_e( 'Filter', 'vsk-news-core' ); ?></button>
		</form>

		<?php if ( empty( $rows ) ) : ?>
			<div class="vsk-empty">
				<span class="dashicons dashicons-chart-line" aria-hidden="true"></span>
				<h3><?php esc_html_e( 'No views recorded for this period', 'vsk-news-core' ); ?></h3>
				<p><?php esc_html_e( 'Views are counted when visitors open articles. Your own visits are excluded while you are logged in as an editor.', 'vsk-news-core' ); ?></p>
			</div>
		<?php else : ?>
			<table class="vsk-table">
				<thead>
					<tr>
						<th class="vsk-col-rank">#</th>
						<th><?php esc_html_e( 'Article', 'vsk-news-core' ); ?></th>
						<th><?php esc_html_e( 'Published', 'vsk-news-core' ); ?></th>
						<th class="vsk-col-num"><?php esc_html_e( 'Views', 'vsk-news-core' ); ?></th>
						<th class="vsk-col-num"><?php esc_html_e( 'All-time', 'vsk-news-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $vsk_i => $vsk_row ) : ?>
						<tr>
							<td class="vsk-col-rank"><?php echo esc_html( number_format_i18n( $vsk_i + 1 ) ); ?></td>
							<td>
								<a class="vsk-row-title" href="<?php echo esc_url( (string) get_permalink( $vsk_row['post'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( get_the_title( $vsk_row['post'] ) ); ?></a>
								<?php echo wp_kses_post( News_Labels::badge_html( $vsk_row['post']->ID ) ); ?>
							</td>
							<td class="vsk-muted"><?php echo esc_html( get_the_date( '', $vsk_row['post'] ) ); ?></td>
							<td class="vsk-col-num"><strong><?php echo esc_html( number_format_i18n( $vsk_row['views'] ) ); ?></strong></td>
							<td class="vsk-col-num vsk-muted"><?php echo esc_html( number_format_i18n( Trending_News::get_views( $vsk_row['post']->ID ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
</div>
