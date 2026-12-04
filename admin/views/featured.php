<?php
/**
 * Featured news manager.
 *
 * @package Advercio\NewsCore
 *
 * @var string     $search
 * @var \WP_Post[] $results
 * @var \WP_Post[] $featured
 * @var int        $now
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\Breaking_News;
use Advercio\NewsCore\Featured_News;
use Advercio\NewsCore\News_Labels;

$advercio_title    = __( 'Featured News', 'advercio-news-core' );
$advercio_subtitle = __( 'Choose and order the articles shown in featured sections.', 'advercio-news-core' );
$advercio_actions  = array();
?>
<div class="wrap advercio-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<div class="advercio-columns">
		<section class="advercio-card advercio-columns__main">
			<div class="advercio-card__head">
				<h2><?php esc_html_e( 'Featured articles', 'advercio-news-core' ); ?></h2>
				<span class="advercio-muted"><?php esc_html_e( 'Drag to reorder. Expired or disabled articles are kept but not shown.', 'advercio-news-core' ); ?></span>
			</div>

			<?php if ( empty( $featured ) ) : ?>
				<div class="advercio-empty">
					<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
					<h3><?php esc_html_e( 'No featured articles', 'advercio-news-core' ); ?></h3>
					<p><?php esc_html_e( 'Search for articles on the right and add them here.', 'advercio-news-core' ); ?></p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="advercio_featured_update" />
					<input type="hidden" name="order" value="" class="advercio-order-field" />
					<?php wp_nonce_field( 'advercio_featured_update' ); ?>
					<table class="advercio-table" id="advercio-featured-table" data-sortable="featured">
						<thead>
							<tr>
								<th class="advercio-col-handle"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'advercio-news-core' ); ?></span></th>
								<th><?php esc_html_e( 'Article', 'advercio-news-core' ); ?></th>
								<th><?php esc_html_e( 'Expires', 'advercio-news-core' ); ?></th>
								<th><?php esc_html_e( 'Status', 'advercio-news-core' ); ?></th>
								<th class="advercio-col-actions"><?php esc_html_e( 'Actions', 'advercio-news-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $featured as $advercio_post ) : ?>
							<?php
							$advercio_status = Featured_News::status( $advercio_post->ID );
							$advercio_expiry = (int) get_post_meta( $advercio_post->ID, Featured_News::META_EXPIRY, true );
							if ( 'disabled' === $advercio_status ) {
								$advercio_state = array( 'disabled', __( 'Disabled', 'advercio-news-core' ) );
							} elseif ( $advercio_expiry && $advercio_expiry <= $now ) {
								$advercio_state = array( 'expired', __( 'Expired', 'advercio-news-core' ) );
							} elseif ( 'publish' !== $advercio_post->post_status ) {
								$advercio_state = array( 'scheduled', __( 'Not published', 'advercio-news-core' ) );
							} else {
								$advercio_state = array( 'active', __( 'Live', 'advercio-news-core' ) );
							}
							$advercio_toggle = wp_nonce_url(
								add_query_arg(
									array(
										'action'  => 'advercio_featured_toggle',
										'id'      => $advercio_post->ID,
										'enabled' => 'disabled' === $advercio_status ? '1' : '0',
									),
									admin_url( 'admin-post.php' )
								),
								'advercio_featured_toggle_' . $advercio_post->ID
							);
							$advercio_remove = wp_nonce_url(
								add_query_arg(
									array(
										'action' => 'advercio_featured_remove',
										'id'     => $advercio_post->ID,
									),
									admin_url( 'admin-post.php' )
								),
								'advercio_featured_remove_' . $advercio_post->ID
							);
							?>
							<tr data-id="<?php echo esc_attr( (string) $advercio_post->ID ); ?>">
								<td class="advercio-col-handle"><span class="advercio-handle dashicons dashicons-menu" aria-hidden="true"></span></td>
								<td class="advercio-article-cell">
									<?php if ( has_post_thumbnail( $advercio_post ) ) : ?>
										<?php echo get_the_post_thumbnail( $advercio_post, array( 56, 56 ), array( 'class' => 'advercio-thumb' ) ); ?>
									<?php endif; ?>
									<div>
										<a class="advercio-row-title" href="<?php echo esc_url( (string) get_edit_post_link( $advercio_post ) ); ?>"><?php echo esc_html( get_the_title( $advercio_post ) ); ?></a>
										<div class="advercio-muted">
											<?php echo wp_kses_post( News_Labels::badge_html( $advercio_post->ID ) ); ?>
											<?php echo esc_html( get_the_date( '', $advercio_post ) ); ?>
											· <a href="<?php echo esc_url( (string) get_permalink( $advercio_post ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview', 'advercio-news-core' ); ?></a>
										</div>
									</div>
								</td>
								<td>
									<label class="screen-reader-text" for="advercio-exp-<?php echo esc_attr( (string) $advercio_post->ID ); ?>"><?php esc_html_e( 'Expiry date', 'advercio-news-core' ); ?></label>
									<input type="datetime-local" id="advercio-exp-<?php echo esc_attr( (string) $advercio_post->ID ); ?>" name="expiry[<?php echo esc_attr( (string) $advercio_post->ID ); ?>]" value="<?php echo esc_attr( Breaking_News::format_local_datetime( $advercio_expiry ) ); ?>" />
								</td>
								<td><span class="advercio-status advercio-status--<?php echo esc_attr( $advercio_state[0] ); ?>"><?php echo esc_html( $advercio_state[1] ); ?></span></td>
								<td class="advercio-col-actions">
									<a class="advercio-btn advercio-btn--small" href="<?php echo esc_url( $advercio_toggle ); ?>"><?php echo esc_html( 'disabled' === $advercio_status ? __( 'Enable', 'advercio-news-core' ) : __( 'Disable', 'advercio-news-core' ) ); ?></a>
									<a class="advercio-btn advercio-btn--small advercio-btn--danger" href="<?php echo esc_url( $advercio_remove ); ?>" data-advercio-confirm="<?php esc_attr_e( 'Remove this article from featured news? The article itself is not deleted.', 'advercio-news-core' ); ?>"><?php esc_html_e( 'Remove', 'advercio-news-core' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p class="advercio-sort-status advercio-muted" aria-live="polite"></p>
					<div class="advercio-form__actions">
						<button type="submit" class="advercio-btn advercio-btn--primary"><?php esc_html_e( 'Save expiry dates', 'advercio-news-core' ); ?></button>
					</div>
				</form>
			<?php endif; ?>
		</section>

		<aside class="advercio-card advercio-columns__side">
			<div class="advercio-card__head"><h2><?php esc_html_e( 'Add articles', 'advercio-news-core' ); ?></h2></div>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="advercio-inline-form">
				<input type="hidden" name="page" value="<?php echo esc_attr( Featured_News::PAGE ); ?>" />
				<label class="screen-reader-text" for="advercio-search"><?php esc_html_e( 'Search articles', 'advercio-news-core' ); ?></label>
				<input type="search" id="advercio-search" name="advercio_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search articles…', 'advercio-news-core' ); ?>" />
				<button type="submit" class="advercio-btn"><?php esc_html_e( 'Search', 'advercio-news-core' ); ?></button>
			</form>

			<?php if ( '' !== $search ) : ?>
				<?php if ( empty( $results ) ) : ?>
					<p class="advercio-muted"><?php esc_html_e( 'No articles match your search.', 'advercio-news-core' ); ?></p>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="advercio_featured_add" />
						<?php wp_nonce_field( 'advercio_featured_add' ); ?>
						<ul class="advercio-checklist">
							<?php foreach ( $results as $advercio_post ) : ?>
								<?php $advercio_already = '' !== Featured_News::status( $advercio_post->ID ); ?>
								<li>
									<label>
										<input type="checkbox" name="post_ids[]" value="<?php echo esc_attr( (string) $advercio_post->ID ); ?>" <?php disabled( $advercio_already ); ?> />
										<?php echo esc_html( get_the_title( $advercio_post ) ); ?>
										<span class="advercio-muted"><?php echo esc_html( get_the_date( '', $advercio_post ) ); ?><?php echo $advercio_already ? ' · ' . esc_html__( 'already featured', 'advercio-news-core' ) : ''; ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
						<button type="submit" class="advercio-btn advercio-btn--primary"><?php esc_html_e( 'Add selected', 'advercio-news-core' ); ?></button>
					</form>
				<?php endif; ?>
			<?php else : ?>
				<p class="advercio-muted"><?php esc_html_e( 'Search by title or content, select one or more articles, then click "Add selected".', 'advercio-news-core' ); ?></p>
			<?php endif; ?>
		</aside>
	</div>
</div>
