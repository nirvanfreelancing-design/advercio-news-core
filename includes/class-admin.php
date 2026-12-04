<?php
/**
 * Admin menu, assets, notices and maintenance actions.
 *
 * @package VSK\NewsCore
 */

namespace VSK\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Admin shell.
 */
class Admin {

	/**
	 * Top-level menu slug (dashboard).
	 */
	const MENU = 'vsk-news';

	/**
	 * Hook suffixes of plugin screens.
	 *
	 * @var string[]
	 */
	private $hooks = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'parent_file', array( $this, 'highlight_labels_menu' ) );
		add_filter( 'plugin_action_links_' . VSK_NEWS_CORE_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_post_vsk_maintenance', array( $this, 'handle_maintenance' ) );
	}

	/**
	 * Register menu pages.
	 *
	 * @return void
	 */
	public function menu() {
		$plugin    = Plugin::instance();
		$editor    = Plugin::editor_capability();
		$admin     = Plugin::admin_capability();
		$dashboard = $plugin->module( 'dashboard' );
		$breaking  = $plugin->module( 'breaking_news' );
		$featured  = $plugin->module( 'featured_news' );
		$trending  = $plugin->module( 'trending_news' );
		if ( ! $dashboard instanceof Dashboard || ! $breaking instanceof Breaking_News || ! $featured instanceof Featured_News || ! $trending instanceof Trending_News ) {
			return;
		}

		$this->hooks[] = add_menu_page(
			__( 'VSK News', 'vsk-news-core' ),
			__( 'VSK News', 'vsk-news-core' ),
			'edit_posts',
			self::MENU,
			array( $dashboard, 'render_page' ),
			'dashicons-megaphone',
			3
		);
		$this->hooks[] = add_submenu_page( self::MENU, __( 'Dashboard', 'vsk-news-core' ), __( 'Dashboard', 'vsk-news-core' ), 'edit_posts', self::MENU, array( $dashboard, 'render_page' ) );
		$this->hooks[] = add_submenu_page( self::MENU, __( 'Breaking News', 'vsk-news-core' ), __( 'Breaking News', 'vsk-news-core' ), $editor, Breaking_News::PAGE, array( $breaking, 'render_page' ) );
		$this->hooks[] = add_submenu_page( self::MENU, __( 'Featured News', 'vsk-news-core' ), __( 'Featured News', 'vsk-news-core' ), $editor, Featured_News::PAGE, array( $featured, 'render_page' ) );
		$this->hooks[] = add_submenu_page( self::MENU, __( 'Trending News', 'vsk-news-core' ), __( 'Trending News', 'vsk-news-core' ), 'edit_posts', Trending_News::PAGE, array( $trending, 'render_page' ) );
		add_submenu_page( self::MENU, __( 'Editorial Labels', 'vsk-news-core' ), __( 'Editorial Labels', 'vsk-news-core' ), $editor, 'edit-tags.php?taxonomy=' . News_Labels::TAXONOMY );
		$this->hooks[] = add_submenu_page( self::MENU, __( 'Settings', 'vsk-news-core' ), __( 'Settings', 'vsk-news-core' ), $admin, Settings::PAGE, array( $this, 'render_settings' ) );
	}

	/**
	 * Keep the VSK menu open on the labels taxonomy screen.
	 *
	 * @param string $parent_file Parent file.
	 * @return string
	 */
	public function highlight_labels_menu( $parent_file ) {
		$screen = get_current_screen();
		if ( $screen && News_Labels::TAXONOMY === $screen->taxonomy ) {
			return self::MENU;
		}
		return $parent_file;
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ), esc_html__( 'Settings', 'vsk-news-core' ) ) );
		return $links;
	}

	/**
	 * Enqueue admin assets on plugin screens only.
	 *
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function assets( $hook ) {
		$screen    = get_current_screen();
		$is_labels = $screen && News_Labels::TAXONOMY === $screen->taxonomy;
		$is_post   = $screen && 'post' === $screen->base && 'post' === $screen->post_type;
		$is_ours   = in_array( $hook, $this->hooks, true );
		if ( ! $is_ours && ! $is_labels && ! $is_post ) {
			return;
		}

		wp_enqueue_style( 'vsk-news-core-admin', VSK_NEWS_CORE_URL . 'admin/css/admin.css', array(), VSK_NEWS_CORE_VERSION );

		if ( $is_post ) {
			return; // Meta box only needs styles.
		}

		$deps = array( 'jquery', 'jquery-ui-sortable', 'wp-api-fetch' );
		if ( $is_labels || ( $screen && false !== strpos( (string) $screen->id, Settings::PAGE ) ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			$deps[] = 'wp-color-picker';
		}
		wp_enqueue_script( 'vsk-news-core-admin', VSK_NEWS_CORE_URL . 'admin/js/admin.js', $deps, VSK_NEWS_CORE_VERSION, true );
		wp_localize_script(
			'vsk-news-core-admin',
			'vskNewsCoreAdmin',
			array(
				'restPath' => '/' . Rest_Api::NAMESPACE_V1,
				'i18n'     => array(
					'saving'    => __( 'Saving order…', 'vsk-news-core' ),
					'saved'     => __( 'Order saved.', 'vsk-news-core' ),
					'error'     => __( 'Could not save. Please reload and try again.', 'vsk-news-core' ),
					'searching' => __( 'Searching…', 'vsk-news-core' ),
					'noResults' => __( 'No articles found.', 'vsk-news-core' ),
					'confirm'   => __( 'Are you sure?', 'vsk-news-core' ),
				),
			)
		);
		// Front-end styles for ticker preview in the breaking news manager.
		if ( false !== strpos( $hook, Breaking_News::PAGE ) ) {
			wp_enqueue_style( 'vsk-news-core', VSK_NEWS_CORE_URL . 'assets/css/frontend.css', array(), VSK_NEWS_CORE_VERSION );
			wp_enqueue_script( 'vsk-news-core-ticker', VSK_NEWS_CORE_URL . 'assets/js/ticker.js', array(), VSK_NEWS_CORE_VERSION, true );
		}
	}

	/**
	 * Notice messages keyed by code.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function notices() {
		return array(
			'created'          => array( 'success', __( 'Headline added.', 'vsk-news-core' ) ),
			'updated'          => array( 'success', __( 'Changes saved.', 'vsk-news-core' ) ),
			'deleted'          => array( 'success', __( 'Headline deleted.', 'vsk-news-core' ) ),
			'enabled'          => array( 'success', __( 'Enabled.', 'vsk-news-core' ) ),
			'disabled'         => array( 'success', __( 'Disabled.', 'vsk-news-core' ) ),
			'featured_added'   => array( 'success', __( 'Articles added to featured news.', 'vsk-news-core' ) ),
			'featured_removed' => array( 'success', __( 'Article removed from featured news.', 'vsk-news-core' ) ),
			'nothing_selected' => array( 'warning', __( 'No articles were selected.', 'vsk-news-core' ) ),
			'purged'           => array( 'success', __( 'Old view history purged.', 'vsk-news-core' ) ),
			'caches'           => array( 'success', __( 'Caches cleared.', 'vsk-news-core' ) ),
			'reset_views'      => array( 'success', __( 'All view statistics were deleted.', 'vsk-news-core' ) ),
			'repaired'         => array( 'success', __( 'Database tables checked and repaired.', 'vsk-news-core' ) ),
			'error'            => array( 'error', __( 'Something went wrong. Nothing was changed.', 'vsk-news-core' ) ),
		);
	}

	/**
	 * Print the notice requested via ?vsk_notice=code.
	 *
	 * @return void
	 */
	public static function render_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, whitelisted.
		$code    = isset( $_GET['vsk_notice'] ) ? sanitize_key( $_GET['vsk_notice'] ) : '';
		$notices = self::notices();
		if ( ! isset( $notices[ $code ] ) ) {
			return;
		}
		printf(
			'<div class="notice notice-%1$s is-dismissible vsk-notice"><p>%2$s</p></div>',
			esc_attr( $notices[ $code ][0] ),
			esc_html( $notices[ $code ][1] )
		);
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public function render_settings() {
		if ( ! current_user_can( Plugin::admin_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to manage VSK News settings.', 'vsk-news-core' ), 403 );
		}
		$tabs = Settings::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'general';
		}
		$schema = Settings::schema();
		$values = Settings::all();
		$info   = Updater::info();
		$tables = self::table_status();
		include VSK_NEWS_CORE_PATH . 'admin/views/settings.php';
	}

	/**
	 * Row counts / existence of custom tables.
	 *
	 * @return array<string, int|null> table => rows (null when missing).
	 */
	public static function table_status() {
		global $wpdb;
		$out = array();
		foreach ( array( Installer::views_daily_table(), Installer::views_total_table() ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$out[ $table ] = $exists ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) : null;
		}
		return $out;
	}

	/**
	 * Maintenance actions (Settings → Database Maintenance).
	 *
	 * @return void
	 */
	public function handle_maintenance() {
		if ( ! current_user_can( Plugin::admin_capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to run maintenance.', 'vsk-news-core' ), 403 );
		}
		check_admin_referer( 'vsk_maintenance' );
		$task   = isset( $_POST['task'] ) ? sanitize_key( $_POST['task'] ) : '';
		$notice = 'error';

		switch ( $task ) {
			case 'purge':
				Trending_News::purge_old( (int) Settings::get( 'trending', 'retention_days', 400 ) );
				Trending_News::flush_cache();
				$notice = 'purged';
				break;
			case 'caches':
				Trending_News::flush_cache();
				Breaking_News::flush_cache();
				Featured_News::flush_cache();
				$notice = 'caches';
				break;
			case 'repair':
				Installer::create_tables();
				Installer::seed_labels();
				$notice = 'repaired';
				break;
			case 'reset_views':
				$confirm = isset( $_POST['confirm'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm'] ) ) : '';
				if ( 'RESET' === $confirm ) {
					Trending_News::reset_all();
					$notice = 'reset_views';
				}
				break;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => Settings::PAGE,
					'tab'        => 'maintenance',
					'vsk_notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
