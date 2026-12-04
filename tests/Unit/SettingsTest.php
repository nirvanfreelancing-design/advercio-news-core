<?php
/**
 * Settings tests.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Advercio\NewsCore\Settings;

/**
 * @covers \Advercio\NewsCore\Settings
 */
class SettingsTest extends TestCase {

	public function test_every_field_has_a_valid_default() {
		foreach ( Settings::schema() as $section => $fields ) {
			foreach ( $fields as $key => $field ) {
				$this->assertSame(
					$field['default'],
					Settings::sanitize_field( $field, $field['default'] ),
					"Default of {$section}.{$key} must survive its own sanitizer."
				);
			}
		}
	}

	public function test_every_settings_tab_has_a_schema_section() {
		$this->assertSame( array_keys( Settings::tabs() ), array_keys( Settings::schema() ) );
	}

	public function test_int_fields_are_clamped() {
		$field = array( 'type' => 'int', 'default' => 10, 'min' => 1, 'max' => 50 );
		$this->assertSame( 1, Settings::sanitize_field( $field, -5 ) );
		$this->assertSame( 50, Settings::sanitize_field( $field, 9999 ) );
		$this->assertSame( 10, Settings::sanitize_field( $field, 'abc' ) );
		$this->assertSame( 7, Settings::sanitize_field( $field, '7' ) );
	}

	public function test_select_rejects_unknown_choices() {
		$field = array( 'type' => 'select', 'default' => 'scroll', 'choices' => array( 'scroll' => 'S', 'static' => 'T' ) );
		$this->assertSame( 'static', Settings::sanitize_field( $field, 'static' ) );
		$this->assertSame( 'scroll', Settings::sanitize_field( $field, '<script>' ) );
		$this->assertSame( 'scroll', Settings::sanitize_field( $field, array( 'static' ) ) );
	}

	public function test_color_falls_back_on_invalid_value() {
		$field = array( 'type' => 'color', 'default' => '#A51D16' );
		$this->assertSame( '#ffffff', Settings::sanitize_field( $field, '#ffffff' ) );
		$this->assertSame( '#A51D16', Settings::sanitize_field( $field, 'red;background:url(x)' ) );
	}

	public function test_text_is_stripped() {
		$field = array( 'type' => 'text', 'default' => '' );
		$this->assertSame( 'ब्रेकिंग', Settings::sanitize_field( $field, 'ब्रेकिंग <script>alert(1)</script>' ) );
	}

	public function test_bool_fields() {
		$field = array( 'type' => 'bool', 'default' => true );
		$this->assertTrue( Settings::sanitize_field( $field, '1' ) );
		$this->assertFalse( Settings::sanitize_field( $field, null ) );
		$this->assertFalse( Settings::sanitize_field( $field, '0' ) );
	}

	public function test_merge_defaults_keeps_stored_values_and_adds_new_keys() {
		$merged = Settings::merge_defaults(
			array(
				'breaking' => array( 'speed' => 99 ),
				'unknown'  => array( 'x' => 1 ),
			)
		);
		$this->assertSame( 99, $merged['breaking']['speed'] );
		$this->assertSame( 'scroll', $merged['breaking']['mode'] );
		$this->assertArrayNotHasKey( 'unknown', $merged );
	}

	public function test_tab_submission_only_changes_that_tab_and_unchecked_boxes_mean_off() {
		$this->options[ Settings::OPTION ] = Settings::merge_defaults(
			array( 'featured' => array( 'max_items' => 9 ) )
		);
		$result = Settings::sanitize(
			array(
				'_tab'     => 'trending',
				'trending' => array( 'dedupe_minutes' => '15' ),
				'featured' => array( 'max_items' => 1 ), // Not the submitted tab: ignored.
			)
		);
		$this->assertSame( 15, $result['trending']['dedupe_minutes'] );
		$this->assertFalse( $result['trending']['enabled'] );
		$this->assertSame( 9, $result['featured']['max_items'] );
	}

	public function test_programmatic_update_sanitizes_given_values_only() {
		$result = Settings::sanitize( array( 'breaking' => array( 'max_items' => 500 ) ) );
		$this->assertSame( 50, $result['breaking']['max_items'] );
		$this->assertTrue( $result['breaking']['enabled'] );
	}

	public function test_non_array_input_returns_current_settings() {
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'garbage' ) );
	}

	public function test_get_reads_merged_values() {
		$this->options[ Settings::OPTION ] = array( 'display' => array( 'excerpt_words' => 40 ) );
		$this->assertSame( 40, Settings::get( 'display', 'excerpt_words' ) );
		$this->assertTrue( Settings::get( 'display', 'show_image' ) );
		$this->assertSame( 'fallback', Settings::get( 'nope', 'nope', 'fallback' ) );
	}

	public function test_uninstall_deletion_is_opt_in() {
		$this->assertFalse( Settings::defaults()['maintenance']['delete_on_uninstall'] );
	}
}
