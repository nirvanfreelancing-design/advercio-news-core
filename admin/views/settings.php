<?php
/**
 * Settings screen.
 *
 * @package VSK\NewsCore
 *
 * @var array<string, string>                              $tabs
 * @var string                                             $tab
 * @var array<string, array<string, array<string, mixed>>> $schema
 * @var array<string, array<string, mixed>>                $values
 * @var array<string, mixed>                               $info
 * @var array<string, int|null>                            $tables
 */

defined( 'ABSPATH' ) || exit;

use VSK\NewsCore\News_Labels;
use VSK\NewsCore\Settings;

$vsk_title    = __( 'VSK News Settings', 'vsk-news-core' );
$vsk_subtitle = '';
$vsk_actions  = array();
?>
<div class="wrap vsk-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>
	<?php settings_errors(); ?>

	<div class="vsk-settings">
		<nav class="vsk-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'vsk-news-core' ); ?>">
			<?php foreach ( $tabs as $vsk_id => $vsk_label ) : ?>
				<a href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'page' => Settings::PAGE,
							'tab'  => $vsk_id,
						),
						admin_url( 'admin.php' )
					)
				);
				?>
							" class="<?php echo $vsk_id === $tab ? 'is-active' : ''; ?>" <?php echo $vsk_id === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $vsk_label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="vsk-settings__body">
			<?php if ( 'updates' === $tab ) : ?>
				<section class="vsk-card">
					<div class="vsk-card__head"><h2><?php esc_html_e( 'Version information', 'vsk-news-core' ); ?></h2></div>
					<table class="vsk-kv">
						<tr><th><?php esc_html_e( 'Plugin version', 'vsk-news-core' ); ?></th><td><?php echo esc_html( $info['version'] ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Database schema', 'vsk-news-core' ); ?></th><td><?php echo esc_html( $info['db_version'] . ' / ' . $info['code_db'] ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Update source', 'vsk-news-core' ); ?></th><td><a href="<?php echo esc_url( $info['repository'] . 'releases' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $info['repository'] ); ?></a></td></tr>
						<tr><th><?php esc_html_e( 'Update library', 'vsk-news-core' ); ?></th><td><?php echo $info['library'] ? esc_html__( 'Installed', 'vsk-news-core' ) : '<span class="vsk-status vsk-status--expired">' . esc_html__( 'Missing: vendor/ folder not found. Install the release ZIP, not the source code.', 'vsk-news-core' ) . '</span>'; ?></td></tr>
						<tr><th><?php esc_html_e( 'WordPress auto-updates', 'vsk-news-core' ); ?></th><td><?php echo $info['auto_updates'] ? esc_html__( 'Enabled', 'vsk-news-core' ) : esc_html__( 'Disabled (enable from the Plugins screen)', 'vsk-news-core' ); ?></td></tr>
					</table>
					<p><a class="vsk-btn" href="<?php echo esc_url( admin_url( 'update-core.php?force-check=1' ) ); ?>"><?php esc_html_e( 'Check for updates now', 'vsk-news-core' ); ?></a></p>
				</section>
			<?php endif; ?>

			<?php if ( 'labels' === $tab ) : ?>
				<section class="vsk-card">
					<p><?php esc_html_e( 'Create, rename, recolour or delete editorial labels on the labels screen.', 'vsk-news-core' ); ?></p>
					<p><a class="vsk-btn vsk-btn--primary" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . News_Labels::TAXONOMY ) ); ?>"><?php esc_html_e( 'Manage editorial labels', 'vsk-news-core' ); ?></a></p>
				</section>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="vsk-card vsk-form">
				<?php settings_fields( Settings::GROUP ); ?>
				<input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_tab]" value="<?php echo esc_attr( $tab ); ?>" />
				<div class="vsk-card__head"><h2><?php echo esc_html( $tabs[ $tab ] ); ?></h2></div>
				<table class="form-table" role="presentation">
					<?php foreach ( $schema[ $tab ] as $vsk_key => $vsk_field ) : ?>
						<?php
						$vsk_name  = Settings::OPTION . '[' . $tab . '][' . $vsk_key . ']';
						$vsk_id    = 'vsk-' . $tab . '-' . $vsk_key;
						$vsk_value = $values[ $tab ][ $vsk_key ];
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $vsk_id ); ?>"><?php echo esc_html( $vsk_field['label'] ); ?></label></th>
							<td>
								<?php if ( 'bool' === $vsk_field['type'] ) : ?>
									<label class="vsk-switch"><input type="checkbox" id="<?php echo esc_attr( $vsk_id ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>" value="1" <?php checked( (bool) $vsk_value ); ?> /><span class="vsk-switch__track" aria-hidden="true"></span></label>
								<?php elseif ( 'int' === $vsk_field['type'] ) : ?>
									<input type="number" id="<?php echo esc_attr( $vsk_id ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>" value="<?php echo esc_attr( (string) $vsk_value ); ?>" min="<?php echo esc_attr( (string) $vsk_field['min'] ); ?>" max="<?php echo esc_attr( (string) $vsk_field['max'] ); ?>" class="small-text" />
								<?php elseif ( 'select' === $vsk_field['type'] ) : ?>
									<select id="<?php echo esc_attr( $vsk_id ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>">
										<?php foreach ( $vsk_field['choices'] as $vsk_choice => $vsk_choice_label ) : ?>
											<option value="<?php echo esc_attr( $vsk_choice ); ?>" <?php selected( $vsk_value, $vsk_choice ); ?>><?php echo esc_html( $vsk_choice_label ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php elseif ( 'color' === $vsk_field['type'] ) : ?>
									<input type="text" id="<?php echo esc_attr( $vsk_id ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>" value="<?php echo esc_attr( (string) $vsk_value ); ?>" class="vsk-color-picker" data-default-color="<?php echo esc_attr( $vsk_field['default'] ); ?>" />
								<?php else : ?>
									<input type="text" id="<?php echo esc_attr( $vsk_id ); ?>" name="<?php echo esc_attr( $vsk_name ); ?>" value="<?php echo esc_attr( (string) $vsk_value ); ?>" class="regular-text" />
								<?php endif; ?>
								<?php if ( ! empty( $vsk_field['help'] ) ) : ?>
									<p class="description"><?php echo esc_html( $vsk_field['help'] ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( __( 'Save settings', 'vsk-news-core' ), 'vsk-btn vsk-btn--primary', 'submit', false ); ?>
			</form>

			<?php if ( 'maintenance' === $tab ) : ?>
				<section class="vsk-card">
					<div class="vsk-card__head"><h2><?php esc_html_e( 'Database tables', 'vsk-news-core' ); ?></h2></div>
					<table class="vsk-kv">
						<?php foreach ( $tables as $vsk_table => $vsk_rows ) : ?>
							<tr>
								<th><code><?php echo esc_html( $vsk_table ); ?></code></th>
								<td>
									<?php
									if ( null === $vsk_rows ) {
										echo '<span class="vsk-status vsk-status--expired">' . esc_html__( 'Missing', 'vsk-news-core' ) . '</span>';
									} else {
										/* translators: %s: row count. */
										echo esc_html( sprintf( __( '%s rows', 'vsk-news-core' ), number_format_i18n( $vsk_rows ) ) );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>

					<div class="vsk-maintenance">
						<?php
						$vsk_tasks = array(
							'purge'  => array( __( 'Purge old view history', 'vsk-news-core' ), __( 'Deletes daily view rows older than the retention period. All-time totals are kept.', 'vsk-news-core' ) ),
							'caches' => array( __( 'Clear caches', 'vsk-news-core' ), __( 'Rebuilds cached rankings, breaking news and featured lists.', 'vsk-news-core' ) ),
							'repair' => array( __( 'Check and repair tables', 'vsk-news-core' ), __( 'Re-creates missing tables or indexes and restores missing default labels. Existing data is kept.', 'vsk-news-core' ) ),
						);
						foreach ( $vsk_tasks as $vsk_task => $vsk_desc ) :
							?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vsk-maintenance__task">
								<input type="hidden" name="action" value="vsk_maintenance" />
								<input type="hidden" name="task" value="<?php echo esc_attr( $vsk_task ); ?>" />
								<?php wp_nonce_field( 'vsk_maintenance' ); ?>
								<div><strong><?php echo esc_html( $vsk_desc[0] ); ?></strong><p class="vsk-muted"><?php echo esc_html( $vsk_desc[1] ); ?></p></div>
								<button type="submit" class="vsk-btn"><?php echo esc_html( $vsk_desc[0] ); ?></button>
							</form>
						<?php endforeach; ?>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="vsk-maintenance__task vsk-maintenance__task--danger">
							<input type="hidden" name="action" value="vsk_maintenance" />
							<input type="hidden" name="task" value="reset_views" />
							<?php wp_nonce_field( 'vsk_maintenance' ); ?>
							<div>
								<strong><?php esc_html_e( 'Reset all view statistics', 'vsk-news-core' ); ?></strong>
								<p class="vsk-muted"><?php esc_html_e( 'Permanently deletes every recorded view. Type RESET to confirm.', 'vsk-news-core' ); ?></p>
								<label class="screen-reader-text" for="vsk-reset-confirm"><?php esc_html_e( 'Type RESET to confirm', 'vsk-news-core' ); ?></label>
								<input type="text" id="vsk-reset-confirm" name="confirm" autocomplete="off" placeholder="RESET" class="small-text" />
							</div>
							<button type="submit" class="vsk-btn vsk-btn--danger" data-vsk-confirm="<?php esc_attr_e( 'Delete all view statistics permanently?', 'vsk-news-core' ); ?>"><?php esc_html_e( 'Reset statistics', 'vsk-news-core' ); ?></button>
						</form>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</div>
</div>
