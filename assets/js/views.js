/**
 * Advercio News Core: article view beacon.
 * Sends one request per article per dedupe window (client-side guard in localStorage);
 * the server applies its own duplicate and rate limits as well.
 */
( function () {
	'use strict';

	var cfg = window.advercioNewsCoreViews;
	if ( ! cfg || ! cfg.endpoint || ! window.fetch ) {
		return;
	}

	var key = 'advercio_v_' + cfg.postId;
	var now = Date.now();
	try {
		var last = parseInt( window.localStorage.getItem( key ), 10 ) || 0;
		if ( now - last < cfg.window * 1000 ) {
			return;
		}
		window.localStorage.setItem( key, String( now ) );
	} catch ( e ) {
		// Storage unavailable (private mode): rely on server-side de-duplication.
	}

	function send() {
		var headers = { 'Content-Type': 'application/json' };
		if ( cfg.nonce ) {
			headers[ 'X-WP-Nonce' ] = cfg.nonce;
		}
		window.fetch( cfg.endpoint, {
			method: 'POST',
			headers: headers,
			credentials: 'same-origin',
			keepalive: true,
			body: '{}'
		} ).catch( function () {} );
	}

	// Count only views that become visible (skips prerender / background tabs).
	if ( 'hidden' === document.visibilityState ) {
		document.addEventListener( 'visibilitychange', function onVisible() {
			if ( 'visible' === document.visibilityState ) {
				document.removeEventListener( 'visibilitychange', onVisible );
				send();
			}
		} );
	} else {
		send();
	}
}() );
