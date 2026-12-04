<?php
/**
 * Duplicate-view prevention and rate limiting for view tracking.
 *
 * Uses the persistent object cache when available (Redis/Memcached: atomic,
 * no database writes). Falls back to transients otherwise, which write to
 * wp_options; see docs/VIEW-TRACKING.md for the trade-offs.
 *
 * @package Advercio\NewsCore
 */

namespace Advercio\NewsCore;

defined( 'ABSPATH' ) || exit;

/**
 * Small cache-backed limiter.
 */
class View_Limiter {

	/**
	 * Cache group.
	 */
	const GROUP = 'advercio_news_core_views';

	/**
	 * Anonymous, non-reversible visitor fingerprint.
	 *
	 * Raw IP addresses are never stored. The hash is salted with a site secret
	 * and rotates daily so it cannot be used to follow visitors over time.
	 *
	 * @param string $ip         Client IP.
	 * @param string $user_agent User agent.
	 * @param int    $user_id    Logged-in user id (0 for anonymous).
	 * @param string $salt       Site secret.
	 * @param string $day        Day marker (Y-m-d).
	 * @return string 32-char hex string.
	 */
	public static function fingerprint( $ip, $user_agent, $user_id, $salt, $day ) {
		$identity = $user_id > 0 ? 'u:' . (int) $user_id : 'a:' . $ip . '|' . $user_agent;
		return substr( hash_hmac( 'sha256', $identity . '|' . $day, $salt ), 0, 32 );
	}

	/**
	 * Returns true the first time a key is seen within the TTL, false afterwards.
	 *
	 * @param string $key Key.
	 * @param int    $ttl Seconds.
	 * @return bool
	 */
	public static function first_seen( $key, $ttl ) {
		if ( wp_using_ext_object_cache() ) {
			return (bool) wp_cache_add( $key, 1, self::GROUP, $ttl );
		}
		$transient = 'advnc_s_' . $key;
		if ( false !== get_transient( $transient ) ) {
			return false;
		}
		set_transient( $transient, 1, $ttl );
		return true;
	}

	/**
	 * Increment a counter and report whether it is still within the limit.
	 *
	 * @param string $key   Key.
	 * @param int    $limit Maximum allowed hits within the window.
	 * @param int    $ttl   Window in seconds.
	 * @return bool True when allowed.
	 */
	public static function within_limit( $key, $limit, $ttl ) {
		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $key, 0, self::GROUP, $ttl );
			$count = wp_cache_incr( $key, 1, self::GROUP );
			return false !== $count && (int) $count <= $limit;
		}
		$transient = 'advnc_r_' . $key;
		$count     = (int) get_transient( $transient );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $transient, $count + 1, $ttl );
		return true;
	}
}
