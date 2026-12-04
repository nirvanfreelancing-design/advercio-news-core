<?php
/**
 * Base test case with Brain Monkey and common WordPress stubs.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Advercio\NewsCore\Settings;
use Yoast\PHPUnitPolyfills\TestCases\TestCase as PolyfillTestCase;

/**
 * Base test case.
 */
abstract class TestCase extends PolyfillTestCase {

	/**
	 * Stored options for get_option() stub.
	 *
	 * @var array<string, mixed>
	 */
	protected $options = array();

	/**
	 * In-memory transients.
	 *
	 * @var array<string, mixed>
	 */
	protected $transients = array();

	/**
	 * Set up Brain Monkey and generic stubs.
	 *
	 * @return void
	 */
	protected function set_up() {
		parent::set_up();
		Monkey\setUp();
		Settings::flush_cache();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\stubs(
			array(
				'sanitize_text_field'     => static function ( $value ) {
					return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags_stub( (string) $value ) ) );
				},
				'sanitize_textarea_field' => static function ( $value ) {
					return trim( wp_strip_all_tags_stub( (string) $value ) );
				},
				'sanitize_key'            => static function ( $value ) {
					return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
				},
				'sanitize_hex_color'      => static function ( $color ) {
					return preg_match( '|^#([A-Fa-f0-9]{3}){1,2}$|', (string) $color ) ? $color : null;
				},
				'wp_strip_all_tags'       => static function ( $value ) {
					return wp_strip_all_tags_stub( (string) $value );
				},
				'strip_shortcodes'        => static function ( $value ) {
					return preg_replace( '/\[[^\]]*\]/', '', (string) $value );
				},
				'absint'                  => static function ( $value ) {
					return abs( (int) $value );
				},
				'esc_url_raw'             => static function ( $url, $protocols = null ) {
					$url    = trim( (string) $url );
					$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
					if ( ! filter_var( $url, FILTER_VALIDATE_URL ) || ( $protocols && ! in_array( $scheme, $protocols, true ) ) ) {
						return '';
					}
					return $url;
				},
				'wp_timezone'             => static function () {
					return new \DateTimeZone( 'Asia/Kolkata' );
				},
				'apply_filters'           => static function ( $hook, $value ) {
					return $value;
				},
				'get_option'              => function ( $name, $fallback = false ) {
					return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $fallback;
				},
				'get_transient'           => function ( $key ) {
					return array_key_exists( $key, $this->transients ) ? $this->transients[ $key ] : false;
				},
				'set_transient'           => function ( $key, $value ) {
					$this->transients[ $key ] = $value;
					return true;
				},
				'wp_using_ext_object_cache' => false,
			)
		);
	}

	/**
	 * Tear down Brain Monkey.
	 *
	 * @return void
	 */
	protected function tear_down() {
		Monkey\tearDown();
		Settings::flush_cache();
		parent::tear_down();
	}
}

/**
 * Strip tags like WordPress does (simplified).
 *
 * @param string $text Text.
 * @return string
 */
function wp_strip_all_tags_stub( $text ) {
	$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
	return trim( strip_tags( (string) $text ) );
}
