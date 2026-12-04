<?php
/**
 * Dashboard view.
 *
 * @package Advercio\NewsCore
 *
 * @var array<string, mixed> $data
 * @var string               $period
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\Breaking_News;
use Advercio\NewsCore\Featured_News;
use Advercio\NewsCore\Plugin;
use Advercio\NewsCore\Settings;
use Advercio\NewsCore\Trending_News;

$advercio_title    = __( 'Advercio News Dashboard', 'advercio-news-core' );
$advercio_subtitle = wp_date( 'l, j F Y' );
$advercio_actions  = array(
	array(
		'label'   => __( 'New article', 'advercio-news-core' ),
		'url'     => admin_url( 'post-new.php' ),
		'primary' => true,
	),
);
if ( current_user_can( Plugin::editor_capability() ) ) {
	$advercio_actions[] = array(
		'label' => __( 'Add breaking news', 'advercio-news-core' ),
		'url'   => add_query_arg(
			array(
				'page'   => Breaking_News::PAGE,
				'action' => 'new',
			),
			admin_url( 'admin.php' )
		),
	);
	$advercio_actions[] = array(
		'label' => __( 'Manage featured', 'advercio-news-core' ),
		'url'   => add_query_arg( 'page', Featured_News::PAGE, admin_url( 'admin.php' ) ),
	);
}

$advercio_views         = $data['views'];
$advercio_cards         = array(
	array( __( 'Published articles', 'advercio-news-core' ), $data['published'], sprintf( /* translators: 1: scheduled, 2: drafts. */ __( '%1$s scheduled · %2$s drafts', 'advercio-news-core' ), number_format_i18n( $data['scheduled'] ), number_format_i18n( $data['drafts'] ) ), 'dashicons-media-document', 'navy' ),
	array( __( 'Breaking news live', 'advercio-news-core' ), $data['breaking']['active'], sprintf( /* translators: 1: total, 2: scheduled. */ __( '%1$s total · %2$s scheduled', 'advercio-news-core' ), number_format_i18n( $data['breaking']['total'] ), number_format_i18n( $data['breaking']['scheduled'] ) ), 'dashicons-megaphone', 'red' ),
	array( __( 'Featured articles', 'advercio-news-core' ), $data['featured'], __( 'Currently visible', 'advercio-news-core' ), 'dashicons-star-filled', 'saffron' ),
	array( __( 'Total views', 'advercio-news-core' ), $advercio_views['total'], __( 'All time', 'advercio-news-core' ), 'dashicons-visibility', 'navy' ),
	array( __( "Today's views", 'advercio-news-core' ), $advercio_views['today'], wp_date( 'j M' ), 'dashicons-chart-line', 'saffron' ),
	array( __( 'Weekly views', 'advercio-news-core' ), $advercio_views['week'], __( 'Last 7 days', 'advercio-news-core' ), 'dashicons-chart-bar', 'navy' ),
	array( __( 'Monthly views', 'advercio-news-core' ), $advercio_views['month'], __( 'Last 30 days', 'advercio-news-core' ), 'dashicons-chart-area', 'red' ),
);
$advercio_period_labels = array(
	'day'   => __( 'Today', 'advercio-news-core' ),
	'week'  => __( '7 days', 'advercio-news-core' ),
	'month' => __( '30 days', 'advercio-news-core' ),
	'all'   => __( 'All time', 'advercio-news-core' ),
);
$advercio_series_max    = max( 1, max( $data['series'] ) );
?>
<div class="wrap advercio-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( ! Settings::get( 'trending', 'enabled', true ) ) : ?>
		<div class="notice notice-warning"><p><?php esc_html_e( 'View tracking is disabled. View statistics are not being collected.', 'advercio-news-core' ); ?></p></div>
	<?php endif; ?>

	<div class="advercio-stats">
		<?php foreach ( $advercio_cards as $advercio_card ) : ?>
			<div class="advercio-stat advercio-stat--<?php echo esc_attr( $advercio_card[4] ); ?>">
				<span class="advercio-stat__icon dashicons <?php echo esc_attr( $advercio_card[3] ); ?>" aria-hidden="true"></span>
				<div>
					<p class="advercio-stat__label"><?php echo esc_html( $advercio_card[0] ); ?></p>
					<p class="advercio-stat__value"><?php echo esc_html( number_format_i18n( (int) $advercio_card[1] ) ); ?></p>
					<p class="advercio-stat__hint"><?php echo esc_html( $advercio_card[2] ); ?></p>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<section class="advercio-card">
		<div class="advercio-card__head">
			<h2><?php esc_html_e( 'Views, last 14 days', 'advercio-news-core' ); ?></h2>
		</div>
		<div class="advercio-bars" role="img" aria-label="<?php esc_attr_e( 'Daily views for the last 14 days', 'advercio-news-core' ); ?>">
			<?php foreach ( $data['series'] as $advercio_day => $advercio_count ) : ?>
				<?php $advercio_height = (int) round( $advercio_count / $advercio_series_max * 100 ); ?>
				<div class="advercio-bars__col" title="<?php echo esc_attr( wp_date( 'j M', strtotime( $advercio_day . ' 12:00:00' ) ) . ': ' . number_format_i18n( $advercio_count ) ); ?>">
					<span class="advercio-bars__value"><?php echo esc_html( number_format_i18n( $advercio_count ) ); ?></span>
					<span class="advercio-bars__bar" style="height: <?php echo esc_attr( (string) max( 2, $advercio_height ) ); ?>%"></span>
					<span class="advercio-bars__label"><?php echo esc_html( wp_date( 'j/n', strtotime( $advercio_day . ' 12:00:00' ) ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<div class="advercio-columns advercio-columns--three">
		<section class="advercio-card">
			<div class="advercio-card__head">
				<h2><?php esc_html_e( 'Trending', 'advercio-news-core' ); ?></h2>
				<nav class="advercio-segmented" aria-label="<?php esc_attr_e( 'Trending period', 'advercio-news-core' ); ?>">
					<?php foreach ( $advercio_period_labels as $advercio_key => $advercio_label ) : ?>
						<a href="
						<?php
						echo esc_url(
							add_query_arg(
								array(
									'page'   => 'advercio-news',
									'period' => $advercio_key,
								),
								admin_url( 'admin.php' )
							)
						);
						?>
									" class="<?php echo $advercio_key === $period ? 'is-active' : ''; ?>" <?php echo $advercio_key === $period ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $advercio_label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<?php if ( empty( $data['trending'] ) ) : ?>
				<p class="advercio-empty-inline"><?php esc_html_e( 'No views recorded for this period yet.', 'advercio-news-core' ); ?></p>
			<?php else : ?>
				<ol class="advercio-list advercio-list--ranked">
					<?php foreach ( $data['trending'] as $advercio_row ) : ?>
						<li class="advercio-list__item">
							<a class="advercio-row-title" href="<?php echo esc_url( (string) get_edit_post_link( $advercio_row['post'] ) ); ?>"><?php echo esc_html( get_the_title( $advercio_row['post'] ) ); ?></a>
							<span class="advercio-pill"><?php echo esc_html( number_format_i18n( $advercio_row['views'] ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<a class="advercio-card__more" href="
			<?php
			echo esc_url(
				add_query_arg(
					array(
						'page'   => Trending_News::PAGE,
						'period' => $period,
					),
					admin_url( 'admin.php' )
				)
			);
			?>
			"><?php esc_html_e( 'Full rankings →', 'advercio-news-core' ); ?></a>
		</section>

		<section class="advercio-card">
			<div class="advercio-card__head"><h2><?php esc_html_e( 'Recently published', 'advercio-news-core' ); ?></h2></div>
			<?php
			$advercio_posts      = $data['recent'];
			$advercio_date_field = 'date';
			require __DIR__ . '/partials-post-table.php';
			?>
			<a class="advercio-card__more" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>"><?php esc_html_e( 'All articles →', 'advercio-news-core' ); ?></a>
		</section>

		<section class="advercio-card">
			<div class="advercio-card__head"><h2><?php esc_html_e( 'Recently updated', 'advercio-news-core' ); ?></h2></div>
			<?php
			$advercio_posts      = $data['updated'];
			$advercio_date_field = 'modified';
			require __DIR__ . '/partials-post-table.php';
			?>
			<a class="advercio-card__more" href="<?php echo esc_url( admin_url( 'edit.php?orderby=modified&order=desc' ) ); ?>"><?php esc_html_e( 'All articles →', 'advercio-news-core' ); ?></a>
		</section>
	</div>
</div>
