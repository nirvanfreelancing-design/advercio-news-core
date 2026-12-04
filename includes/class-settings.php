<?php
/**
 * Plugin settings (Settings API).
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Schema-driven settings stored in a single option.
 */
class Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'advercio_news_core_settings';

	/**
	 * Settings group.
	 */
	const GROUP = 'advercio_news_core_settings_group';

	/**
	 * Settings page slug.
	 */
	const PAGE = 'advercio-news-core-settings';

	/**
	 * Per-request cache of the option.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static $cache = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_filter(
			'option_page_capability_' . self::GROUP,
			static function () {
				return Plugin::admin_capability();
			}
		);
	}

	/**
	 * Tabs shown on the settings screen: id => label.
	 *
	 * @return array<string, string>
	 */
	public static function tabs() {
		return array(
			'general'     => __( 'General', 'advercio-news-core' ),
			'breaking'    => __( 'Breaking News', 'advercio-news-core' ),
			'featured'    => __( 'Featured News', 'advercio-news-core' ),
			'trending'    => __( 'Trending News', 'advercio-news-core' ),
			'meta'        => __( 'Article Metadata', 'advercio-news-core' ),
			'labels'      => __( 'Editorial Labels', 'advercio-news-core' ),
			'display'     => __( 'Display', 'advercio-news-core' ),
			'maintenance' => __( 'Database Maintenance', 'advercio-news-core' ),
			'updates'     => __( 'Plugin Updates', 'advercio-news-core' ),
		);
	}

	/**
	 * Field schema: section => field => definition.
	 *
	 * Types: bool, int (min/max), select (choices), color, text.
	 * Call after 'init' so labels are translated.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function schema() {
		return array(
			'general'     => array(
				'enable_frontend_css' => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Load the plugin front-end stylesheet', 'advercio-news-core' ),
					'help'    => __( 'Disable if your theme fully styles Advercio blocks itself.', 'advercio-news-core' ),
				),
			),
			'breaking'    => array(
				'enabled'     => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Enable breaking news ticker output', 'advercio-news-core' ),
				),
				'title'       => array(
					'type'    => 'text',
					'default' => 'ब्रेकिंग न्यूज़',
					'label'   => __( 'Ticker label', 'advercio-news-core' ),
				),
				'mode'        => array(
					'type'    => 'select',
					'default' => 'scroll',
					'choices' => array(
						'scroll' => __( 'Scrolling ticker', 'advercio-news-core' ),
						'static' => __( 'Static ticker (rotating)', 'advercio-news-core' ),
					),
					'label'   => __( 'Default display mode', 'advercio-news-core' ),
				),
				'speed'       => array(
					'type'    => 'int',
					'default' => 50,
					'min'     => 10,
					'max'     => 300,
					'label'   => __( 'Scroll speed (pixels per second)', 'advercio-news-core' ),
				),
				'interval'    => array(
					'type'    => 'int',
					'default' => 5,
					'min'     => 2,
					'max'     => 60,
					'label'   => __( 'Static ticker rotation interval (seconds)', 'advercio-news-core' ),
				),
				'max_items'   => array(
					'type'    => 'int',
					'default' => 10,
					'min'     => 1,
					'max'     => 50,
					'label'   => __( 'Maximum headlines shown', 'advercio-news-core' ),
				),
				'bg_color'    => array(
					'type'    => 'color',
					'default' => '#A51D16',
					'label'   => __( 'Ticker background colour', 'advercio-news-core' ),
				),
				'text_color'  => array(
					'type'    => 'color',
					'default' => '#FFFFFF',
					'label'   => __( 'Ticker text colour', 'advercio-news-core' ),
				),
				'label_color' => array(
					'type'    => 'color',
					'default' => '#142B45',
					'label'   => __( 'Ticker label background colour', 'advercio-news-core' ),
				),
			),
			'featured'    => array(
				'max_items'           => array(
					'type'    => 'int',
					'default' => 6,
					'min'     => 1,
					'max'     => 50,
					'label'   => __( 'Default number of featured articles', 'advercio-news-core' ),
				),
				'default_expiry_days' => array(
					'type'    => 'int',
					'default' => 0,
					'min'     => 0,
					'max'     => 365,
					'label'   => __( 'Default expiry (days, 0 = never)', 'advercio-news-core' ),
				),
			),
			'trending'    => array(
				'enabled'         => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Track article views', 'advercio-news-core' ),
				),
				'default_period'  => array(
					'type'    => 'select',
					'default' => 'week',
					'choices' => array(
						'day'   => __( 'Today', 'advercio-news-core' ),
						'week'  => __( 'Last 7 days', 'advercio-news-core' ),
						'month' => __( 'Last 30 days', 'advercio-news-core' ),
						'all'   => __( 'All time', 'advercio-news-core' ),
					),
					'label'   => __( 'Default trending period', 'advercio-news-core' ),
				),
				'dedupe_minutes'  => array(
					'type'    => 'int',
					'default' => 30,
					'min'     => 1,
					'max'     => 1440,
					'label'   => __( 'Count a visitor once per article every N minutes', 'advercio-news-core' ),
				),
				'rate_limit'      => array(
					'type'    => 'int',
					'default' => 60,
					'min'     => 5,
					'max'     => 1000,
					'label'   => __( 'Maximum counted views per visitor per hour', 'advercio-news-core' ),
				),
				'exclude_editors' => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Exclude views by users who can edit the article (incl. previews)', 'advercio-news-core' ),
				),
				'exclude_bots'    => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Exclude known bots and crawlers', 'advercio-news-core' ),
				),
				'retention_days'  => array(
					'type'    => 'int',
					'default' => 400,
					'min'     => 31,
					'max'     => 3650,
					'label'   => __( 'Keep daily view history for N days', 'advercio-news-core' ),
					'help'    => __( 'All-time totals are kept permanently.', 'advercio-news-core' ),
				),
				'cache_minutes'   => array(
					'type'    => 'int',
					'default' => 10,
					'min'     => 1,
					'max'     => 1440,
					'label'   => __( 'Cache trending rankings for N minutes', 'advercio-news-core' ),
				),
			),
			'meta'        => array(
				'auto_reading_time' => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Calculate reading time automatically when empty', 'advercio-news-core' ),
				),
				'words_per_minute'  => array(
					'type'    => 'int',
					'default' => 200,
					'min'     => 50,
					'max'     => 1000,
					'label'   => __( 'Reading speed (words per minute)', 'advercio-news-core' ),
				),
			),
			'labels'      => array(
				'show_in_blocks' => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Show editorial labels in Advercio blocks', 'advercio-news-core' ),
				),
				'admin_column'   => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Show label column and filter on the Posts screen', 'advercio-news-core' ),
				),
			),
			'display'     => array(
				'image_size'    => array(
					'type'    => 'select',
					'default' => 'medium_large',
					'choices' => array(
						'thumbnail'    => __( 'Thumbnail', 'advercio-news-core' ),
						'medium'       => __( 'Medium', 'advercio-news-core' ),
						'medium_large' => __( 'Medium large', 'advercio-news-core' ),
						'large'        => __( 'Large', 'advercio-news-core' ),
					),
					'label'   => __( 'Default image size', 'advercio-news-core' ),
				),
				'show_image'    => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Show images by default', 'advercio-news-core' ),
				),
				'show_excerpt'  => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Show excerpts by default', 'advercio-news-core' ),
				),
				'show_date'     => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Show dates by default', 'advercio-news-core' ),
				),
				'excerpt_words' => array(
					'type'    => 'int',
					'default' => 25,
					'min'     => 5,
					'max'     => 100,
					'label'   => __( 'Excerpt length (words)', 'advercio-news-core' ),
				),
			),
			'maintenance' => array(
				'delete_on_uninstall' => array(
					'type'    => 'bool',
					'default' => false,
					'label'   => __( 'Delete all Advercio News Core data when the plugin is deleted', 'advercio-news-core' ),
					'help'    => __( 'Leave unchecked to keep breaking news, view statistics, metadata and labels if the plugin is removed.', 'advercio-news-core' ),
				),
			),
			'updates'     => array(
				'enable_updates' => array(
					'type'    => 'bool',
					'default' => true,
					'label'   => __( 'Check GitHub Releases for plugin updates', 'advercio-news-core' ),
				),
			),
		);
	}

	/**
	 * Default values for every field.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function defaults() {
		$defaults = array();
		foreach ( self::schema() as $section => $fields ) {
			foreach ( $fields as $key => $field ) {
				$defaults[ $section ][ $key ] = $field['default'];
			}
		}
		return $defaults;
	}

	/**
	 * Merge stored values over defaults (adds new keys after upgrades, keeps existing values).
	 *
	 * @param array<string, mixed> $stored Stored option.
	 * @return array<string, array<string, mixed>>
	 */
	public static function merge_defaults( array $stored ) {
		$merged = self::defaults();
		$schema = self::schema();
		foreach ( $merged as $section => $fields ) {
			if ( ! isset( $stored[ $section ] ) || ! is_array( $stored[ $section ] ) ) {
				continue;
			}
			foreach ( $fields as $key => $default ) {
				if ( array_key_exists( $key, $stored[ $section ] ) ) {
					// Re-validate on read: the option may have been written without the Settings API.
					$merged[ $section ][ $key ] = self::sanitize_field( $schema[ $section ][ $key ], $stored[ $section ][ $key ] );
				}
			}
		}
		return $merged;
	}

	/**
	 * All settings.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = self::merge_defaults( is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	/**
	 * Get one setting.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field key.
	 * @param mixed  $fallback Fallback when unknown.
	 * @return mixed
	 */
	public static function get( $section, $key, $fallback = null ) {
		$all = self::all();
		return isset( $all[ $section ][ $key ] ) ? $all[ $section ][ $key ] : $fallback;
	}

	/**
	 * Clear the per-request cache.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Register the option with the Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * Only the submitted tab is replaced; other tabs keep their stored values.
	 * A missing checkbox in the submitted tab means "off".
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, array<string, mixed>>
	 */
	public static function sanitize( $input ) {
		$current = self::merge_defaults( (array) get_option( self::OPTION, array() ) );
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$schema = self::schema();
		$tab    = isset( $input['_tab'] ) && is_string( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';

		if ( '' === $tab ) {
			// Programmatic update_option() with a full array: sanitize every provided value, keep the rest.
			foreach ( $schema as $section => $fields ) {
				if ( ! isset( $input[ $section ] ) || ! is_array( $input[ $section ] ) ) {
					continue;
				}
				foreach ( $fields as $key => $field ) {
					if ( array_key_exists( $key, $input[ $section ] ) ) {
						$current[ $section ][ $key ] = self::sanitize_field( $field, $input[ $section ][ $key ] );
					}
				}
			}
			self::flush_cache();
			return $current;
		}

		if ( ! isset( $schema[ $tab ] ) ) {
			return $current;
		}

		// Form submission of a single tab: absent checkboxes mean "off".
		$submitted = isset( $input[ $tab ] ) && is_array( $input[ $tab ] ) ? $input[ $tab ] : array();
		foreach ( $schema[ $tab ] as $key => $field ) {
			$raw                     = array_key_exists( $key, $submitted ) ? $submitted[ $key ] : null;
			$current[ $tab ][ $key ] = self::sanitize_field( $field, $raw );
		}

		self::flush_cache();
		return $current;
	}

	/**
	 * Sanitize a single field value according to its schema definition.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Raw value (null when absent).
	 * @return mixed
	 */
	public static function sanitize_field( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'bool':
				return ! empty( $value ) && '0' !== $value;
			case 'int':
				$int = is_numeric( $value ) ? (int) $value : (int) $field['default'];
				if ( isset( $field['min'] ) ) {
					$int = max( (int) $field['min'], $int );
				}
				if ( isset( $field['max'] ) ) {
					$int = min( (int) $field['max'], $int );
				}
				return $int;
			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return array_key_exists( $value, $field['choices'] ) ? $value : $field['default'];
			case 'color':
				$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : null;
				return $color ? $color : $field['default'];
			case 'text':
			default:
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : $field['default'];
		}
	}
}
