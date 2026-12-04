<?php
/**
 * Breaking news list.
 *
 * @package VSK\NewsCore
 *
 * @var array<int, array<string, mixed>> $items
 * @var int                              $now
 * @var string|false                     $error
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\Breaking_News;
use VSK\NewsCore\Renderer;

$vsk_title         = __( 'Breaking News', 'vsk-news-core' );
$vsk_subtitle      = __( 'Headlines shown in the breaking news ticker. Drag rows to change display order.', 'vsk-news-core' );
$vsk_actions       = array(
	array(
		'label'   => __( 'Add headline', 'vsk-news-core' ),
		'url'     => add_query_arg(
			array(
				'page'   => Breaking_News::PAGE,
				'action' => 'new',
			),
			admin_url( 'admin.php' )
		),
		'primary' => true,
	),
);
$vsk_status_labels = array(
	'active'    => __( 'Live', 'vsk-news-core' ),
	'scheduled' => __( 'Scheduled', 'vsk-news-core' ),
	'expired'   => __( 'Expired', 'vsk-news-core' ),
	'disabled'  => __( 'Disabled', 'vsk-news-core' ),
);
?>
<div class="wrap vsk-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( $error ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<section class="vsk-card">
		<div class="vsk-card__head">
			<h2><?php esc_html_e( 'Live preview', 'vsk-news-core' ); ?></h2>
			<span class="vsk-muted"><?php esc_html_e( 'Shows headlines that are live right now.', 'vsk-news-core' ); ?></span>
		</div>
		<div class="vsk-preview">
			<?php
			$vsk_preview = Renderer::breaking_news( array() );
			echo $vsk_preview ? $vsk_preview : '<p class="vsk-muted">' . esc_html__( 'No live headlines. The ticker is hidden on the website.', 'vsk-news-core' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer output is escaped.
			?>
		</div>
	</section>

	<section class="vsk-card">
		<div class="vsk-card__head">
			<h2><?php esc_html_e( 'All headlines', 'vsk-news-core' ); ?></h2>
			<label class="vsk-search">
				<span class="screen-reader-text"><?php esc_html_e( 'Filter headlines', 'vsk-news-core' ); ?></span>
				<input type="search" class="vsk-table-filter" data-target="#vsk-bn-table" placeholder="<?php esc_attr_e( 'Filter headlines…', 'vsk-news-core' ); ?>" />
			</label>
		</div>

		<?php if ( empty( $items ) ) : ?>
			<div class="vsk-empty">
				<span class="dashicons dashicons-megaphone" aria-hidden="true"></span>
				<h3><?php esc_html_e( 'No breaking news yet', 'vsk-news-core' ); ?></h3>
				<p><?php esc_html_e( 'Add your first headline, or tick "Breaking news" while editing an article.', 'vsk-news-core' ); ?></p>
				<a class="vsk-btn vsk-btn--primary" href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'page'   => Breaking_News::PAGE,
							'action' => 'new',
						),
						admin_url( 'admin.php' )
					)
				);
				?>
															"><?php esc_html_e( 'Add headline', 'vsk-news-core' ); ?></a>
			</div>
		<?php else : ?>
			<table class="vsk-table" id="vsk-bn-table" data-sortable="breaking">
				<thead>
					<tr>
						<th class="vsk-col-handle"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'vsk-news-core' ); ?></span></th>
						<th><?php esc_html_e( 'Headline', 'vsk-news-core' ); ?></th>
						<th><?php esc_html_e( 'Link', 'vsk-news-core' ); ?></th>
						<th><?php esc_html_e( 'Schedule', 'vsk-news-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'vsk-news-core' ); ?></th>
						<th class="vsk-col-actions"><?php esc_html_e( 'Actions', 'vsk-news-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $items as $vsk_item ) : ?>
					<?php
					$vsk_status = Breaking_News::status( $vsk_item, $now );
					$vsk_link   = Breaking_News::resolve_url( $vsk_item );
					$vsk_edit   = add_query_arg(
						array(
							'page'   => Breaking_News::PAGE,
							'action' => 'edit',
							'id'     => $vsk_item['id'],
						),
						admin_url( 'admin.php' )
					);
					$vsk_toggle = wp_nonce_url(
						add_query_arg(
							array(
								'action'  => 'vsk_bn_toggle',
								'id'      => $vsk_item['id'],
								'enabled' => $vsk_item['enabled'] ? '0' : '1',
							),
							admin_url( 'admin-post.php' )
						),
						'vsk_bn_toggle_' . $vsk_item['id']
					);
					$vsk_delete = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'vsk_bn_delete',
								'id'     => $vsk_item['id'],
							),
							admin_url( 'admin-post.php' )
						),
						'vsk_bn_delete_' . $vsk_item['id']
					);
					?>
					<tr data-id="<?php echo esc_attr( (string) $vsk_item['id'] ); ?>">
						<td class="vsk-col-handle"><span class="vsk-handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'vsk-news-core' ); ?>" aria-hidden="true"></span></td>
						<td>
							<a class="vsk-row-title" href="<?php echo esc_url( $vsk_edit ); ?>"><?php echo esc_html( $vsk_item['headline'] ); ?></a>
							<?php if ( $vsk_item['source_post'] ) : ?>
								<span class="vsk-tag"><?php esc_html_e( 'From article', 'vsk-news-core' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $vsk_item['post_id'] ) : ?>
								<span class="vsk-tag"><?php esc_html_e( 'Article', 'vsk-news-core' ); ?></span>
							<?php elseif ( $vsk_item['url'] ) : ?>
								<span class="vsk-tag vsk-tag--ext"><?php esc_html_e( 'External', 'vsk-news-core' ); ?></span>
							<?php endif; ?>
							<?php if ( $vsk_link ) : ?>
								<a href="<?php echo esc_url( $vsk_link ); ?>" target="_blank" rel="noopener noreferrer" class="vsk-muted"><?php echo esc_html( wp_html_excerpt( rawurldecode( (string) wp_parse_url( $vsk_link, PHP_URL_HOST ) . (string) wp_parse_url( $vsk_link, PHP_URL_PATH ) ), 60, '…' ) ); ?></a>
							<?php else : ?>
								<span class="vsk-muted">—</span>
							<?php endif; ?>
						</td>
						<td class="vsk-muted">
							<?php
							echo esc_html( $vsk_item['start'] ? wp_date( 'd M Y, H:i', $vsk_item['start'] ) : __( 'Now', 'vsk-news-core' ) );
							echo ' → ';
							echo esc_html( $vsk_item['end'] ? wp_date( 'd M Y, H:i', $vsk_item['end'] ) : __( 'No end', 'vsk-news-core' ) );
							?>
						</td>
						<td><span class="vsk-status vsk-status--<?php echo esc_attr( $vsk_status ); ?>"><?php echo esc_html( $vsk_status_labels[ $vsk_status ] ); ?></span></td>
						<td class="vsk-col-actions">
							<a class="vsk-btn vsk-btn--small" href="<?php echo esc_url( $vsk_edit ); ?>"><?php esc_html_e( 'Edit', 'vsk-news-core' ); ?></a>
							<a class="vsk-btn vsk-btn--small" href="<?php echo esc_url( $vsk_toggle ); ?>"><?php echo esc_html( $vsk_item['enabled'] ? __( 'Disable', 'vsk-news-core' ) : __( 'Enable', 'vsk-news-core' ) ); ?></a>
							<a class="vsk-btn vsk-btn--small vsk-btn--danger" href="<?php echo esc_url( $vsk_delete ); ?>" data-vsk-confirm="<?php esc_attr_e( 'Delete this headline permanently?', 'vsk-news-core' ); ?>"><?php esc_html_e( 'Delete', 'vsk-news-core' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="vsk-sort-status vsk-muted" aria-live="polite"></p>
		<?php endif; ?>
	</section>
</div>
