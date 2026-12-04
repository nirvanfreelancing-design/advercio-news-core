<?php
/**
 * Breaking news tests.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Brain\Monkey\Functions;
use Advercio\NewsCore\Breaking_News;

/**
 * @covers \Advercio\NewsCore\Breaking_News
 */
class BreakingNewsTest extends TestCase {

	public function test_status_respects_enabled_flag_and_schedule() {
		$now  = 1000000;
		$item = array( 'enabled' => true, 'start' => 0, 'end' => 0 );
		$this->assertSame( 'active', Breaking_News::status( $item, $now ) );
		$this->assertSame( 'disabled', Breaking_News::status( array_merge( $item, array( 'enabled' => false ) ), $now ) );
		$this->assertSame( 'scheduled', Breaking_News::status( array_merge( $item, array( 'start' => $now + 1 ) ), $now ) );
		$this->assertSame( 'expired', Breaking_News::status( array_merge( $item, array( 'end' => $now - 1 ) ), $now ) );
		$this->assertSame( 'active', Breaking_News::status( array_merge( $item, array( 'start' => $now - 10, 'end' => $now + 10 ) ), $now ) );
	}

	public function test_parse_local_datetime_uses_site_timezone() {
		// 2026-12-04 10:00 in Asia/Kolkata (UTC+5:30) = 04:30 UTC.
		$this->assertSame( gmmktime( 4, 30, 0, 12, 4, 2026 ), Breaking_News::parse_local_datetime( '2026-12-04T10:00' ) );
		$this->assertSame( 0, Breaking_News::parse_local_datetime( '' ) );
		$this->assertSame( 0, Breaking_News::parse_local_datetime( 'not a date' ) );
		$this->assertSame( 0, Breaking_News::parse_local_datetime( array() ) );
	}

	public function test_sanitize_item_requires_headline() {
		$result = Breaking_News::sanitize_item( array( 'headline' => '   ' ) );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'advercio_bn_headline', $result->get_error_code() );
	}

	public function test_sanitize_item_rejects_non_http_urls() {
		$result = Breaking_News::sanitize_item( array( 'headline' => 'X', 'url' => 'javascript:alert(1)' ) );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'advercio_bn_url', $result->get_error_code() );
	}

	public function test_sanitize_item_rejects_end_before_start() {
		$result = Breaking_News::sanitize_item(
			array(
				'headline' => 'X',
				'start'    => '2026-12-05T10:00',
				'end'      => '2026-12-05T09:00',
			)
		);
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'advercio_bn_dates', $result->get_error_code() );
	}

	public function test_sanitize_item_rejects_links_to_non_posts() {
		Functions\when( 'get_post_type' )->justReturn( 'page' );
		$result = Breaking_News::sanitize_item( array( 'headline' => 'X', 'post_id' => '12' ) );
		$this->assertInstanceOf( \WP_Error::class, $result );
	}

	public function test_sanitize_item_normalises_valid_data() {
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		$result = Breaking_News::sanitize_item(
			array(
				'headline' => '<b>बड़ी खबर</b>: संसद में बहस',
				'post_id'  => '42',
				'url'      => 'https://example.com/a',
				'enabled'  => '1',
				'priority' => '-4',
				'start'    => '',
			)
		);
		$this->assertIsArray( $result );
		$this->assertSame( 'बड़ी खबर: संसद में बहस', $result['headline'] );
		$this->assertSame( 42, $result['post_id'] );
		$this->assertSame( 'https://example.com/a', $result['url'] );
		$this->assertTrue( $result['enabled'] );
		$this->assertSame( 0, $result['priority'] );
		$this->assertSame( 0, $result['start'] );
	}

	public function test_headline_is_truncated() {
		$result = Breaking_News::sanitize_item( array( 'headline' => str_repeat( 'ख', 400 ) ) );
		$this->assertSame( Breaking_News::MAX_HEADLINE, mb_strlen( $result['headline'] ) );
	}

	public function test_resolve_url_prefers_published_linked_post() {
		Functions\when( 'get_post_status' )->justReturn( 'publish' );
		Functions\when( 'get_permalink' )->justReturn( 'https://vskawadh.com/news/1' );
		$this->assertSame( 'https://vskawadh.com/news/1', Breaking_News::resolve_url( array( 'post_id' => 1, 'url' => 'https://other.test' ) ) );
	}

	public function test_resolve_url_falls_back_to_external_url_when_post_unpublished() {
		Functions\when( 'get_post_status' )->justReturn( 'draft' );
		$this->assertSame( 'https://other.test', Breaking_News::resolve_url( array( 'post_id' => 1, 'url' => 'https://other.test' ) ) );
		$this->assertSame( '', Breaking_News::resolve_url( array( 'post_id' => 0, 'url' => '' ) ) );
	}
}
