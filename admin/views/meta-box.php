<?php
/**
 * Article details meta box.
 *
 * @package VSK\NewsCore
 *
 * @var \WP_Post                   $post
 * @var array<string, string>      $values
 * @var array<string, array>       $fields
 * @var int                        $reading_time
 * @var int                        $priority
 * @var string                     $featured
 * @var bool                       $breaking
 * @var \WP_Term|null              $label
 * @var \WP_Term[]|\WP_Error       $labels
 * @var bool                       $can_manage
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\Article_Meta;

wp_nonce_field( Article_Meta::NONCE_ACTION, Article_Meta::NONCE_FIELD );
?>
<div class="vsk-metabox">
	<div class="vsk-metabox__grid">
		<?php foreach ( $fields as $vsk_key => $vsk_field ) : ?>
			<?php $vsk_name = ltrim( $vsk_key, '_' ); ?>
			<p class="vsk-metabox__field<?php echo $vsk_field['multiline'] ? ' vsk-metabox__field--wide' : ''; ?>">
				<label for="<?php echo esc_attr( $vsk_name ); ?>"><?php echo esc_html( $vsk_field['label'] ); ?></label>
				<?php if ( $vsk_field['multiline'] ) : ?>
					<textarea id="<?php echo esc_attr( $vsk_name ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>" rows="2" maxlength="<?php echo esc_attr( (string) $vsk_field['max'] ); ?>" class="widefat"><?php echo esc_textarea( $values[ $vsk_key ] ); ?></textarea>
				<?php else : ?>
					<input type="text" id="<?php echo esc_attr( $vsk_name ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>" value="<?php echo esc_attr( $values[ $vsk_key ] ); ?>" maxlength="<?php echo esc_attr( (string) $vsk_field['max'] ); ?>" class="widefat" />
				<?php endif; ?>
			</p>
		<?php endforeach; ?>

		<p class="vsk-metabox__field">
			<label for="vsk_reading_time"><?php esc_html_e( 'Reading time (minutes)', 'vsk-news-core' ); ?></label>
			<input type="number" id="vsk_reading_time" name="vsk_reading_time" min="0" max="600" value="<?php echo esc_attr( get_post_meta( $post->ID, '_vsk_reading_time_auto', true ) ? '' : ( $reading_time ? (string) $reading_time : '' ) ); ?>" placeholder="<?php echo esc_attr( $reading_time ? (string) $reading_time : __( 'Auto', 'vsk-news-core' ) ); ?>" class="small-text" />
			<span class="description"><?php esc_html_e( 'Leave empty to calculate automatically.', 'vsk-news-core' ); ?></span>
		</p>

		<p class="vsk-metabox__field">
			<label for="vsk_priority"><?php esc_html_e( 'Editorial priority', 'vsk-news-core' ); ?></label>
			<select id="vsk_priority" name="vsk_priority">
				<?php foreach ( Article_Meta::priority_labels() as $vsk_value => $vsk_label_text ) : ?>
					<option value="<?php echo esc_attr( (string) $vsk_value ); ?>" <?php selected( $priority, $vsk_value ); ?>><?php echo esc_html( $vsk_label_text ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="vsk-metabox__field">
			<label for="vsk_label"><?php esc_html_e( 'Editorial label', 'vsk-news-core' ); ?></label>
			<select id="vsk_label" name="vsk_label">
				<option value="0"><?php esc_html_e( '— None —', 'vsk-news-core' ); ?></option>
				<?php if ( ! is_wp_error( $labels ) ) : ?>
					<?php foreach ( $labels as $vsk_term ) : ?>
						<option value="<?php echo esc_attr( (string) $vsk_term->term_id ); ?>" <?php selected( $label ? $label->term_id : 0, $vsk_term->term_id ); ?>><?php echo esc_html( $vsk_term->name ); ?></option>
					<?php endforeach; ?>
				<?php endif; ?>
			</select>
		</p>
	</div>

	<fieldset class="vsk-metabox__status">
		<legend><?php esc_html_e( 'Placement', 'vsk-news-core' ); ?></legend>
		<?php if ( $can_manage ) : ?>
			<label><input type="checkbox" name="vsk_featured" value="1" <?php checked( '' !== $featured ); ?> /> <?php esc_html_e( 'Featured article', 'vsk-news-core' ); ?></label>
			<?php if ( 'disabled' === $featured ) : ?>
				<span class="description"><?php esc_html_e( '(currently disabled in Featured News manager)', 'vsk-news-core' ); ?></span>
			<?php endif; ?>
			<br />
			<label><input type="checkbox" name="vsk_breaking" value="1" <?php checked( $breaking ); ?> /> <?php esc_html_e( 'Breaking news (adds this article to the breaking news ticker)', 'vsk-news-core' ); ?></label>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Only editors can change featured and breaking status.', 'vsk-news-core' ); ?></p>
			<p><?php echo esc_html( '' !== $featured ? __( 'Featured: yes', 'vsk-news-core' ) : __( 'Featured: no', 'vsk-news-core' ) ); ?> · <?php echo esc_html( $breaking ? __( 'Breaking: yes', 'vsk-news-core' ) : __( 'Breaking: no', 'vsk-news-core' ) ); ?></p>
		<?php endif; ?>
	</fieldset>
</div>
