/* lava.cards Break Pages: block editor UI (no build step). */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	function ShowPicker( props ) {
		var shows = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'postType', 'lavabp_show', { per_page: 50, status: 'publish', orderby: 'date', order: 'desc' } );
		}, [] );
		var options = [ { label: __( 'Next show (changes automatically)', 'lavacards-break-pages' ), value: 0 } ];
		( shows || [] ).forEach( function ( s ) {
			options.push( { label: ( s.title && s.title.rendered ) || ( '#' + s.id ), value: s.id } );
		} );
		return el( c.SelectControl, {
			label: __( 'Show', 'lavacards-break-pages' ),
			value: props.value,
			options: options,
			onChange: function ( v ) { props.onChange( parseInt( v, 10 ) || 0 ); },
		} );
	}

	wp.blocks.registerBlockType( 'lavacards-break-pages/show', {
		edit: function ( props ) {
			var a = props.attributes;
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Show', 'lavacards-break-pages' ) },
						el( ShowPicker, { value: a.showId, onChange: function ( v ) { props.setAttributes( { showId: v } ); } } ),
						el( c.ToggleControl, {
							label: __( 'Show the spots', 'lavacards-break-pages' ),
							checked: a.spots,
							onChange: function ( v ) { props.setAttributes( { spots: v } ); },
						} )
					)
				),
				el( SSR, { block: 'lavacards-break-pages/show', attributes: a, EmptyResponsePlaceholder: function () {
					return el( c.Placeholder, { icon: 'tickets-alt', label: __( 'Break Show', 'lavacards-break-pages' ) },
						__( 'No upcoming show to display yet. Add one under Shows → Add New.', 'lavacards-break-pages' ) );
				} } )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'lavacards-break-pages/shows', {
		edit: function ( props ) {
			var a = props.attributes;
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Shows list', 'lavacards-break-pages' ) },
						el( c.SelectControl, {
							label: __( 'Which shows', 'lavacards-break-pages' ),
							value: a.when,
							options: [
								{ label: __( 'Upcoming and live', 'lavacards-break-pages' ), value: 'upcoming' },
								{ label: __( 'Past', 'lavacards-break-pages' ), value: 'past' },
								{ label: __( 'All', 'lavacards-break-pages' ), value: 'all' },
							],
							onChange: function ( v ) { props.setAttributes( { when: v } ); },
						} ),
						el( c.RangeControl, {
							label: __( 'How many', 'lavacards-break-pages' ),
							value: a.limit, min: 1, max: 50,
							onChange: function ( v ) { props.setAttributes( { limit: v } ); },
						} ),
						el( c.RangeControl, {
							label: __( 'Columns', 'lavacards-break-pages' ),
							value: a.columns, min: 1, max: 4,
							onChange: function ( v ) { props.setAttributes( { columns: v } ); },
						} )
					)
				),
				el( SSR, { block: 'lavacards-break-pages/shows', attributes: a } )
			);
		},
		save: function () { return null; },
	} );
	wp.blocks.registerBlockType( 'lavacards-break-pages/find', {
		edit: function ( props ) {
			var a = props.attributes;
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Find a Spot', 'lavacards-break-pages' ) },
						el( c.TextControl, {
							label: __( 'Heading', 'lavacards-break-pages' ),
							value: a.title,
							placeholder: __( 'Find your spot', 'lavacards-break-pages' ),
							onChange: function ( v ) { props.setAttributes( { title: v } ); },
						} )
					)
				),
				el( SSR, { block: 'lavacards-break-pages/find', attributes: a } )
			);
		},
		save: function () { return null; },
	} );
} )( window.wp );
