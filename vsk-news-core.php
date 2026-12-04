<?php
/**
 * Plugin Name:       VSK News Core
 * Plugin URI:        https://vskawadh.com
 * Description:       Editorial news management for VSK Awadh: breaking news, featured news, trending news, article metadata, editorial labels and Gutenberg blocks.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            VSK Awadh
 * Author URI:        https://vskawadh.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       vsk-news-core
 * Domain Path:       /languages
 * Update URI:        https://github.com/nirvanfreelancing-design/vsk-news-core
 *
 * @package VSK\NewsCore
 */

defined( 'ABSPATH' ) || exit;

define( 'VSK_NEWS_CORE_VERSION', '1.0.0' );
define( 'VSK_NEWS_CORE_DB_VERSION', '1.0.0' );
define( 'VSK_NEWS_CORE_FILE', __FILE__ );
define( 'VSK_NEWS_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'VSK_NEWS_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'VSK_NEWS_CORE_BASENAME', plugin_basename( __FILE__ ) );
define( 'VSK_NEWS_CORE_MIN_PHP', '7.4' );
define( 'VSK_NEWS_CORE_MIN_WP', '6.2' );

if ( version_compare( PHP_VERSION, VSK_NEWS_CORE_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			printf(
				/* translators: %s: required PHP version. */
				esc_html__( 'VSK News Core requires PHP %s or newer. The plugin is not running.', 'vsk-news-core' ),
				esc_html( VSK_NEWS_CORE_MIN_PHP )
			);
			echo '</p></div>';
		}
	);
	return;
}

// Production dependencies (Plugin Update Checker). Optional: the plugin runs without them.
if ( is_readable( VSK_NEWS_CORE_PATH . 'vendor/autoload.php' ) ) {
	require_once VSK_NEWS_CORE_PATH . 'vendor/autoload.php';
}

require_once VSK_NEWS_CORE_PATH . 'includes/class-autoloader.php';
require_once VSK_NEWS_CORE_PATH . 'includes/functions.php';
\VSK\NewsCore\Autoloader::register();

register_activation_hook( __FILE__, array( '\VSK\NewsCore\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\VSK\NewsCore\Installer', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\VSK\NewsCore\Plugin::instance();
	}
);
