/**
 * Advercio News Core: block editor controls.
 *
 * Plain ES5 using wp.* globals so no build step is required.
 * All blocks are dynamic: the preview is rendered by PHP via ServerSideRender.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function CategorySelect( props ) {
		var categories = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', 'category', { per_page: 100, hide_empty: false, _fields: 'id,name' } );
		}, [] );
		var options = [ { label: props.allLabel || __( 'All categories', 'advercio-news-core' ), value: 0 } ];
		( categories || [] ).forEach( function ( cat ) {
			options.push( { label: cat.name, value: cat.id } );
		} );
		return el( c.SelectControl, {
			label: __( 'Category', 'advercio-news-core' ),
			value: props.value,
			options: options,
			onChange: function ( v ) { props.onChange( parseInt( v, 10 ) || 0 ); }
		} );
	}

	function displayPanel( attributes, setAttributes, extra ) {
		var set = function ( key ) {
			return function ( value ) {
				var obj = {};
				obj[ key ] = value;
				setAttributes( obj );
			};
		};
		var children = [
			el( c.TextControl, { key: 'title', label: __( 'Section title', 'advercio-news-core' ), value: attributes.title, onChange: set( 'title' ) } ),
			el( c.RangeControl, { key: 'count', label: __( 'Number of articles', 'advercio-news-core' ), value: attributes.count, min: 1, max: 24, onChange: set( 'count' ) } )
		];
		if ( extra ) {
			children = children.concat( extra );
		}
		children.push(
			el( c.SelectControl, {
				key: 'layout',
				label: __( 'Layout', 'advercio-news-core' ),
				value: attributes.layout,
				options: [
					{ label: __( 'Grid', 'advercio-news-core' ), value: 'grid' },
					{ label: __( 'List', 'advercio-news-core' ), value: 'list' },
					{ label: __( 'Hero (first article large)', 'advercio-news-core' ), value: 'hero' }
				],
				onChange: set( 'layout' )
			} )
		);
		if ( 'list' !== attributes.layout ) {
			children.push( el( c.RangeControl, { key: 'columns', label: __( 'Columns', 'advercio-news-core' ), value: attributes.columns, min: 1, max: 6, onChange: set( 'columns' ) } ) );
		}
		return [
			el( c.PanelBody, { key: 'content', title: __( 'Content', 'advercio-news-core' ), initialOpen: true }, children ),
			el( c.PanelBody, { key: 'display', title: __( 'Display', 'advercio-news-core' ), initialOpen: false },
				el( c.ToggleControl, { label: __( 'Show image', 'advercio-news-core' ), checked: attributes.showImage, onChange: set( 'showImage' ) } ),
				attributes.showImage ? el( c.SelectControl, {
					label: __( 'Image size', 'advercio-news-core' ),
					value: attributes.imageSize,
					options: [
						{ label: __( 'Thumbnail', 'advercio-news-core' ), value: 'thumbnail' },
						{ label: __( 'Medium', 'advercio-news-core' ), value: 'medium' },
						{ label: __( 'Medium large', 'advercio-news-core' ), value: 'medium_large' },
						{ label: __( 'Large', 'advercio-news-core' ), value: 'large' },
						{ label: __( 'Full', 'advercio-news-core' ), value: 'full' }
					],
					onChange: set( 'imageSize' )
				} ) : null,
				el( c.ToggleControl, { label: __( 'Show excerpt', 'advercio-news-core' ), checked: attributes.showExcerpt, onChange: set( 'showExcerpt' ) } ),
				el( c.ToggleControl, { label: __( 'Show date', 'advercio-news-core' ), checked: attributes.showDate, onChange: set( 'showDate' ) } ),
				el( c.ToggleControl, { label: __( 'Show editorial label', 'advercio-news-core' ), checked: attributes.showLabel, onChange: set( 'showLabel' ) } ),
				el( c.ToggleControl, { label: __( 'Show category', 'advercio-news-core' ), checked: attributes.showCategory, onChange: set( 'showCategory' ) } )
			)
		];
	}

	function makeEdit( name, extraFn, displayExtraFn ) {
		return function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var extra = extraFn ? extraFn( attributes, setAttributes ) : [];
			var panels = displayExtraFn ? displayExtraFn( attributes, setAttributes ) : displayPanel( attributes, setAttributes, extra );
			return el( 'div', blockProps,
				el( InspectorControls, null, panels ),
				el( c.Disabled, null,
					el( ServerSideRender, { block: name, attributes: attributes, skipBlockSupportAttributes: true } )
				)
			);
		};
	}

	var save = function () { return null; };

	// Featured news.
	registerBlockType( 'advercio-news-core/featured-news', {
		edit: makeEdit( 'advercio-news-core/featured-news', function ( a, set ) {
			return [ el( CategorySelect, { key: 'cat', value: a.category, onChange: function ( v ) { set( { category: v } ); } } ) ];
		} ),
		save: save
	} );

	// Latest news.
	registerBlockType( 'advercio-news-core/latest-news', {
		edit: makeEdit( 'advercio-news-core/latest-news', function ( a, set ) {
			return [
				el( CategorySelect, { key: 'cat', value: a.category, onChange: function ( v ) { set( { category: v } ); } } ),
				el( c.RangeControl, { key: 'offset', label: __( 'Skip first N articles', 'advercio-news-core' ), value: a.offset, min: 0, max: 20, onChange: function ( v ) { set( { offset: v } ); } } )
			];
		} ),
		save: save
	} );

	// Category news.
	registerBlockType( 'advercio-news-core/category-news', {
		edit: makeEdit( 'advercio-news-core/category-news', function ( a, set ) {
			return [
				el( CategorySelect, { key: 'cat', value: a.category, allLabel: __( '— Select a category —', 'advercio-news-core' ), onChange: function ( v ) { set( { category: v } ); } } ),
				el( c.RangeControl, { key: 'offset', label: __( 'Skip first N articles', 'advercio-news-core' ), value: a.offset, min: 0, max: 20, onChange: function ( v ) { set( { offset: v } ); } } )
			];
		} ),
		save: save
	} );

	// Trending news.
	registerBlockType( 'advercio-news-core/trending-news', {
		edit: makeEdit( 'advercio-news-core/trending-news', function ( a, set ) {
			return [
				el( c.SelectControl, {
					key: 'period',
					label: __( 'Period', 'advercio-news-core' ),
					value: a.period,
					options: [
						{ label: __( 'Default (from settings)', 'advercio-news-core' ), value: '' },
						{ label: __( 'Today', 'advercio-news-core' ), value: 'day' },
						{ label: __( 'Last 7 days', 'advercio-news-core' ), value: 'week' },
						{ label: __( 'Last 30 days', 'advercio-news-core' ), value: 'month' },
						{ label: __( 'All time', 'advercio-news-core' ), value: 'all' }
					],
					onChange: function ( v ) { set( { period: v } ); }
				} ),
				el( CategorySelect, { key: 'cat', value: a.category, onChange: function ( v ) { set( { category: v } ); } } ),
				el( c.ToggleControl, { key: 'rank', label: __( 'Show rank numbers', 'advercio-news-core' ), checked: a.showRank, onChange: function ( v ) { set( { showRank: v } ); } } ),
				el( c.ToggleControl, { key: 'views', label: __( 'Show view counts', 'advercio-news-core' ), checked: a.showViews, onChange: function ( v ) { set( { showViews: v } ); } } )
			];
		} ),
		save: save
	} );

	// Breaking news.
	registerBlockType( 'advercio-news-core/breaking-news', {
		edit: makeEdit( 'advercio-news-core/breaking-news', null, function ( a, set ) {
			var bind = function ( key, cast ) {
				return function ( v ) {
					var o = {};
					o[ key ] = cast ? ( parseInt( v, 10 ) || 0 ) : v;
					set( o );
				};
			};
			return [
				el( c.PanelBody, { key: 'ticker', title: __( 'Ticker', 'advercio-news-core' ), initialOpen: true },
					el( c.SelectControl, {
						label: __( 'Display mode', 'advercio-news-core' ),
						value: a.mode,
						options: [
							{ label: __( 'Default (from settings)', 'advercio-news-core' ), value: '' },
							{ label: __( 'Scrolling ticker', 'advercio-news-core' ), value: 'scroll' },
							{ label: __( 'Static ticker (rotating)', 'advercio-news-core' ), value: 'static' }
						],
						onChange: bind( 'mode' )
					} ),
					el( c.TextControl, { label: __( 'Label (empty = settings)', 'advercio-news-core' ), value: a.title, onChange: bind( 'title' ) } ),
					el( c.RangeControl, { label: __( 'Maximum headlines (0 = settings)', 'advercio-news-core' ), value: a.count, min: 0, max: 50, onChange: bind( 'count', true ) } ),
					el( c.RangeControl, { label: __( 'Scroll speed px/s (0 = settings)', 'advercio-news-core' ), value: a.speed, min: 0, max: 300, onChange: bind( 'speed', true ) } ),
					el( c.RangeControl, { label: __( 'Rotation interval seconds (0 = settings)', 'advercio-news-core' ), value: a.interval, min: 0, max: 60, onChange: bind( 'interval', true ) } )
				),
				el( PanelColorSettings, {
					key: 'colors',
					title: __( 'Colours (empty = settings)', 'advercio-news-core' ),
					initialOpen: false,
					colorSettings: [
						{ label: __( 'Background', 'advercio-news-core' ), value: a.bgColor, onChange: function ( v ) { set( { bgColor: v || '' } ); } },
						{ label: __( 'Text', 'advercio-news-core' ), value: a.textColor, onChange: function ( v ) { set( { textColor: v || '' } ); } },
						{ label: __( 'Label background', 'advercio-news-core' ), value: a.labelColor, onChange: function ( v ) { set( { labelColor: v || '' } ); } }
					]
				} )
			];
		} ),
		save: save
	} );
}( window.wp ) );
