/**
 * Advercio News Core: breaking news ticker.
 * Scroll mode: duplicates the item list once and animates by CSS at a constant px/s speed.
 * Static mode: rotates one headline at a time. Pauses on hover/focus and honours reduced motion.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function initScroll( ticker ) {
		var track = ticker.querySelector( '.advercio-ticker__track' );
		if ( ! track || track.getAttribute( 'data-cloned' ) ) {
			return;
		}
		var items = Array.prototype.slice.call( track.children );
		items.forEach( function ( item ) {
			var clone = item.cloneNode( true );
			clone.setAttribute( 'aria-hidden', 'true' );
			Array.prototype.forEach.call( clone.querySelectorAll( 'a' ), function ( a ) {
				a.setAttribute( 'tabindex', '-1' );
			} );
			track.appendChild( clone );
		} );
		track.setAttribute( 'data-cloned', '1' );

		var speed = parseInt( ticker.getAttribute( 'data-speed' ), 10 ) || 50;
		var distance = track.scrollWidth / 2;
		ticker.style.setProperty( '--advercio-ticker-duration', Math.max( 5, distance / speed ) + 's' );
		ticker.classList.add( 'is-ready' );

		var button = ticker.querySelector( '.advercio-ticker__pause' );
		if ( button ) {
			button.addEventListener( 'click', function () {
				var paused = ticker.classList.toggle( 'is-paused' );
				button.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
			} );
		}
	}

	function initStatic( ticker ) {
		var items = ticker.querySelectorAll( '.advercio-ticker__item' );
		if ( items.length < 2 || reduceMotion ) {
			return;
		}
		var interval = ( parseInt( ticker.getAttribute( 'data-interval' ), 10 ) || 5 ) * 1000;
		var index = 0;
		var hovering = false;
		ticker.addEventListener( 'mouseenter', function () { hovering = true; } );
		ticker.addEventListener( 'mouseleave', function () { hovering = false; } );
		ticker.addEventListener( 'focusin', function () { hovering = true; } );
		ticker.addEventListener( 'focusout', function () { hovering = false; } );
		window.setInterval( function () {
			if ( hovering || document.hidden ) {
				return;
			}
			items[ index ].classList.remove( 'is-active' );
			index = ( index + 1 ) % items.length;
			items[ index ].classList.add( 'is-active' );
		}, interval );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.advercio-ticker' ), function ( ticker ) {
			if ( 'static' === ticker.getAttribute( 'data-mode' ) ) {
				initStatic( ticker );
			} else {
				initScroll( ticker );
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
