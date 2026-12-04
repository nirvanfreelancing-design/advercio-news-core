<?php
/**
 * Shared page header for VSK admin screens.
 *
 * @package VSK\NewsCore
 *
 * @var string $vsk_title    Page title.
 * @var string $vsk_subtitle Optional subtitle.
 * @var array  $vsk_actions  Optional header actions: [ [ 'label' => '', 'url' => '', 'primary' => bool ] ].
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="vsk-header">
	<div class="vsk-header__brand">
		<span class="vsk-header__logo" aria-hidden="true">VSK</span>
		<div>
			<h1 class="vsk-header__title"><?php echo esc_html( $vsk_title ); ?></h1>
			<?php if ( ! empty( $vsk_subtitle ) ) : ?>
				<p class="vsk-header__subtitle"><?php echo esc_html( $vsk_subtitle ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( ! empty( $vsk_actions ) ) : ?>
		<div class="vsk-header__actions">
			<?php foreach ( $vsk_actions as $vsk_action ) : ?>
				<a class="vsk-btn <?php echo ! empty( $vsk_action['primary'] ) ? 'vsk-btn--primary' : 'vsk-btn--ghost'; ?>" href="<?php echo esc_url( $vsk_action['url'] ); ?>"><?php echo esc_html( $vsk_action['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</header>
<?php
\VSK\NewsCore\Admin::render_notice();
