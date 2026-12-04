<?php
/**
 * Main plugin orchestrator.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Boots every module. Single instance per request.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Module instances keyed by id.
	 *
	 * @var array<string, object>
	 */
	private $modules = array();

	/**
	 * Get (and boot on first call) the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * Boot modules and register hooks.
	 *
	 * @return void
	 */
	private function boot() {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );

		// Run pending database migrations (covers updates that bypass the activation hook).
		Installer::maybe_upgrade();

		$this->modules = array(
			'settings'      => new Settings(),
			'labels'        => new News_Labels(),
			'article_meta'  => new Article_Meta(),
			'breaking_news' => new Breaking_News(),
			'featured_news' => new Featured_News(),
			'trending_news' => new Trending_News(),
			'renderer'      => new Renderer(),
			'blocks'        => new Blocks(),
			'shortcodes'    => new Shortcodes(),
			'rest_api'      => new Rest_Api(),
			'cron'          => new Cron(),
			'updater'       => new Updater(),
		);

		if ( is_admin() ) {
			$this->modules['admin']     = new Admin();
			$this->modules['dashboard'] = new Dashboard();
		}

		foreach ( $this->modules as $module ) {
			if ( method_exists( $module, 'register' ) ) {
				$module->register();
			}
		}

		/**
		 * Fires after Advercio News Core modules are registered.
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'advercio_news_core_loaded', $this );
	}

	/**
	 * Get a module instance.
	 *
	 * @param string $id Module id.
	 * @return object|null
	 */
	public function module( $id ) {
		return isset( $this->modules[ $id ] ) ? $this->modules[ $id ] : null;
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'advercio-news-core', false, dirname( ADVERCIO_NEWS_CORE_BASENAME ) . '/languages' );
	}

	/**
	 * Capability required to manage editorial modules (breaking, featured, labels).
	 *
	 * @return string
	 */
	public static function editor_capability() {
		/**
		 * Filters the capability needed to manage Advercio editorial content.
		 *
		 * @param string $capability Default 'edit_others_posts' (Editors and Administrators).
		 */
		return (string) apply_filters( 'advercio_news_core_editor_capability', 'edit_others_posts' );
	}

	/**
	 * Capability required to change plugin settings and run maintenance.
	 *
	 * @return string
	 */
	public static function admin_capability() {
		/**
		 * Filters the capability needed to manage Advercio News Core settings.
		 *
		 * @param string $capability Default 'manage_options'.
		 */
		return (string) apply_filters( 'advercio_news_core_admin_capability', 'manage_options' );
	}
}
