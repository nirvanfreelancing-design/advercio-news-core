<?php
/**
 * Breaking news add/edit form.
 *
 * @package VSK\NewsCore
 *
 * @var array<string, mixed>|null $item
 * @var string|false              $error
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\Breaking_News;

$vsk_is_edit  = is_array( $item );
$vsk_item     = $vsk_is_edit ? $item : array(
	'id'       => 0,
	'headline' => '',
	'post_id'  => 0,
	'url'      => '',
	'start'    => 0,
	'end'      => 0,
	'enabled'  => true,
	'priority' => count( Breaking_News::all_items() ),
);
$vsk_title    = $vsk_is_edit ? __( 'Edit Breaking News', 'vsk-news-core' ) : __( 'Add Breaking News', 'vsk-news-core' );
$vsk_subtitle = __( 'Times use the site timezone set in Settings → General.', 'vsk-news-core' );
$vsk_actions  = array(
	array(
		'label' => __( '← Back to list', 'vsk-news-core' ),
		'url'   => add_query_arg( 'page', Breaking_News::PAGE, admin_url( 'admin.php' ) ),
	),
);
$vsk_linked   = $vsk_item['post_id'] ? get_post( (int) $vsk_item['post_id'] ) : null;
$vsk_recent   = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => array( 'publish', 'future' ),
		'posts_per_page' => 30,
		'no_found_rows'  => true,
	)
);
?>
<div class="wrap vsk-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>

	<?php if ( $error ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vsk-card vsk-form">
		<input type="hidden" name="action" value="vsk_bn_save" />
		<input type="hidden" name="id" value="<?php echo esc_attr( (string) $vsk_item['id'] ); ?>" />
		<?php wp_nonce_field( 'vsk_bn_save' ); ?>

		<div class="vsk-form__row">
			<label for="vsk-headline"><?php esc_html_e( 'Headline', 'vsk-news-core' ); ?> <span class="vsk-required">*</span></label>
			<input type="text" id="vsk-headline" name="headline" required maxlength="<?php echo esc_attr( (string) Breaking_News::MAX_HEADLINE ); ?>" value="<?php echo esc_attr( $vsk_item['headline'] ); ?>" class="large-text" />
		</div>

		<div class="vsk-form__grid">
			<div class="vsk-form__row">
				<label for="vsk-post-id"><?php esc_html_e( 'Link to article', 'vsk-news-core' ); ?></label>
				<select id="vsk-post-id" name="post_id" class="vsk-post-select">
					<option value="0"><?php esc_html_e( '— No article —', 'vsk-news-core' ); ?></option>
					<?php if ( $vsk_linked && ! in_array( $vsk_linked->ID, array_map( 'intval', wp_list_pluck( $vsk_recent, 'ID' ) ), true ) ) : ?>
						<option value="<?php echo esc_attr( (string) $vsk_linked->ID ); ?>" selected><?php echo esc_html( get_the_title( $vsk_linked ) ); ?></option>
					<?php endif; ?>
					<?php foreach ( $vsk_recent as $vsk_post ) : ?>
						<option value="<?php echo esc_attr( (string) $vsk_post->ID ); ?>" <?php selected( (int) $vsk_item['post_id'], $vsk_post->ID ); ?>><?php echo esc_html( get_the_title( $vsk_post ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="search" class="vsk-post-search" data-select="#vsk-post-id" placeholder="<?php esc_attr_e( 'Search older articles…', 'vsk-news-core' ); ?>" />
				<p class="description"><?php esc_html_e( 'An article link takes precedence over the external URL.', 'vsk-news-core' ); ?></p>
			</div>
			<div class="vsk-form__row">
				<label for="vsk-url"><?php esc_html_e( 'External URL', 'vsk-news-core' ); ?></label>
				<input type="url" id="vsk-url" name="url" value="<?php echo esc_attr( $vsk_item['url'] ); ?>" placeholder="https://" class="regular-text" />
			</div>
			<div class="vsk-form__row">
				<label for="vsk-start"><?php esc_html_e( 'Start', 'vsk-news-core' ); ?></label>
				<input type="datetime-local" id="vsk-start" name="start" value="<?php echo esc_attr( Breaking_News::format_local_datetime( (int) $vsk_item['start'] ) ); ?>" />
				<p class="description"><?php esc_html_e( 'Empty = show immediately.', 'vsk-news-core' ); ?></p>
			</div>
			<div class="vsk-form__row">
				<label for="vsk-end"><?php esc_html_e( 'End', 'vsk-news-core' ); ?></label>
				<input type="datetime-local" id="vsk-end" name="end" value="<?php echo esc_attr( Breaking_News::format_local_datetime( (int) $vsk_item['end'] ) ); ?>" />
				<p class="description"><?php esc_html_e( 'Empty = no end date.', 'vsk-news-core' ); ?></p>
			</div>
			<div class="vsk-form__row">
				<label for="vsk-priority"><?php esc_html_e( 'Display priority', 'vsk-news-core' ); ?></label>
				<input type="number" id="vsk-priority" name="priority" min="0" max="9999" value="<?php echo esc_attr( (string) $vsk_item['priority'] ); ?>" class="small-text" />
				<p class="description"><?php esc_html_e( 'Lower numbers are shown first.', 'vsk-news-core' ); ?></p>
			</div>
			<div class="vsk-form__row">
				<span class="vsk-form__label"><?php esc_html_e( 'Status', 'vsk-news-core' ); ?></span>
				<label><input type="checkbox" name="enabled" value="1" <?php checked( $vsk_item['enabled'] ); ?> /> <?php esc_html_e( 'Enabled', 'vsk-news-core' ); ?></label>
			</div>
		</div>

		<div class="vsk-form__actions">
			<button type="submit" class="vsk-btn vsk-btn--primary"><?php echo esc_html( $vsk_is_edit ? __( 'Update headline', 'vsk-news-core' ) : __( 'Add headline', 'vsk-news-core' ) ); ?></button>
			<a class="vsk-btn vsk-btn--ghost" href="<?php echo esc_url( add_query_arg( 'page', Breaking_News::PAGE, admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Cancel', 'vsk-news-core' ); ?></a>
		</div>
	</form>
</div>
