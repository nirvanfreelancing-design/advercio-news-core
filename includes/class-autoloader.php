<?php
/**
 * Class autoloader.
 *
 * Maps classes in the Advercio\NewsCore namespace to WordPress-style file names:
 * Advercio\NewsCore\Breaking_News => includes/class-breaking-news.php
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader for plugin classes.
 */
final class Autoloader {

	/**
	 * Namespace prefix handled by this autoloader.
	 */
	const PREFIX = 'Advercio\\NewsCore\\';

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Convert a class name to its file path.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return string|null Absolute file path or null when not handled.
	 */
	public static function file_for( $class_name ) {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return null;
		}
		$relative = substr( $class_name, strlen( self::PREFIX ) );
		$parts    = explode( '\\', $relative );
		$class    = array_pop( $parts );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
		$dir      = '';
		foreach ( $parts as $part ) {
			$dir .= strtolower( str_replace( '_', '-', $part ) ) . '/';
		}
		return dirname( __DIR__ ) . '/includes/' . $dir . $file;
	}

	/**
	 * Load a class file.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function load( $class_name ) {
		$file = self::file_for( $class_name );
		if ( $file && is_readable( $file ) ) {
			require_once $file;
		}
	}
}
