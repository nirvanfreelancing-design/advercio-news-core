/**
 * Advercio News Core: admin interactions.
 * - Confirmation dialogs for destructive links/buttons (data-advercio-confirm).
 * - Drag-and-drop ordering (jQuery UI Sortable, saved via REST).
 * - Client-side table filter.
 * - Article search for the breaking news link picker.
 * - Colour pickers.
 */
( function ( $, cfg ) {
	'use strict';

	cfg = cfg || { i18n: {} };

	// Confirmations.
	$( document ).on( 'click', '[data-advercio-confirm]', function ( event ) {
		var message = $( this ).attr( 'data-advercio-confirm' ) || cfg.i18n.confirm;
		if ( ! window.confirm( message ) ) {
			event.preventDefault();
			event.stopImmediatePropagation();
		}
	} );

	// Colour pickers.
	if ( $.fn.wpColorPicker ) {
		$( '.advercio-color-picker' ).wpColorPicker();
	}

	// Table filter.
	$( '.advercio-table-filter' ).on( 'input', function () {
		var term = $( this ).val().toLowerCase();
		$( $( this ).data( 'target' ) ).find( 'tbody tr' ).each( function () {
			var match = -1 !== $( this ).text().toLowerCase().indexOf( term );
			$( this ).toggleClass( 'is-hidden', ! match );
		} );
	} );

	// Sortable tables.
	$( 'table[data-sortable]' ).each( function () {
		var $table = $( this );
		var type = $table.data( 'sortable' );
		var $status = $table.nextAll( '.advercio-sort-status' ).first();
		var $orderField = $table.closest( 'form' ).find( '.advercio-order-field' );

		$table.find( 'tbody' ).sortable( {
			handle: '.advercio-handle',
			axis: 'y',
			placeholder: 'advercio-sortable-placeholder',
			helper: function ( e, tr ) {
				var $orig = tr.children();
				var $helper = tr.clone();
				$helper.children().each( function ( i ) {
					$( this ).width( $orig.eq( i ).outerWidth() );
				} );
				return $helper;
			},
			start: function ( e, ui ) {
				ui.placeholder.html( '<td colspan="' + ui.item.children().length + '"></td>' );
			},
			update: function () {
				var ids = $table.find( 'tbody tr' ).map( function () {
					return parseInt( $( this ).data( 'id' ), 10 );
				} ).get();
				$orderField.val( ids.join( ',' ) );
				if ( ! wp.apiFetch ) {
					return;
				}
				$status.text( cfg.i18n.saving );
				wp.apiFetch( {
					path: cfg.restPath + '/' + type + '/order',
					method: 'POST',
					data: { ids: ids }
				} ).then( function () {
					$status.text( cfg.i18n.saved );
				} ).catch( function () {
					$status.text( cfg.i18n.error );
				} );
			}
		} );
	} );

	// Article search for <select> pickers.
	var timer;
	$( '.advercio-post-search' ).on( 'input', function () {
		var $input = $( this );
		var $select = $( $input.data( 'select' ) );
		var term = $.trim( $input.val() );
		window.clearTimeout( timer );
		if ( term.length < 2 || ! wp.apiFetch ) {
			return;
		}
		timer = window.setTimeout( function () {
			$input.attr( 'aria-busy', 'true' );
			wp.apiFetch( {
				path: cfg.restPath + '/posts/search?search=' + encodeURIComponent( term )
			} ).then( function ( posts ) {
				$input.removeAttr( 'aria-busy' );
				var $group = $select.find( 'optgroup.advercio-results' );
				if ( ! $group.length ) {
					$group = $( '<optgroup class="advercio-results" />' ).appendTo( $select );
				}
				$group.attr( 'label', posts.length ? term : cfg.i18n.noResults ).empty();
				posts.forEach( function ( post ) {
					$( '<option />' ).val( post.id ).text( post.title + ' (' + post.date + ')' ).appendTo( $group );
				} );
				if ( posts.length ) {
					$select.val( String( posts[ 0 ].id ) );
				}
			} ).catch( function () {
				$input.removeAttr( 'aria-busy' );
			} );
		}, 350 );
	} );
}( jQuery, window.advercioNewsCoreAdmin ) );
