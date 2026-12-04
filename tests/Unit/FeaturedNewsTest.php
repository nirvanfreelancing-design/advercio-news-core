<?php
/**
 * Featured news tests.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Advercio\NewsCore\Featured_News;

/**
 * @covers \Advercio\NewsCore\Featured_News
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
