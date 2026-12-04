<?php
/**
 * Featured news manager.
 *
 * @package VSK\NewsCore
 *
 * @var string     $search
 * @var \WP_Post[] $results
 * @var \WP_Post[] $featured
 * @var int        $now
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\Breaking_News;
use VSK\NewsCore\Featured_News;
use VSK\NewsCore\News_Labels;

$vsk_title    = __( 'Featured News', 'vsk-news-core' );
$vsk_subtitle = __( 'Choose and order the articles shown in featured sections.', 'vsk-news-core' );
$vsk_actions  = array();
?>
<div class="wrap vsk-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<div class="vsk-columns">
		<section class="vsk-card vsk-columns__main">
			<div class="vsk-card__head">
				<h2><?php esc_html_e( 'Featured articles', 'vsk-news-core' ); ?></h2>
				<span class="vsk-muted"><?php esc_html_e( 'Drag to reorder. Expired or disabled articles are kept but not shown.', 'vsk-news-core' ); ?></span>
			</div>

			<?php if ( empty( $featured ) ) : ?>
				<div class="vsk-empty">
					<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
					<h3><?php esc_html_e( 'No featured articles', 'vsk-news-core' ); ?></h3>
					<p><?php esc_html_e( 'Search for articles on the right and add them here.', 'vsk-news-core' ); ?></p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="vsk_featured_update" />
					<input type="hidden" name="order" value="" class="vsk-order-field" />
					<?php wp_nonce_field( 'vsk_featured_update' ); ?>
					<table class="vsk-table" id="vsk-featured-table" data-sortable="featured">
						<thead>
							<tr>
								<th class="vsk-col-handle"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'vsk-news-core' ); ?></span></th>
								<th><?php esc_html_e( 'Article', 'vsk-news-core' ); ?></th>
								<th><?php esc_html_e( 'Expires', 'vsk-news-core' ); ?></th>
								<th><?php esc_html_e( 'Status', 'vsk-news-core' ); ?></th>
								<th class="vsk-col-actions"><?php esc_html_e( 'Actions', 'vsk-news-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $featured as $vsk_post ) : ?>
							<?php
							$vsk_status = Featured_News::status( $vsk_post->ID );
							$vsk_expiry = (int) get_post_meta( $vsk_post->ID, Featured_News::META_EXPIRY, true );
							if ( 'disabled' === $vsk_status ) {
								$vsk_state = array( 'disabled', __( 'Disabled', 'vsk-news-core' ) );
							} elseif ( $vsk_expiry && $vsk_expiry <= $now ) {
								$vsk_state = array( 'expired', __( 'Expired', 'vsk-news-core' ) );
							} elseif ( 'publish' !== $vsk_post->post_status ) {
								$vsk_state = array( 'scheduled', __( 'Not published', 'vsk-news-core' ) );
							} else {
								$vsk_state = array( 'active', __( 'Live', 'vsk-news-core' ) );
							}
							$vsk_toggle = wp_nonce_url(
								add_query_arg(
									array(
										'action'  => 'vsk_featured_toggle',
										'id'      => $vsk_post->ID,
										'enabled' => 'disabled' === $vsk_status ? '1' : '0',
									),
									admin_url( 'admin-post.php' )
								),
								'vsk_featured_toggle_' . $vsk_post->ID
							);
							$vsk_remove = wp_nonce_url(
								add_query_arg(
									array(
										'action' => 'vsk_featured_remove',
										'id'     => $vsk_post->ID,
									),
									admin_url( 'admin-post.php' )
								),
								'vsk_featured_remove_' . $vsk_post->ID
							);
							?>
							<tr data-id="<?php echo esc_attr( (string) $vsk_post->ID ); ?>">
								<td class="vsk-col-handle"><span class="vsk-handle dashicons dashicons-menu" aria-hidden="true"></span></td>
								<td class="vsk-article-cell">
									<?php if ( has_post_thumbnail( $vsk_post ) ) : ?>
										<?php echo get_the_post_thumbnail( $vsk_post, array( 56, 56 ), array( 'class' => 'vsk-thumb' ) ); ?>
									<?php endif; ?>
									<div>
										<a class="vsk-row-title" href="<?php echo esc_url( (string) get_edit_post_link( $vsk_post ) ); ?>"><?php echo esc_html( get_the_title( $vsk_post ) ); ?></a>
										<div class="vsk-muted">
											<?php echo wp_kses_post( News_Labels::badge_html( $vsk_post->ID ) ); ?>
											<?php echo esc_html( get_the_date( '', $vsk_post ) ); ?>
											· <a href="<?php echo esc_url( (string) get_permalink( $vsk_post ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview', 'vsk-news-core' ); ?></a>
										</div>
									</div>
								</td>
								<td>
									<label class="screen-reader-text" for="vsk-exp-<?php echo esc_attr( (string) $vsk_post->ID ); ?>"><?php esc_html_e( 'Expiry date', 'vsk-news-core' ); ?></label>
									<input type="datetime-local" id="vsk-exp-<?php echo esc_attr( (string) $vsk_post->ID ); ?>" name="expiry[<?php echo esc_attr( (string) $vsk_post->ID ); ?>]" value="<?php echo esc_attr( Breaking_News::format_local_datetime( $vsk_expiry ) ); ?>" />
								</td>
								<td><span class="vsk-status vsk-status--<?php echo esc_attr( $vsk_state[0] ); ?>"><?php echo esc_html( $vsk_state[1] ); ?></span></td>
								<td class="vsk-col-actions">
									<a class="vsk-btn vsk-btn--small" href="<?php echo esc_url( $vsk_toggle ); ?>"><?php echo esc_html( 'disabled' === $vsk_status ? __( 'Enable', 'vsk-news-core' ) : __( 'Disable', 'vsk-news-core' ) ); ?></a>
									<a class="vsk-btn vsk-btn--small vsk-btn--danger" href="<?php echo esc_url( $vsk_remove ); ?>" data-vsk-confirm="<?php esc_attr_e( 'Remove this article from featured news? The article itself is not deleted.', 'vsk-news-core' ); ?>"><?php esc_html_e( 'Remove', 'vsk-news-core' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p class="vsk-sort-status vsk-muted" aria-live="polite"></p>
					<div class="vsk-form__actions">
						<button type="submit" class="vsk-btn vsk-btn--primary"><?php esc_html_e( 'Save expiry dates', 'vsk-news-core' ); ?></button>
					</div>
				</form>
			<?php endif; ?>
		</section>

		<aside class="vsk-card vsk-columns__side">
			<div class="vsk-card__head"><h2><?php esc_html_e( 'Add articles', 'vsk-news-core' ); ?></h2></div>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="vsk-inline-form">
				<input type="hidden" name="page" value="<?php echo esc_attr( Featured_News::PAGE ); ?>" />
				<label class="screen-reader-text" for="vsk-search"><?php esc_html_e( 'Search articles', 'vsk-news-core' ); ?></label>
				<input type="search" id="vsk-search" name="vsk_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search articles…', 'vsk-news-core' ); ?>" />
				<button type="submit" class="vsk-btn"><?php esc_html_e( 'Search', 'vsk-news-core' ); ?></button>
			</form>

			<?php if ( '' !== $search ) : ?>
				<?php if ( empty( $results ) ) : ?>
					<p class="vsk-muted"><?php esc_html_e( 'No articles match your search.', 'vsk-news-core' ); ?></p>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="vsk_featured_add" />
						<?php wp_nonce_field( 'vsk_featured_add' ); ?>
						<ul class="vsk-checklist">
							<?php foreach ( $results as $vsk_post ) : ?>
								<?php $vsk_already = '' !== Featured_News::status( $vsk_post->ID ); ?>
								<li>
									<label>
										<input type="checkbox" name="post_ids[]" value="<?php echo esc_attr( (string) $vsk_post->ID ); ?>" <?php disabled( $vsk_already ); ?> />
										<?php echo esc_html( get_the_title( $vsk_post ) ); ?>
										<span class="vsk-muted"><?php echo esc_html( get_the_date( '', $vsk_post ) ); ?><?php echo $vsk_already ? ' · ' . esc_html__( 'already featured', 'vsk-news-core' ) : ''; ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
						<button type="submit" class="vsk-btn vsk-btn--primary"><?php esc_html_e( 'Add selected', 'vsk-news-core' ); ?></button>
					</form>
				<?php endif; ?>
			<?php else : ?>
				<p class="vsk-muted"><?php esc_html_e( 'Search by title or content, select one or more articles, then click "Add selected".', 'vsk-news-core' ); ?></p>
			<?php endif; ?>
		</aside>
	</div>
</div>
