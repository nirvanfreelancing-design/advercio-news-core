<?php
/**
 * PHPUnit bootstrap for isolated unit tests.
 *
 * These tests use Brain Monkey to stub WordPress functions. They verify the
 * plugin's own logic (validation, sanitization, scheduling, rankings maths)
 * but DO NOT replace integration testing inside a real WordPress install.
 * See docs/STAGING-CHECKLIST.md.
 *
 * @package Advercio\NewsCore\Tests
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/advercio-wp/' );
}
require_once __DIR__ . '/phpstan-bootstrap.php';

foreach ( array(
	'MINUTE_IN_SECONDS' => 60,
	'HOUR_IN_SECONDS'   => 3600,
	'DAY_IN_SECONDS'    => 86400,
	'ARRAY_A'           => 'ARRAY_A',
) as $advercio_const => $advercio_value ) {
	if ( ! defined( $advercio_const ) ) {
		define( $advercio_const, $advercio_value );
	}
}

require_once __DIR__ . '/stubs/class-wp-error.php';
require_once dirname( __DIR__ ) . '/includes/class-autoloader.php';
\Advercio\NewsCore\Autoloader::register();
