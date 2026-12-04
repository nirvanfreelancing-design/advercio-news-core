<?php
/**
 * Article metadata tests.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Advercio\NewsCore\Article_Meta;

/**
 * @covers \Advercio\NewsCore\Article_Meta
 */
class ArticleMetaTest extends TestCase {

	public function test_reading_time_counts_devanagari_words() {
		$words   = str_repeat( 'यह एक समाचार लेख है ', 100 ); // 500 words.
		$minutes = Article_Meta::calculate_reading_time( '<p>' . $words . '</p>', 200 );
		$this->assertSame( 3, $minutes );
	}

	public function test_reading_time_ignores_markup_and_shortcodes() {
		$this->assertSame( 1, Article_Meta::calculate_reading_time( '<p>एक</p>[gallery ids="1,2"]', 200 ) );
		$this->assertSame( 0, Article_Meta::calculate_reading_time( '<p> </p>[gallery]', 200 ) );
	}

	public function test_reading_time_guards_against_zero_speed() {
		$this->assertSame( 2, Article_Meta::calculate_reading_time( 'a b', 0 ) );
	}

	public function test_priority_is_whitelisted() {
		$this->assertSame( 3, Article_Meta::sanitize_priority( '3' ) );
		$this->assertSame( 0, Article_Meta::sanitize_priority( 7 ) );
		$this->assertSame( 0, Article_Meta::sanitize_priority( 'high' ) );
		$this->assertSame( 0, Article_Meta::sanitize_priority( -1 ) );
	}

	public function test_text_is_sanitized_and_truncated_multibyte_safely() {
		$value = Article_Meta::sanitize_text( str_repeat( 'क', 400 ), 120 );
		$this->assertSame( 120, mb_strlen( $value ) );
		$this->assertSame( 'Reporter', Article_Meta::sanitize_text( '<b>Reporter</b>', 120 ) );
		$this->assertSame( '', Article_Meta::sanitize_text( array( 'x' ), 120 ) );
	}

	public function test_text_fields_use_protected_meta_keys() {
		foreach ( array_keys( Article_Meta::text_fields() ) as $key ) {
			$this->assertStringStartsWith( '_advercio_', $key, 'Meta keys must be protected (leading underscore).' );
		}
	}
}
