<?php
/**
 * Settings screen.
 *
 * @package Advercio\NewsCore
 *
 * @var array<string, string>                              $tabs
 * @var string                                             $tab
 * @var array<string, array<string, array<string, mixed>>> $schema
 * @var array<string, array<string, mixed>>                $values
 * @var array<string, mixed>                               $info
 * @var array<string, int|null>                            $tables
 */

defined( 'ABSPATH' ) || exit;

use Advercio\NewsCore\News_Labels;
use Advercio\NewsCore\Settings;

$advercio_title    = __( 'Advercio News Settings', 'advercio-news-core' );
$advercio_subtitle = '';
$advercio_actions  = array();
?>
<div class="wrap advercio-wrap">
	<?php require __DIR__ . '/partials-header.php'; ?>
	<?php settings_errors(); ?>

	<div class="advercio-settings">
		<nav class="advercio-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'advercio-news-core' ); ?>">
			<?php foreach ( $tabs as $advercio_id => $advercio_label ) : ?>
				<a href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'page' => Settings::PAGE,
							'tab'  => $advercio_id,
						),
						admin_url( 'admin.php' )
					)
				);
				?>
							" class="<?php echo $advercio_id === $tab ? 'is-active' : ''; ?>" <?php echo $advercio_id === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $advercio_label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="advercio-settings__body">
			<?php if ( 'updates' === $tab ) : ?>
				<section class="advercio-card">
					<div class="advercio-card__head"><h2><?php esc_html_e( 'Version information', 'advercio-news-core' ); ?></h2></div>
					<table class="advercio-kv">
						<tr><th><?php esc_html_e( 'Plugin version', 'advercio-news-core' ); ?></th><td><?php echo esc_html( $info['version'] ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Database schema', 'advercio-news-core' ); ?></th><td><?php echo esc_html( $info['db_version'] . ' / ' . $info['code_db'] ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Update source', 'advercio-news-core' ); ?></th><td><a href="<?php echo esc_url( $info['repository'] . 'releases' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $info['repository'] ); ?></a></td></tr>
						<tr><th><?php esc_html_e( 'Update library', 'advercio-news-core' ); ?></th><td><?php echo $info['library'] ? esc_html__( 'Installed', 'advercio-news-core' ) : '<span class="advercio-status advercio-status--expired">' . esc_html__( 'Missing: vendor/ folder not found. Install the release ZIP, not the source code.', 'advercio-news-core' ) . '</span>'; ?></td></tr>
						<tr><th><?php esc_html_e( 'WordPress auto-updates', 'advercio-news-core' ); ?></th><td><?php echo $info['auto_updates'] ? esc_html__( 'Enabled', 'advercio-news-core' ) : esc_html__( 'Disabled (enable from the Plugins screen)', 'advercio-news-core' ); ?></td></tr>
					</table>
					<p><a class="advercio-btn" href="<?php echo esc_url( admin_url( 'update-core.php?force-check=1' ) ); ?>"><?php esc_html_e( 'Check for updates now', 'advercio-news-core' ); ?></a></p>
				</section>
			<?php endif; ?>

			<?php if ( 'labels' === $tab ) : ?>
				<section class="advercio-card">
					<p><?php esc_html_e( 'Create, rename, recolour or delete editorial labels on the labels screen.', 'advercio-news-core' ); ?></p>
					<p><a class="advercio-btn advercio-btn--primary" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . News_Labels::TAXONOMY ) ); ?>"><?php esc_html_e( 'Manage editorial labels', 'advercio-news-core' ); ?></a></p>
				</section>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="advercio-card advercio-form">
				<?php settings_fields( Settings::GROUP ); ?>
				<input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_tab]" value="<?php echo esc_attr( $tab ); ?>" />
				<div class="advercio-card__head"><h2><?php echo esc_html( $tabs[ $tab ] ); ?></h2></div>
				<table class="form-table" role="presentation">
					<?php foreach ( $schema[ $tab ] as $advercio_key => $advercio_field ) : ?>
						<?php
						$advercio_name  = Settings::OPTION . '[' . $tab . '][' . $advercio_key . ']';
						$advercio_id    = 'advercio-' . $tab . '-' . $advercio_key;
						$advercio_value = $values[ $tab ][ $advercio_key ];
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $advercio_id ); ?>"><?php echo esc_html( $advercio_field['label'] ); ?></label></th>
							<td>
								<?php if ( 'bool' === $advercio_field['type'] ) : ?>
									<label class="advercio-switch"><input type="checkbox" id="<?php echo esc_attr( $advercio_id ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>" value="1" <?php checked( (bool) $advercio_value ); ?> /><span class="advercio-switch__track" aria-hidden="true"></span></label>
								<?php elseif ( 'int' === $advercio_field['type'] ) : ?>
									<input type="number" id="<?php echo esc_attr( $advercio_id ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>" value="<?php echo esc_attr( (string) $advercio_value ); ?>" min="<?php echo esc_attr( (string) $advercio_field['min'] ); ?>" max="<?php echo esc_attr( (string) $advercio_field['max'] ); ?>" class="small-text" />
								<?php elseif ( 'select' === $advercio_field['type'] ) : ?>
									<select id="<?php echo esc_attr( $advercio_id ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>">
										<?php foreach ( $advercio_field['choices'] as $advercio_choice => $advercio_choice_label ) : ?>
											<option value="<?php echo esc_attr( $advercio_choice ); ?>" <?php selected( $advercio_value, $advercio_choice ); ?>><?php echo esc_html( $advercio_choice_label ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php elseif ( 'color' === $advercio_field['type'] ) : ?>
									<input type="text" id="<?php echo esc_attr( $advercio_id ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>" value="<?php echo esc_attr( (string) $advercio_value ); ?>" class="advercio-color-picker" data-default-color="<?php echo esc_attr( $advercio_field['default'] ); ?>" />
								<?php else : ?>
									<input type="text" id="<?php echo esc_attr( $advercio_id ); ?>" name="<?php echo esc_attr( $advercio_name ); ?>" value="<?php echo esc_attr( (string) $advercio_value ); ?>" class="regular-text" />
								<?php endif; ?>
								<?php if ( ! empty( $advercio_field['help'] ) ) : ?>
									<p class="description"><?php echo esc_html( $advercio_field['help'] ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( __( 'Save settings', 'advercio-news-core' ), 'advercio-btn advercio-btn--primary', 'submit', false ); ?>
			</form>

			<?php if ( 'maintenance' === $tab ) : ?>
				<section class="advercio-card">
					<div class="advercio-card__head"><h2><?php esc_html_e( 'Database tables', 'advercio-news-core' ); ?></h2></div>
					<table class="advercio-kv">
						<?php foreach ( $tables as $advercio_table => $advercio_rows ) : ?>
							<tr>
								<th><code><?php echo esc_html( $advercio_table ); ?></code></th>
								<td>
									<?php
									if ( null === $advercio_rows ) {
										echo '<span class="advercio-status advercio-status--expired">' . esc_html__( 'Missing', 'advercio-news-core' ) . '</span>';
									} else {
										/* translators: %s: row count. */
										echo esc_html( sprintf( __( '%s rows', 'advercio-news-core' ), number_format_i18n( $advercio_rows ) ) );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>

					<div class="advercio-maintenance">
						<?php
						$advercio_tasks = array(
							'purge'  => array( __( 'Purge old view history', 'advercio-news-core' ), __( 'Deletes daily view rows older than the retention period. All-time totals are kept.', 'advercio-news-core' ) ),
							'caches' => array( __( 'Clear caches', 'advercio-news-core' ), __( 'Rebuilds cached rankings, breaking news and featured lists.', 'advercio-news-core' ) ),
							'repair' => array( __( 'Check and repair tables', 'advercio-news-core' ), __( 'Re-creates missing tables or indexes and restores missing default labels. Existing data is kept.', 'advercio-news-core' ) ),
						);
						foreach ( $advercio_tasks as $advercio_task => $advercio_desc ) :
							?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advercio-maintenance__task">
								<input type="hidden" name="action" value="advercio_maintenance" />
								<input type="hidden" name="task" value="<?php echo esc_attr( $advercio_task ); ?>" />
								<?php wp_nonce_field( 'advercio_maintenance' ); ?>
								<div><strong><?php echo esc_html( $advercio_desc[0] ); ?></strong><p class="advercio-muted"><?php echo esc_html( $advercio_desc[1] ); ?></p></div>
								<button type="submit" class="advercio-btn"><?php echo esc_html( $advercio_desc[0] ); ?></button>
							</form>
						<?php endforeach; ?>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advercio-maintenance__task advercio-maintenance__task--danger">
							<input type="hidden" name="action" value="advercio_maintenance" />
							<input type="hidden" name="task" value="reset_views" />
							<?php wp_nonce_field( 'advercio_maintenance' ); ?>
							<div>
								<strong><?php esc_html_e( 'Reset all view statistics', 'advercio-news-core' ); ?></strong>
								<p class="advercio-muted"><?php esc_html_e( 'Permanently deletes every recorded view. Type RESET to confirm.', 'advercio-news-core' ); ?></p>
								<label class="screen-reader-text" for="advercio-reset-confirm"><?php esc_html_e( 'Type RESET to confirm', 'advercio-news-core' ); ?></label>
								<input type="text" id="advercio-reset-confirm" name="confirm" autocomplete="off" placeholder="RESET" class="small-text" />
							</div>
							<button type="submit" class="advercio-btn advercio-btn--danger" data-advercio-confirm="<?php esc_attr_e( 'Delete all view statistics permanently?', 'advercio-news-core' ); ?>"><?php esc_html_e( 'Reset statistics', 'advercio-news-core' ); ?></button>
						</form>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</div>
</div>
