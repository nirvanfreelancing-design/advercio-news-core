<?php
/**
 * Breaking news add/edit form.
 *
 * @package Advercio\NewsCore
 *
 * @var array<string, mixed>|null $item
 * @var string|false              $error
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\Breaking_News;

$advercio_is_edit  = is_array( $item );
$advercio_item     = $advercio_is_edit ? $item : array(
	'id'       => 0,
	'headline' => '',
	'post_id'  => 0,
	'url'      => '',
	'start'    => 0,
	'end'      => 0,
	'enabled'  => true,
	'priority' => count( Breaking_News::all_items() ),
);
$advercio_title    = $advercio_is_edit ? __( 'Edit Breaking News', 'advercio-news-core' ) : __( 'Add Breaking News', 'advercio-news-core' );
$advercio_subtitle = __( 'Times use the site timezone set in Settings → General.', 'advercio-news-core' );
$advercio_actions  = array(
	array(
		'label' => __( '← Back to list', 'advercio-news-core' ),
		'url'   => add_query_arg( 'page', Breaking_News::PAGE, admin_url( 'admin.php' ) ),
	),
);
$advercio_linked   = $advercio_item['post_id'] ? get_post( (int) $advercio_item['post_id'] ) : null;
$advercio_recent   = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => array( 'publish', 'future' ),
		'posts_per_page' => 30,
		'no_found_rows'  => true,
	)
);
?>
<div class="wrap advercio-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( $error ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advercio-card advercio-form">
		<input type="hidden" name="action" value="advercio_bn_save" />
		<input type="hidden" name="id" value="<?php echo esc_attr( (string) $advercio_item['id'] ); ?>" />
		<?php wp_nonce_field( 'advercio_bn_save' ); ?>

		<div class="advercio-form__row">
			<label for="advercio-headline"><?php esc_html_e( 'Headline', 'advercio-news-core' ); ?> <span class="advercio-required">*</span></label>
			<input type="text" id="advercio-headline" name="headline" required maxlength="<?php echo esc_attr( (string) Breaking_News::MAX_HEADLINE ); ?>" value="<?php echo esc_attr( $advercio_item['headline'] ); ?>" class="large-text" />
		</div>

		<div class="advercio-form__grid">
			<div class="advercio-form__row">
				<label for="advercio-post-id"><?php esc_html_e( 'Link to article', 'advercio-news-core' ); ?></label>
				<select id="advercio-post-id" name="post_id" class="advercio-post-select">
					<option value="0"><?php esc_html_e( '— No article —', 'advercio-news-core' ); ?></option>
					<?php if ( $advercio_linked && ! in_array( $advercio_linked->ID, array_map( 'intval', wp_list_pluck( $advercio_recent, 'ID' ) ), true ) ) : ?>
						<option value="<?php echo esc_attr( (string) $advercio_linked->ID ); ?>" selected><?php echo esc_html( get_the_title( $advercio_linked ) ); ?></option>
					<?php endif; ?>
					<?php foreach ( $advercio_recent as $advercio_post ) : ?>
						<option value="<?php echo esc_attr( (string) $advercio_post->ID ); ?>" <?php selected( (int) $advercio_item['post_id'], $advercio_post->ID ); ?>><?php echo esc_html( get_the_title( $advercio_post ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="search" class="advercio-post-search" data-select="#advercio-post-id" placeholder="<?php esc_attr_e( 'Search older articles…', 'advercio-news-core' ); ?>" />
				<p class="description"><?php esc_html_e( 'An article link takes precedence over the external URL.', 'advercio-news-core' ); ?></p>
			</div>
			<div class="advercio-form__row">
				<label for="advercio-url"><?php esc_html_e( 'External URL', 'advercio-news-core' ); ?></label>
				<input type="url" id="advercio-url" name="url" value="<?php echo esc_attr( $advercio_item['url'] ); ?>" placeholder="https://" class="regular-text" />
			</div>
			<div class="advercio-form__row">
				<label for="advercio-start"><?php esc_html_e( 'Start', 'advercio-news-core' ); ?></label>
				<input type="datetime-local" id="advercio-start" name="start" value="<?php echo esc_attr( Breaking_News::format_local_datetime( (int) $advercio_item['start'] ) ); ?>" />
				<p class="description"><?php esc_html_e( 'Empty = show immediately.', 'advercio-news-core' ); ?></p>
			</div>
			<div class="advercio-form__row">
				<label for="advercio-end"><?php esc_html_e( 'End', 'advercio-news-core' ); ?></label>
				<input type="datetime-local" id="advercio-end" name="end" value="<?php echo esc_attr( Breaking_News::format_local_datetime( (int) $advercio_item['end'] ) ); ?>" />
				<p class="description"><?php esc_html_e( 'Empty = no end date.', 'advercio-news-core' ); ?></p>
			</div>
			<div class="advercio-form__row">
				<label for="advercio-priority"><?php esc_html_e( 'Display priority', 'advercio-news-core' ); ?></label>
				<input type="number" id="advercio-priority" name="priority" min="0" max="9999" value="<?php echo esc_attr( (string) $advercio_item['priority'] ); ?>" class="small-text" />
				<p class="description"><?php esc_html_e( 'Lower numbers are shown first.', 'advercio-news-core' ); ?></p>
			</div>
			<div class="advercio-form__row">
				<span class="advercio-form__label"><?php esc_html_e( 'Status', 'advercio-news-core' ); ?></span>
				<label><input type="checkbox" name="enabled" value="1" <?php checked( $advercio_item['enabled'] ); ?> /> <?php esc_html_e( 'Enabled', 'advercio-news-core' ); ?></label>
			</div>
		</div>

		<div class="advercio-form__actions">
			<button type="submit" class="advercio-btn advercio-btn--primary"><?php echo esc_html( $advercio_is_edit ? __( 'Update headline', 'advercio-news-core' ) : __( 'Add headline', 'advercio-news-core' ) ); ?></button>
			<a class="advercio-btn advercio-btn--ghost" href="<?php echo esc_url( add_query_arg( 'page', Breaking_News::PAGE, admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Cancel', 'advercio-news-core' ); ?></a>
		</div>
	</form>
</div>
