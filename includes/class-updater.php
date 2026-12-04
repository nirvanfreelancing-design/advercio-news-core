<?php
/**
 * GitHub Releases updater (YahnisElsts Plugin Update Checker v5).
 *
 * Updates are read from PUBLIC GitHub Releases of the repository below.
 * No access token is bundled. Each release must attach a ZIP asset named
 * vsk-news-core.zip whose root folder is vsk-news-core/ (built by release.yml).
 *
 * @package VSK\NewsCore
 */

namespace VSK\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Wires Plugin Update Checker to GitHub Releases.
 */
class Updater {

	/**
	 * Default repository URL.
	 */
	const REPOSITORY = 'https://github.com/nirvanfreelancing-design/vsk-news-core/';

	/**
	 * Plugin slug (folder name).
	 */
	const SLUG = 'vsk-news-core';

	/**
	 * Update checker instance.
	 *
	 * @var object|null
	 */
	private $checker = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'boot' ), 1 );
	}

	/**
	 * Whether the update library is bundled.
	 *
	 * @return bool
	 */
	public static function library_available() {
		return class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' );
	}

	/**
	 * Repository URL (filterable for forks/mirrors).
	 *
	 * @return string
	 */
	public static function repository() {
		/**
		 * Filters the GitHub repository used for updates.
		 *
		 * @param string $url Repository URL.
		 */
		return (string) apply_filters( 'vsk_news_core_update_repository', self::REPOSITORY );
	}

	/**
	 * Build the update checker.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! Settings::get( 'updates', 'enable_updates', true ) || ! self::library_available() ) {
			return;
		}
		$checker       = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			self::repository(),
			VSK_NEWS_CORE_FILE,
			self::SLUG
		);
		$this->checker = $checker;

		// Require the attached release ZIP (it contains vendor/ and the correct root folder);
		// never fall back to GitHub's auto-generated source archive.
		// GitHub's "latest release" endpoint ignores drafts and pre-releases, so only stable releases are offered.
		if ( ! method_exists( $checker, 'getVcsApi' ) ) {
			return;
		}
		$api = $checker->getVcsApi();
		if ( is_object( $api ) && method_exists( $api, 'enableReleaseAssets' ) ) {
			$require = 2; // Vcs\Api::REQUIRE_RELEASE_ASSETS.
			$api->enableReleaseAssets( '/^vsk-news-core\.zip$/i', $require );
		}
	}

	/**
	 * Information for the settings screen.
	 *
	 * @return array<string, mixed>
	 */
	public static function info() {
		return array(
			'version'      => VSK_NEWS_CORE_VERSION,
			'db_version'   => (string) get_option( Installer::DB_VERSION_OPTION, '0' ),
			'code_db'      => VSK_NEWS_CORE_DB_VERSION,
			'library'      => self::library_available(),
			'enabled'      => (bool) Settings::get( 'updates', 'enable_updates', true ),
			'repository'   => self::repository(),
			'auto_updates' => in_array( VSK_NEWS_CORE_BASENAME, (array) get_site_option( 'auto_update_plugins', array() ), true ),
		);
	}
}
