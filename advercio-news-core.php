<?php
/**
 * Plugin Name:       Advercio News Core
 * Plugin URI:        https://github.com/nirvanfreelancing-design/advercio-news-core
 * Description:       Editorial news management for WordPress news sites: breaking news, featured news, trending news, article metadata, editorial labels and Gutenberg blocks.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Advercio
 * Author URI:        https://github.com/nirvanfreelancing-design/advercio-news-core
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advercio-news-core
 * Domain Path:       /languages
 * Update URI:        https://github.com/nirvanfreelancing-design/advercio-news-core
 *
 * @package Advercio\NewsCore
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_NEWS_CORE_VERSION', '1.0.0' );
define( 'ADVERCIO_NEWS_CORE_DB_VERSION', '1.0.0' );
define( 'ADVERCIO_NEWS_CORE_FILE', __FILE__ );
define( 'ADVERCIO_NEWS_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'ADVERCIO_NEWS_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'ADVERCIO_NEWS_CORE_BASENAME', plugin_basename( __FILE__ ) );
define( 'ADVERCIO_NEWS_CORE_MIN_PHP', '7.4' );
define( 'ADVERCIO_NEWS_CORE_MIN_WP', '6.2' );

if ( version_compare( PHP_VERSION, ADVERCIO_NEWS_CORE_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			printf(
				/* translators: %s: required PHP version. */
				esc_html__( 'Advercio News Core requires PHP %s or newer. The plugin is not running.', 'advercio-news-core' ),
				esc_html( ADVERCIO_NEWS_CORE_MIN_PHP )
			);
			echo '</p></div>';
		}
	);
	return;
}

// Production dependencies (Plugin Update Checker). Optional: the plugin runs without them.
if ( is_readable( ADVERCIO_NEWS_CORE_PATH . 'vendor/autoload.php' ) ) {
	require_once ADVERCIO_NEWS_CORE_PATH . 'vendor/autoload.php';
}

require_once ADVERCIO_NEWS_CORE_PATH . 'includes/class-autoloader.php';
require_once ADVERCIO_NEWS_CORE_PATH . 'includes/functions.php';
\Advercio\NewsCore\Autoloader::register();

register_activation_hook( __FILE__, array( '\Advercio\NewsCore\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\Advercio\NewsCore\Installer', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\Advercio\NewsCore\Plugin::instance();
	}
);
