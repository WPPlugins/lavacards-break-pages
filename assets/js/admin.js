/* lava.cards Break Pages — spots editor. */
( function () {
	'use strict';

	// Show: picking a saved list hides this show's own spots.
	var pick = document.getElementById( 'lavabp-list-id' );
	if ( pick ) {
		pick.addEventListener( 'change', function () {
			var ed = document.querySelector( '.lavabp-spots-editor' );
			var pv = document.querySelector( '.lavabp-list-preview' );
			if ( ed ) { ed.hidden = pick.value !== '0'; }
			if ( pv ) { pv.hidden = true; }
		} );
	}

	// List: typed spots or a Google Sheet.
	var radios = document.querySelectorAll( 'input[name="lavabp_list_source"]' );
	function source() {
		var v = 'own';
		for ( var i = 0; i < radios.length; i++ ) { if ( radios[ i ].checked ) { v = radios[ i ].value; } }
		var sheet = document.querySelector( '.lavabp-sheet-fields' );
		var spots = document.getElementById( 'lavabp-spots' );
		if ( sheet ) { sheet.hidden = v !== 'sheet'; }
		if ( spots ) { spots.hidden = v === 'sheet'; }
	}
	for ( var r = 0; r < radios.length; r++ ) { radios[ r ].addEventListener( 'change', source ); }
	if ( radios.length ) { source(); }

	var cfg = window.lavabpAdmin || { presets: {}, i18n: {} };
	var box = document.querySelector( '.lavabp-spots-editor' );
	if ( ! box ) { return; }

	var tbody = box.querySelector( '.lavabp-table tbody' );
	var tpl = box.querySelector( '.lavabp-row-template' );
	var empty = box.querySelector( '.lavabp-empty' );
	var summary = box.querySelector( '.lavabp-summary' );
	var paste = box.querySelector( '.lavabp-paste' );
	var pasteText = box.querySelector( '#lavabp-paste-text' );

	function rows() { return tbody.querySelectorAll( 'tr.lavabp-row' ); }

	// Keep input names in order (lavabp_spots[0][name] …) after adding, removing or moving.
	function renumber() {
		var list = rows();
		var left = 0;
		for ( var i = 0; i < list.length; i++ ) {
			var inputs = list[ i ].querySelectorAll( 'input' );
			for ( var j = 0; j < inputs.length; j++ ) {
				inputs[ j ].name = inputs[ j ].name.replace( /lavabp_spots\[[^\]]*\]/, 'lavabp_spots[' + i + ']' );
			}
			var sold = list[ i ].querySelector( '.lavabp-sold' ).checked;
			list[ i ].classList.toggle( 'is-sold', sold );
			if ( ! sold && list[ i ].querySelector( '.lavabp-name' ).value.trim() ) { left++; }
		}
		empty.hidden = list.length > 0;
		var total = 0;
		for ( var k = 0; k < list.length; k++ ) {
			if ( list[ k ].querySelector( '.lavabp-name' ).value.trim() ) { total++; }
		}
		summary.textContent = total ? ( cfg.i18n.summary || '%1$s of %2$s spots left' ).replace( '%1$s', left ).replace( '%2$s', total ) : '';
	}

	function addRow( name, price, focus ) {
		var html = tpl.innerHTML.replace( /__i__/g, 'new' );
		var holder = document.createElement( 'tbody' );
		holder.innerHTML = html.trim();
		var tr = holder.firstElementChild;
		tr.querySelector( '.lavabp-name' ).value = name || '';
		tr.querySelector( '.lavabp-price' ).value = ( price === undefined || price === null ) ? '' : price;
		tbody.appendChild( tr );
		if ( focus ) { tr.querySelector( '.lavabp-name' ).focus(); }
		return tr;
	}

	function parseLines( text ) {
		var out = [];
		text.split( /\r?\n/ ).forEach( function ( line ) {
			line = line.trim();
			if ( ! line ) { return; }
			var parts = line.split( /\s*[|\t]\s*/ );
			var name = parts[ 0 ].trim();
			var price = parts.length > 1 ? parts[ parts.length - 1 ].replace( /[^0-9.]/g, '' ) : '';
			if ( name ) { out.push( [ name, price ] ); }
		} );
		return out;
	}

	function clearAll() {
		var list = rows();
		for ( var i = list.length - 1; i >= 0; i-- ) { list[ i ].remove(); }
	}

	box.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var tr = t.closest( 'tr.lavabp-row' );
		if ( t.classList.contains( 'lavabp-add' ) ) {
			addRow( '', '', true );
		} else if ( t.classList.contains( 'lavabp-remove' ) && tr ) {
			tr.remove();
		} else if ( t.classList.contains( 'lavabp-up' ) && tr && tr.previousElementSibling ) {
			tbody.insertBefore( tr, tr.previousElementSibling );
		} else if ( t.classList.contains( 'lavabp-down' ) && tr && tr.nextElementSibling ) {
			tbody.insertBefore( tr.nextElementSibling, tr );
		} else if ( t.classList.contains( 'lavabp-paste-toggle' ) ) {
			paste.hidden = ! paste.hidden;
			if ( ! paste.hidden ) { pasteText.focus(); }
		} else if ( t.classList.contains( 'lavabp-paste-add' ) || t.classList.contains( 'lavabp-paste-replace' ) ) {
			var items = parseLines( pasteText.value );
			if ( ! items.length ) { return; }
			if ( t.classList.contains( 'lavabp-paste-replace' ) ) {
				if ( rows().length && ! window.confirm( cfg.i18n.replace ) ) { return; }
				clearAll();
			}
			items.forEach( function ( it ) { addRow( it[ 0 ], it[ 1 ] ); } );
			pasteText.value = '';
			paste.hidden = true;
		} else if ( t.classList.contains( 'lavabp-price-all-apply' ) ) {
			var v = box.querySelector( '.lavabp-price-all-input' ).value.replace( /[^0-9.]/g, '' );
			if ( v === '' ) { return; }
			var list = rows();
			for ( var i = 0; i < list.length; i++ ) {
				var p = list[ i ].querySelector( '.lavabp-price' );
				if ( ! p.value.trim() ) { p.value = v; }
			}
		} else {
			return;
		}
		renumber();
	} );

	box.addEventListener( 'change', function ( e ) {
		if ( e.target.classList.contains( 'lavabp-preset' ) ) {
			var key = e.target.value;
			e.target.value = '';
			if ( ! key ) { return; }
			var names = [];
			if ( key === '__numbers' ) {
				var n = parseInt( window.prompt( cfg.i18n.howMany, '30' ), 10 );
				if ( ! n || n < 1 ) { return; }
				n = Math.min( n, 500 );
				for ( var i = 1; i <= n; i++ ) { names.push( ( cfg.i18n.spotPrefix || 'Spot' ) + ' ' + i ); }
			} else {
				names = cfg.presets[ key ] || [];
			}
			if ( rows().length && window.confirm( cfg.i18n.replace ) ) { clearAll(); }
			names.forEach( function ( name ) { addRow( name, '' ); } );
		}
		renumber();
	} );

	box.addEventListener( 'input', function ( e ) {
		if ( e.target.classList.contains( 'lavabp-name' ) ) { renumber(); }
	} );

	// Enter in a spot name adds the next row instead of submitting the post.
	box.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' && e.target.classList.contains( 'lavabp-name' ) ) {
			e.preventDefault();
			var tr = e.target.closest( 'tr' );
			if ( tr.nextElementSibling ) {
				tr.nextElementSibling.querySelector( '.lavabp-name' ).focus();
			} else {
				addRow( '', '', true );
				renumber();
			}
		}
	} );

	renumber();
} )();
