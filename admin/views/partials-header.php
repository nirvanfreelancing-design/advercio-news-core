<?php
/**
 * Shared page header for Advercio admin screens.
 *
 * @package Advercio\NewsCore
 *
 * @var string $advercio_title    Page title.
 * @var string $advercio_subtitle Optional subtitle.
 * @var array  $advercio_actions  Optional header actions: [ [ 'label' => '', 'url' => '', 'primary' => bool ] ].
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="advercio-header">
	<div class="advercio-header__brand">
		<span class="advercio-header__logo" aria-hidden="true">Advercio</span>
		<div>
			<h1 class="advercio-header__title"><?php echo esc_html( $advercio_title ); ?></h1>
			<?php if ( ! empty( $advercio_subtitle ) ) : ?>
				<p class="advercio-header__subtitle"><?php echo esc_html( $advercio_subtitle ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( ! empty( $advercio_actions ) ) : ?>
		<div class="advercio-header__actions">
			<?php foreach ( $advercio_actions as $advercio_action ) : ?>
				<a class="advercio-btn <?php echo ! empty( $advercio_action['primary'] ) ? 'advercio-btn--primary' : 'advercio-btn--ghost'; ?>" href="<?php echo esc_url( $advercio_action['url'] ); ?>"><?php echo esc_html( $advercio_action['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</header>
<?php
\Advercio\NewsCore\Admin::render_notice();
