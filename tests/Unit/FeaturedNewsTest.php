<?php
/**
 * Featured news tests.
 *
 * @package VSK\NewsCore\Tests
 */

namespace VSK\NewsCore\Tests\Unit;

use VSK\NewsCore\Featured_News;

/**
 * @covers \VSK\NewsCore\Featured_News
 */
class FeaturedNewsTest extends TestCase {

	public function test_visibility_rules() {
		$now = 5000;
		$this->assertTrue( Featured_News::is_visible( 'active', 0, $now ) );
		$this->assertTrue( Featured_News::is_visible( 'active', $now + 1, $now ) );
		$this->assertFalse( Featured_News::is_visible( 'active', $now, $now ) );
		$this->assertFalse( Featured_News::is_visible( 'disabled', 0, $now ) );
		$this->assertFalse( Featured_News::is_visible( '', 0, $now ) );
	}
}
