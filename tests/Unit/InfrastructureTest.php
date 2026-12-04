<?php
/**
 * Autoloader, installer, shortcodes, renderer and release metadata tests.
 *
 * @package Advercio\NewsCore\Tests
 */

namespace Advercio\NewsCore\Tests\Unit;

use Brain\Monkey\Functions;
use Advercio\NewsCore\Autoloader;
use Advercio\NewsCore\Blocks;
use Advercio\NewsCore\Installer;
use Advercio\NewsCore\Renderer;
use Advercio\NewsCore\Shortcodes;

/**
 * @covers \Advercio\NewsCore\Autoloader
 * @covers \Advercio\NewsCore\Installer
 * @covers \Advercio\NewsCore\Shortcodes
 * @covers \Advercio\NewsCore\Renderer
 */
class InfrastructureTest extends TestCase {

	public function test_autoloader_maps_class_names_to_wordpress_file_names() {
		$root = dirname( __DIR__, 2 );
		$this->assertSame( $root . '/includes/class-breaking-news.php', Autoloader::file_for( 'Advercio\\NewsCore\\Breaking_News' ) );
		$this->assertSame( $root . '/includes/class-rest-api.php', Autoloader::file_for( 'Advercio\\NewsCore\\Rest_Api' ) );
		$this->assertNull( Autoloader::file_for( 'Other\\Thing' ) );
	}

	public function test_every_plugin_class_file_exists() {
		foreach ( glob( dirname( __DIR__, 2 ) . '/includes/class-*.php' ) as $file ) {
			$this->assertFileExists( $file );
		}
		foreach ( array( 'Plugin', 'Installer', 'Settings', 'News_Labels', 'Article_Meta', 'Breaking_News', 'Featured_News', 'Trending_News', 'View_Limiter', 'Renderer', 'Blocks', 'Shortcodes', 'Rest_Api', 'Cron', 'Updater', 'Admin', 'Dashboard' ) as $class ) {
			$this->assertFileExists( Autoloader::file_for( 'Advercio\\NewsCore\\' . $class ), $class );
		}
	}

	public function test_default_labels() {
		$this->assertSame(
			array( 'विशेष समाचार', 'बड़ी खबर', 'एक्सक्लूसिव', 'विश्लेषण', 'महत्वपूर्ण', 'संपादकीय' ),
			array_keys( Installer::default_labels() )
		);
		foreach ( Installer::default_labels() as $color ) {
			$this->assertMatchesRegularExpression( '/^#[0-9A-F]{6}$/i', $color );
		}
	}

	public function test_migrations_are_ordered_and_end_at_current_schema_version() {
		$versions = array_keys( Installer::migrations() );
		$sorted   = $versions;
		usort( $sorted, 'version_compare' );
		$this->assertSame( $sorted, $versions );
		$this->assertSame( ADVERCIO_NEWS_CORE_DB_VERSION, end( $versions ) );
		foreach ( Installer::migrations() as $callback ) {
			$this->assertIsCallable( $callback );
		}
	}

	public function test_shortcode_attributes_map_to_block_attributes() {
		$mapped = Shortcodes::map_atts(
			array(
				'count'      => '4',
				'show_image' => '0',
				'period'     => 'day',
				'bogus'      => 'x',
				'title'      => '<i>Top</i>',
			)
		);
		$this->assertSame(
			array(
				'count'     => '4',
				'showImage' => '0',
				'title'     => 'Top',
				'period'    => 'day',
			),
			$mapped
		);
		$this->assertSame( array(), Shortcodes::map_atts( '' ) );
	}

	public function test_shortcode_category_slug_is_resolved() {
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( 'get_term_by' )->justReturn( (object) array( 'term_id' => 12 ) );
		$this->assertSame( 12, Shortcodes::map_atts( array( 'category' => 'rajniti' ) )['category'] );
	}

	public function test_list_attributes_are_clamped_and_validated() {
		$atts = Renderer::normalize_list_atts(
			array(
				'count'     => 999,
				'columns'   => 0,
				'layout'    => 'carousel',
				'imageSize' => '../../etc',
				'showImage' => 'false',
				'period'    => 'decade',
			)
		);
		$this->assertSame( 50, $atts['count'] );
		$this->assertSame( 1, $atts['columns'] );
		$this->assertSame( 'grid', $atts['layout'] );
		$this->assertSame( 'medium_large', $atts['imageSize'] );
		$this->assertFalse( $atts['showImage'] );
		$this->assertSame( 'week', $atts['period'] );
	}

	public function test_block_json_files_match_registered_blocks() {
		$root = dirname( __DIR__, 2 );
		foreach ( array_keys( Blocks::blocks() ) as $dir ) {
			$file = $root . '/blocks/' . $dir . '/block.json';
			$this->assertFileExists( $file );
			$json = json_decode( (string) file_get_contents( $file ), true );
			$this->assertSame( 'advercio-news-core/' . $dir, $json['name'] );
			$this->assertSame( 'advercio-news-core-blocks', $json['editorScript'] );
			$this->assertSame( 'advercio-news-core', $json['textdomain'] );
		}
	}

	public function test_versions_are_consistent_across_release_files() {
		$root   = dirname( __DIR__, 2 );
		$main   = (string) file_get_contents( $root . '/advercio-news-core.php' );
		$readme = (string) file_get_contents( $root . '/readme.txt' );
		preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $main, $header );
		preg_match( "/define\\( 'ADVERCIO_NEWS_CORE_VERSION', '([^']+)' \\)/", $main, $constant );
		preg_match( '/^Stable tag:\s*(\S+)/m', $readme, $stable );
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $header[1], 'Semantic version required.' );
		$this->assertSame( $header[1], $constant[1] );
		$this->assertSame( $header[1], $stable[1] );
	}
}
