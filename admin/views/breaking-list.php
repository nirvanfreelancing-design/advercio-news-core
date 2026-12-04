<?php
/**
 * Breaking news list.
 *
 * @package Advercio\NewsCore
 *
 * @var array<int, array<string, mixed>> $items
 * @var int                              $now
 * @var string|false                     $error
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\Breaking_News;
use Advercio\NewsCore\Renderer;

$advercio_title         = __( 'Breaking News', 'advercio-news-core' );
$advercio_subtitle      = __( 'Headlines shown in the breaking news ticker. Drag rows to change display order.', 'advercio-news-core' );
$advercio_actions       = array(
	array(
		'label'   => __( 'Add headline', 'advercio-news-core' ),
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
$advercio_status_labels = array(
	'active'    => __( 'Live', 'advercio-news-core' ),
	'scheduled' => __( 'Scheduled', 'advercio-news-core' ),
	'expired'   => __( 'Expired', 'advercio-news-core' ),
	'disabled'  => __( 'Disabled', 'advercio-news-core' ),
);
?>
<div class="wrap advercio-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( $error ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<section class="advercio-card">
		<div class="advercio-card__head">
			<h2><?php esc_html_e( 'Live preview', 'advercio-news-core' ); ?></h2>
			<span class="advercio-muted"><?php esc_html_e( 'Shows headlines that are live right now.', 'advercio-news-core' ); ?></span>
		</div>
		<div class="advercio-preview">
			<?php
			$advercio_preview = Renderer::breaking_news( array() );
			echo $advercio_preview ? $advercio_preview : '<p class="advercio-muted">' . esc_html__( 'No live headlines. The ticker is hidden on the website.', 'advercio-news-core' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer output is escaped.
			?>
		</div>
	</section>

	<section class="advercio-card">
		<div class="advercio-card__head">
			<h2><?php esc_html_e( 'All headlines', 'advercio-news-core' ); ?></h2>
			<label class="advercio-search">
				<span class="screen-reader-text"><?php esc_html_e( 'Filter headlines', 'advercio-news-core' ); ?></span>
				<input type="search" class="advercio-table-filter" data-target="#advercio-bn-table" placeholder="<?php esc_attr_e( 'Filter headlines…', 'advercio-news-core' ); ?>" />
			</label>
		</div>

		<?php if ( empty( $items ) ) : ?>
			<div class="advercio-empty">
				<span class="dashicons dashicons-megaphone" aria-hidden="true"></span>
				<h3><?php esc_html_e( 'No breaking news yet', 'advercio-news-core' ); ?></h3>
				<p><?php esc_html_e( 'Add your first headline, or tick "Breaking news" while editing an article.', 'advercio-news-core' ); ?></p>
				<a class="advercio-btn advercio-btn--primary" href="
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
															"><?php esc_html_e( 'Add headline', 'advercio-news-core' ); ?></a>
			</div>
		<?php else : ?>
			<table class="advercio-table" id="advercio-bn-table" data-sortable="breaking">
				<thead>
					<tr>
						<th class="advercio-col-handle"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'advercio-news-core' ); ?></span></th>
						<th><?php esc_html_e( 'Headline', 'advercio-news-core' ); ?></th>
						<th><?php esc_html_e( 'Link', 'advercio-news-core' ); ?></th>
						<th><?php esc_html_e( 'Schedule', 'advercio-news-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'advercio-news-core' ); ?></th>
						<th class="advercio-col-actions"><?php esc_html_e( 'Actions', 'advercio-news-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $items as $advercio_item ) : ?>
					<?php
					$advercio_status = Breaking_News::status( $advercio_item, $now );
					$advercio_link   = Breaking_News::resolve_url( $advercio_item );
					$advercio_edit   = add_query_arg(
						array(
							'page'   => Breaking_News::PAGE,
							'action' => 'edit',
							'id'     => $advercio_item['id'],
						),
						admin_url( 'admin.php' )
					);
					$advercio_toggle = wp_nonce_url(
						add_query_arg(
							array(
								'action'  => 'advercio_bn_toggle',
								'id'      => $advercio_item['id'],
								'enabled' => $advercio_item['enabled'] ? '0' : '1',
							),
							admin_url( 'admin-post.php' )
						),
						'advercio_bn_toggle_' . $advercio_item['id']
					);
					$advercio_delete = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'advercio_bn_delete',
								'id'     => $advercio_item['id'],
							),
							admin_url( 'admin-post.php' )
						),
						'advercio_bn_delete_' . $advercio_item['id']
					);
					?>
					<tr data-id="<?php echo esc_attr( (string) $advercio_item['id'] ); ?>">
						<td class="advercio-col-handle"><span class="advercio-handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'advercio-news-core' ); ?>" aria-hidden="true"></span></td>
						<td>
							<a class="advercio-row-title" href="<?php echo esc_url( $advercio_edit ); ?>"><?php echo esc_html( $advercio_item['headline'] ); ?></a>
							<?php if ( $advercio_item['source_post'] ) : ?>
								<span class="advercio-tag"><?php esc_html_e( 'From article', 'advercio-news-core' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $advercio_item['post_id'] ) : ?>
								<span class="advercio-tag"><?php esc_html_e( 'Article', 'advercio-news-core' ); ?></span>
							<?php elseif ( $advercio_item['url'] ) : ?>
								<span class="advercio-tag advercio-tag--ext"><?php esc_html_e( 'External', 'advercio-news-core' ); ?></span>
							<?php endif; ?>
							<?php if ( $advercio_link ) : ?>
								<a href="<?php echo esc_url( $advercio_link ); ?>" target="_blank" rel="noopener noreferrer" class="advercio-muted"><?php echo esc_html( wp_html_excerpt( rawurldecode( (string) wp_parse_url( $advercio_link, PHP_URL_HOST ) . (string) wp_parse_url( $advercio_link, PHP_URL_PATH ) ), 60, '…' ) ); ?></a>
							<?php else : ?>
								<span class="advercio-muted">—</span>
							<?php endif; ?>
						</td>
						<td class="advercio-muted">
							<?php
							echo esc_html( $advercio_item['start'] ? wp_date( 'd M Y, H:i', $advercio_item['start'] ) : __( 'Now', 'advercio-news-core' ) );
							echo ' → ';
							echo esc_html( $advercio_item['end'] ? wp_date( 'd M Y, H:i', $advercio_item['end'] ) : __( 'No end', 'advercio-news-core' ) );
							?>
						</td>
						<td><span class="advercio-status advercio-status--<?php echo esc_attr( $advercio_status ); ?>"><?php echo esc_html( $advercio_status_labels[ $advercio_status ] ); ?></span></td>
						<td class="advercio-col-actions">
							<a class="advercio-btn advercio-btn--small" href="<?php echo esc_url( $advercio_edit ); ?>"><?php esc_html_e( 'Edit', 'advercio-news-core' ); ?></a>
							<a class="advercio-btn advercio-btn--small" href="<?php echo esc_url( $advercio_toggle ); ?>"><?php echo esc_html( $advercio_item['enabled'] ? __( 'Disable', 'advercio-news-core' ) : __( 'Enable', 'advercio-news-core' ) ); ?></a>
							<a class="advercio-btn advercio-btn--small advercio-btn--danger" href="<?php echo esc_url( $advercio_delete ); ?>" data-advercio-confirm="<?php esc_attr_e( 'Delete this headline permanently?', 'advercio-news-core' ); ?>"><?php esc_html_e( 'Delete', 'advercio-news-core' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="advercio-sort-status advercio-muted" aria-live="polite"></p>
		<?php endif; ?>
	</section>
</div>
