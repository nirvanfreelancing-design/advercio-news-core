<?php
/**
 * Article details meta box.
 *
 * @package Advercio\NewsCore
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

use Advercio\NewsCore\Article_Meta;

wp_nonce_field( Article_Meta::NONCE_ACTION, Article_Meta::NONCE_FIELD );
?>
<div class="advercio-metabox">
	<div class="advercio-metabox__grid">
		<?php foreach ( $fields as $advercio_key => $advercio_field ) : ?>
			<?php $advercio_name = ltrim( $advercio_key, '_' ); ?>
			<p class="advercio-metabox__field<?php echo $advercio_field['multiline'] ? ' advercio-metabox__field--wide' : ''; ?>">
				<label for="<?php echo esc_attr( $advercio_name ); ?>"><?php echo esc_html( $advercio_field['label'] ); ?></label>
				<?php if ( $advercio_field['multiline'] ) : ?>
					<textarea id="<?php echo esc_attr( $advercio_name ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>" rows="2" maxlength="<?php echo esc_attr( (string) $advercio_field['max'] ); ?>" class="widefat"><?php echo esc_textarea( $values[ $advercio_key ] ); ?></textarea>
				<?php else : ?>
					<input type="text" id="<?php echo esc_attr( $advercio_name ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>" value="<?php echo esc_attr( $values[ $advercio_key ] ); ?>" maxlength="<?php echo esc_attr( (string) $advercio_field['max'] ); ?>" class="widefat" />
				<?php endif; ?>
			</p>
		<?php endforeach; ?>

		<p class="advercio-metabox__field">
			<label for="advercio_reading_time"><?php esc_html_e( 'Reading time (minutes)', 'advercio-news-core' ); ?></label>
			<input type="number" id="advercio_reading_time" name="advercio_reading_time" min="0" max="600" value="<?php echo esc_attr( get_post_meta( $post->ID, '_advercio_reading_time_auto', true ) ? '' : ( $reading_time ? (string) $reading_time : '' ) ); ?>" placeholder="<?php echo esc_attr( $reading_time ? (string) $reading_time : __( 'Auto', 'advercio-news-core' ) ); ?>" class="small-text" />
			<span class="description"><?php esc_html_e( 'Leave empty to calculate automatically.', 'advercio-news-core' ); ?></span>
		</p>

		<p class="advercio-metabox__field">
			<label for="advercio_priority"><?php esc_html_e( 'Editorial priority', 'advercio-news-core' ); ?></label>
			<select id="advercio_priority" name="advercio_priority">
				<?php foreach ( Article_Meta::priority_labels() as $advercio_value => $advercio_label_text ) : ?>
					<option value="<?php echo esc_attr( (string) $advercio_value ); ?>" <?php selected( $priority, $advercio_value ); ?>><?php echo esc_html( $advercio_label_text ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="advercio-metabox__field">
			<label for="advercio_label"><?php esc_html_e( 'Editorial label', 'advercio-news-core' ); ?></label>
			<select id="advercio_label" name="advercio_label">
				<option value="0"><?php esc_html_e( '— None —', 'advercio-news-core' ); ?></option>
				<?php if ( ! is_wp_error( $labels ) ) : ?>
					<?php foreach ( $labels as $advercio_term ) : ?>
						<option value="<?php echo esc_attr( (string) $advercio_term->term_id ); ?>" <?php selected( $label ? $label->term_id : 0, $advercio_term->term_id ); ?>><?php echo esc_html( $advercio_term->name ); ?></option>
					<?php endforeach; ?>
				<?php endif; ?>
			</select>
		</p>
	</div>

	<fieldset class="advercio-metabox__status">
		<legend><?php esc_html_e( 'Placement', 'advercio-news-core' ); ?></legend>
		<?php if ( $can_manage ) : ?>
			<label><input type="checkbox" name="advercio_featured" value="1" <?php checked( '' !== $featured ); ?> /> <?php esc_html_e( 'Featured article', 'advercio-news-core' ); ?></label>
			<?php if ( 'disabled' === $featured ) : ?>
				<span class="description"><?php esc_html_e( '(currently disabled in Featured News manager)', 'advercio-news-core' ); ?></span>
			<?php endif; ?>
			<br />
			<label><input type="checkbox" name="advercio_breaking" value="1" <?php checked( $breaking ); ?> /> <?php esc_html_e( 'Breaking news (adds this article to the breaking news ticker)', 'advercio-news-core' ); ?></label>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Only editors can change featured and breaking status.', 'advercio-news-core' ); ?></p>
			<p><?php echo esc_html( '' !== $featured ? __( 'Featured: yes', 'advercio-news-core' ) : __( 'Featured: no', 'advercio-news-core' ) ); ?> · <?php echo esc_html( $breaking ? __( 'Breaking: yes', 'advercio-news-core' ) : __( 'Breaking: no', 'advercio-news-core' ) ); ?></p>
		<?php endif; ?>
	</fieldset>
</div>
