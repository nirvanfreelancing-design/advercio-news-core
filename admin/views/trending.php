<?php
/**
 * Trending rankings view.
 *
 * @package Advercio\NewsCore
 *
 * @var string                                         $period
 * @var int                                            $category
 * @var array<int, array{post: \WP_Post, views: int}> $rows
 * @var array<string, int>                             $stats
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\News_Labels;
use Advercio\NewsCore\Trending_News;

$advercio_title    = __( 'Trending News', 'advercio-news-core' );
$advercio_subtitle = __( 'Rankings by counted article views. Updated every few minutes.', 'advercio-news-core' );
$advercio_actions  = array();
$advercio_periods  = array(
	'day'   => __( 'Today', 'advercio-news-core' ),
	'week'  => __( 'Last 7 days', 'advercio-news-core' ),
	'month' => __( 'Last 30 days', 'advercio-news-core' ),
	'all'   => __( 'All time', 'advercio-news-core' ),
);
?>
<div class="wrap advercio-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<section class="advercio-card">
		<form method="get" class="advercio-toolbar" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( Trending_News::PAGE ); ?>" />
			<label>
				<span class="advercio-toolbar__label"><?php esc_html_e( 'Period', 'advercio-news-core' ); ?></span>
				<select name="period">
					<?php foreach ( $advercio_periods as $advercio_key => $advercio_label ) : ?>
						<option value="<?php echo esc_attr( $advercio_key ); ?>" <?php selected( $period, $advercio_key ); ?>><?php echo esc_html( $advercio_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span class="advercio-toolbar__label"><?php esc_html_e( 'Category', 'advercio-news-core' ); ?></span>
				<?php
				wp_dropdown_categories(
					array(
						'name'            => 'cat',
						'selected'        => $category,
						'show_option_all' => __( 'All categories', 'advercio-news-core' ),
						'hide_empty'      => true,
					)
				);
				?>
			</label>
			<button type="submit" class="advercio-btn"><?php esc_html_e( 'Filter', 'advercio-news-core' ); ?></button>
		</form>

		<?php if ( empty( $rows ) ) : ?>
			<div class="advercio-empty">
				<span class="dashicons dashicons-chart-line" aria-hidden="true"></span>
				<h3><?php esc_html_e( 'No views recorded for this period', 'advercio-news-core' ); ?></h3>
				<p><?php esc_html_e( 'Views are counted when visitors open articles. Your own visits are excluded while you are logged in as an editor.', 'advercio-news-core' ); ?></p>
			</div>
		<?php else : ?>
			<table class="advercio-table">
				<thead>
					<tr>
						<th class="advercio-col-rank">#</th>
						<th><?php esc_html_e( 'Article', 'advercio-news-core' ); ?></th>
						<th><?php esc_html_e( 'Published', 'advercio-news-core' ); ?></th>
						<th class="advercio-col-num"><?php esc_html_e( 'Views', 'advercio-news-core' ); ?></th>
						<th class="advercio-col-num"><?php esc_html_e( 'All-time', 'advercio-news-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $advercio_i => $advercio_row ) : ?>
						<tr>
							<td class="advercio-col-rank"><?php echo esc_html( number_format_i18n( $advercio_i + 1 ) ); ?></td>
							<td>
								<a class="advercio-row-title" href="<?php echo esc_url( (string) get_permalink( $advercio_row['post'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( get_the_title( $advercio_row['post'] ) ); ?></a>
								<?php echo wp_kses_post( News_Labels::badge_html( $advercio_row['post']->ID ) ); ?>
							</td>
							<td class="advercio-muted"><?php echo esc_html( get_the_date( '', $advercio_row['post'] ) ); ?></td>
							<td class="advercio-col-num"><strong><?php echo esc_html( number_format_i18n( $advercio_row['views'] ) ); ?></strong></td>
							<td class="advercio-col-num advercio-muted"><?php echo esc_html( number_format_i18n( Trending_News::get_views( $advercio_row['post']->ID ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
</div>
