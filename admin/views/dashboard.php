<?php
/**
 * Dashboard view.
 *
 * @package VSK\NewsCore
 *
 * @var array<string, mixed> $data
 * @var string               $period
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\Breaking_News;
use VSK\NewsCore\Featured_News;
use VSK\NewsCore\Plugin;
use VSK\NewsCore\Settings;
use VSK\NewsCore\Trending_News;

$vsk_title    = __( 'VSK News Dashboard', 'vsk-news-core' );
$vsk_subtitle = wp_date( 'l, j F Y' );
$vsk_actions  = array(
	array(
		'label'   => __( 'New article', 'vsk-news-core' ),
		'url'     => admin_url( 'post-new.php' ),
		'primary' => true,
	),
);
if ( current_user_can( Plugin::editor_capability() ) ) {
	$vsk_actions[] = array(
		'label' => __( 'Add breaking news', 'vsk-news-core' ),
		'url'   => add_query_arg(
			array(
				'page'   => Breaking_News::PAGE,
				'action' => 'new',
			),
			admin_url( 'admin.php' )
		),
	);
	$vsk_actions[] = array(
		'label' => __( 'Manage featured', 'vsk-news-core' ),
		'url'   => add_query_arg( 'page', Featured_News::PAGE, admin_url( 'admin.php' ) ),
	);
}

$vsk_views         = $data['views'];
$vsk_cards         = array(
	array( __( 'Published articles', 'vsk-news-core' ), $data['published'], sprintf( /* translators: 1: scheduled, 2: drafts. */ __( '%1$s scheduled · %2$s drafts', 'vsk-news-core' ), number_format_i18n( $data['scheduled'] ), number_format_i18n( $data['drafts'] ) ), 'dashicons-media-document', 'navy' ),
	array( __( 'Breaking news live', 'vsk-news-core' ), $data['breaking']['active'], sprintf( /* translators: 1: total, 2: scheduled. */ __( '%1$s total · %2$s scheduled', 'vsk-news-core' ), number_format_i18n( $data['breaking']['total'] ), number_format_i18n( $data['breaking']['scheduled'] ) ), 'dashicons-megaphone', 'red' ),
	array( __( 'Featured articles', 'vsk-news-core' ), $data['featured'], __( 'Currently visible', 'vsk-news-core' ), 'dashicons-star-filled', 'saffron' ),
	array( __( 'Total views', 'vsk-news-core' ), $vsk_views['total'], __( 'All time', 'vsk-news-core' ), 'dashicons-visibility', 'navy' ),
	array( __( "Today's views", 'vsk-news-core' ), $vsk_views['today'], wp_date( 'j M' ), 'dashicons-chart-line', 'saffron' ),
	array( __( 'Weekly views', 'vsk-news-core' ), $vsk_views['week'], __( 'Last 7 days', 'vsk-news-core' ), 'dashicons-chart-bar', 'navy' ),
	array( __( 'Monthly views', 'vsk-news-core' ), $vsk_views['month'], __( 'Last 30 days', 'vsk-news-core' ), 'dashicons-chart-area', 'red' ),
);
$vsk_period_labels = array(
	'day'   => __( 'Today', 'vsk-news-core' ),
	'week'  => __( '7 days', 'vsk-news-core' ),
	'month' => __( '30 days', 'vsk-news-core' ),
	'all'   => __( 'All time', 'vsk-news-core' ),
);
$vsk_series_max    = max( 1, max( $data['series'] ) );
?>
<div class="wrap vsk-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( ! Settings::get( 'trending', 'enabled', true ) ) : ?>
		<div class="notice notice-warning"><p><?php esc_html_e( 'View tracking is disabled. View statistics are not being collected.', 'vsk-news-core' ); ?></p></div>
	<?php endif; ?>

	<div class="vsk-stats">
		<?php foreach ( $vsk_cards as $vsk_card ) : ?>
			<div class="vsk-stat vsk-stat--<?php echo esc_attr( $vsk_card[4] ); ?>">
				<span class="vsk-stat__icon dashicons <?php echo esc_attr( $vsk_card[3] ); ?>" aria-hidden="true"></span>
				<div>
					<p class="vsk-stat__label"><?php echo esc_html( $vsk_card[0] ); ?></p>
					<p class="vsk-stat__value"><?php echo esc_html( number_format_i18n( (int) $vsk_card[1] ) ); ?></p>
					<p class="vsk-stat__hint"><?php echo esc_html( $vsk_card[2] ); ?></p>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<section class="vsk-card">
		<div class="vsk-card__head">
			<h2><?php esc_html_e( 'Views, last 14 days', 'vsk-news-core' ); ?></h2>
		</div>
		<div class="vsk-bars" role="img" aria-label="<?php esc_attr_e( 'Daily views for the last 14 days', 'vsk-news-core' ); ?>">
			<?php foreach ( $data['series'] as $vsk_day => $vsk_count ) : ?>
				<?php $vsk_height = (int) round( $vsk_count / $vsk_series_max * 100 ); ?>
				<div class="vsk-bars__col" title="<?php echo esc_attr( wp_date( 'j M', strtotime( $vsk_day . ' 12:00:00' ) ) . ': ' . number_format_i18n( $vsk_count ) ); ?>">
					<span class="vsk-bars__value"><?php echo esc_html( number_format_i18n( $vsk_count ) ); ?></span>
					<span class="vsk-bars__bar" style="height: <?php echo esc_attr( (string) max( 2, $vsk_height ) ); ?>%"></span>
					<span class="vsk-bars__label"><?php echo esc_html( wp_date( 'j/n', strtotime( $vsk_day . ' 12:00:00' ) ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<div class="vsk-columns vsk-columns--three">
		<section class="vsk-card">
			<div class="vsk-card__head">
				<h2><?php esc_html_e( 'Trending', 'vsk-news-core' ); ?></h2>
				<nav class="vsk-segmented" aria-label="<?php esc_attr_e( 'Trending period', 'vsk-news-core' ); ?>">
					<?php foreach ( $vsk_period_labels as $vsk_key => $vsk_label ) : ?>
						<a href="
						<?php
						echo esc_url(
							add_query_arg(
								array(
									'page'   => 'vsk-news',
									'period' => $vsk_key,
								),
								admin_url( 'admin.php' )
							)
						);
						?>
									" class="<?php echo $vsk_key === $period ? 'is-active' : ''; ?>" <?php echo $vsk_key === $period ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $vsk_label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<?php if ( empty( $data['trending'] ) ) : ?>
				<p class="vsk-empty-inline"><?php esc_html_e( 'No views recorded for this period yet.', 'vsk-news-core' ); ?></p>
			<?php else : ?>
				<ol class="vsk-list vsk-list--ranked">
					<?php foreach ( $data['trending'] as $vsk_row ) : ?>
						<li class="vsk-list__item">
							<a class="vsk-row-title" href="<?php echo esc_url( (string) get_edit_post_link( $vsk_row['post'] ) ); ?>"><?php echo esc_html( get_the_title( $vsk_row['post'] ) ); ?></a>
							<span class="vsk-pill"><?php echo esc_html( number_format_i18n( $vsk_row['views'] ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<a class="vsk-card__more" href="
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
			"><?php esc_html_e( 'Full rankings →', 'vsk-news-core' ); ?></a>
		</section>

		<section class="vsk-card">
			<div class="vsk-card__head"><h2><?php esc_html_e( 'Recently published', 'vsk-news-core' ); ?></h2></div>
			<?php
			$vsk_posts      = $data['recent'];
			$vsk_date_field = 'date';
			require __DIR__ . '/partials-post-table.php';
			?>
			<a class="vsk-card__more" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>"><?php esc_html_e( 'All articles →', 'vsk-news-core' ); ?></a>
		</section>

		<section class="vsk-card">
			<div class="vsk-card__head"><h2><?php esc_html_e( 'Recently updated', 'vsk-news-core' ); ?></h2></div>
			<?php
			$vsk_posts      = $data['updated'];
			$vsk_date_field = 'modified';
			require __DIR__ . '/partials-post-table.php';
			?>
			<a class="vsk-card__more" href="<?php echo esc_url( admin_url( 'edit.php?orderby=modified&order=desc' ) ); ?>"><?php esc_html_e( 'All articles →', 'vsk-news-core' ); ?></a>
		</section>
	</div>
</div>
