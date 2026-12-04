<?php
/**
 * Trending / view tracking tests.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Advercio\NewsCore\Trending_News;
use Advercio\NewsCore\View_Limiter;

/**
 * @covers \Advercio\NewsCore\Trending_News
 * @covers \Advercio\NewsCore\View_Limiter
 */
class TrendingNewsTest extends TestCase {

	public function test_bot_detection() {
		$this->assertTrue( Trending_News::is_bot( 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)' ) );
		$this->assertTrue( Trending_News::is_bot( 'facebookexternalhit/1.1' ) );
		$this->assertTrue( Trending_News::is_bot( 'curl/8.0' ) );
		$this->assertTrue( Trending_News::is_bot( '' ) );
		$this->assertFalse( Trending_News::is_bot( 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Mobile Safari/537.36' ) );
	}

	public function test_period_start_in_site_timezone() {
		// 2026-12-03 20:00 UTC = 2026-12-04 01:30 in Asia/Kolkata.
		$now = gmmktime( 20, 0, 0, 12, 3, 2026 );
		$this->assertSame( '2026-12-04', Trending_News::period_start( 'day', $now ) );
		$this->assertSame( '2026-11-28', Trending_News::period_start( 'week', $now ) );
		$this->assertSame( '2026-11-05', Trending_News::period_start( 'month', $now ) );
		$this->assertSame( '', Trending_News::period_start( 'all', $now ) );
	}

	public function test_sanitize_period_falls_back_to_setting() {
		$this->assertSame( 'month', Trending_News::sanitize_period( 'month' ) );
		$this->assertSame( 'week', Trending_News::sanitize_period( 'year' ) );
		$this->assertSame( 'week', Trending_News::sanitize_period( null ) );
	}

	public function test_fingerprint_is_stable_anonymous_and_rotates_daily() {
		$a = View_Limiter::fingerprint( '203.0.113.5', 'UA', 0, 'salt', '2026-12-04' );
		$this->assertSame( $a, View_Limiter::fingerprint( '203.0.113.5', 'UA', 0, 'salt', '2026-12-04' ) );
		$this->assertSame( 32, strlen( $a ) );
		$this->assertStringNotContainsString( '203.0.113.5', $a );
		$this->assertNotSame( $a, View_Limiter::fingerprint( '203.0.113.5', 'UA', 0, 'salt', '2026-12-05' ) );
		$this->assertNotSame( $a, View_Limiter::fingerprint( '203.0.113.6', 'UA', 0, 'salt', '2026-12-04' ) );
		// Logged-in users are identified by account, not network.
		$this->assertSame(
			View_Limiter::fingerprint( '1.1.1.1', 'A', 7, 'salt', '2026-12-04' ),
			View_Limiter::fingerprint( '2.2.2.2', 'B', 7, 'salt', '2026-12-04' )
		);
	}

	public function test_first_seen_deduplicates_within_window() {
		$this->assertTrue( View_Limiter::first_seen( 'k1', 60 ) );
		$this->assertFalse( View_Limiter::first_seen( 'k1', 60 ) );
		$this->assertTrue( View_Limiter::first_seen( 'k2', 60 ) );
	}

	public function test_rate_limit_blocks_after_limit() {
		for ( $i = 0; $i < 3; $i++ ) {
			$this->assertTrue( View_Limiter::within_limit( 'r1', 3, 3600 ) );
		}
		$this->assertFalse( View_Limiter::within_limit( 'r1', 3, 3600 ) );
		$this->assertTrue( View_Limiter::within_limit( 'r2', 3, 3600 ) );
	}
}
