/* lava.cards Break Pages — countdowns and local start times. */
( function () {
	'use strict';

	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ]; } );
	}

	function pad( n ) { return n < 10 ? '0' + n : String( n ); }

	function fmt( secs ) {
		var d = Math.floor( secs / 86400 );
		var h = Math.floor( ( secs % 86400 ) / 3600 );
		var m = Math.floor( ( secs % 3600 ) / 60 );
		var s = Math.floor( secs % 60 );
		if ( d > 0 ) { return d + 'd ' + h + 'h ' + pad( m ) + 'm'; }
		return h + ':' + pad( m ) + ':' + pad( s );
	}

	function tick() {
		var now = Date.now() / 1000;
		var els = document.querySelectorAll( '.lavabp-countdown' );
		for ( var i = 0; i < els.length; i++ ) {
			var el = els[ i ];
			var start = parseInt( el.getAttribute( 'data-start' ), 10 );
			var end = parseInt( el.getAttribute( 'data-end' ), 10 );
			if ( ! start ) { continue; }
			var text;
			var badge = el.parentNode.querySelector( '.lavabp-badge' );
			if ( now < start ) {
				text = '<span class="lavabp-cd-label">' + esc( el.getAttribute( 'data-starts' ) ) + '</span> <span class="lavabp-cd-time">' + fmt( start - now ).replace( /[0-9]/g, '<b>$&</b>' ) + '</span>';
			} else if ( ! end || now < end ) {
				// Whatnot shows have no set end: they stay live until Whatnot says so.
				text = '';
				if ( badge && ! badge.classList.contains( 'lavabp-badge--live' ) ) {
					badge.className = 'lavabp-badge lavabp-badge--live';
					badge.textContent = el.getAttribute( 'data-live' );
				}
			} else {
				text = '';
				if ( badge && ! badge.classList.contains( 'lavabp-badge--ended' ) ) {
					badge.className = 'lavabp-badge lavabp-badge--ended';
					badge.textContent = el.getAttribute( 'data-ended' );
				}
			}
			if ( el.getAttribute( 'data-shown' ) !== text ) {
				el.setAttribute( 'data-shown', text );
				el.innerHTML = text;
			}
		}
	}

	function localTimes() {
		if ( ! window.Intl || ! Intl.DateTimeFormat ) { return; }
		var els = document.querySelectorAll( '.lavabp time[data-lavabp-local="1"]' );
		for ( var i = 0; i < els.length; i++ ) {
			var d = new Date( els[ i ].getAttribute( 'datetime' ) );
			if ( isNaN( d.getTime() ) ) { continue; }
			try {
				els[ i ].textContent = new Intl.DateTimeFormat( undefined, {
					weekday: 'short', day: 'numeric', month: 'short',
					hour: 'numeric', minute: '2-digit', timeZoneName: 'short'
				} ).format( d );
			} catch ( e ) { /* keep the site's time */ }
		}
	}

	// Whatnot shows: fetch fresh spots while the show is selling.
	function refresher( box ) {
		var url = box.getAttribute( 'data-lavabp-refresh' );
		var busy = false;
		function wait() {
			var status = box.getAttribute( 'data-lavabp-status' );
			var start = parseInt( box.getAttribute( 'data-lavabp-start' ), 10 ) || 0;
			if ( status === 'live' ) { return 20000; }
			if ( status === 'upcoming' && start && start - Date.now() / 1000 < 86400 ) { return 60000; }
			return 0;
		}
		function run() {
			if ( busy || document.hidden || ! window.fetch ) { return schedule(); }
			busy = true;
			fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
				.then( function ( r ) { return r.ok ? r.json() : null; } )
				.then( function ( d ) {
					if ( d && d.parts ) {
						Object.keys( d.parts ).forEach( function ( k ) {
							var el = box.querySelector( '[data-lavabp-part="' + k + '"]' );
							if ( el && el.innerHTML !== d.parts[ k ] ) { el.innerHTML = d.parts[ k ]; }
						} );
						box.setAttribute( 'data-lavabp-status', d.status );
						tick();
					}
				} )
				.catch( function () {} )
				.then( function () { busy = false; schedule(); } );
		}
		function schedule() {
			var ms = wait();
			if ( ms ) { setTimeout( run, ms ); }
		}
		schedule();
	}

	// Scrollbar width, so full-width boards don't cause sideways scrolling.
	function scrollbar() {
		var w = window.innerWidth - document.documentElement.clientWidth;
		document.documentElement.style.setProperty( '--lavabp-sbw', ( w > 0 ? w : 0 ) + 'px' );
	}

	// Next show bar: move to the top if printed late, and let visitors close it (for this visit).
	function bar() {
		var el = document.querySelector( '.lavabp-bar' );
		if ( ! el ) { return; }
		var key = 'lavabp_bar_closed';
		var id = el.getAttribute( 'data-lavabp-bar' );
		try { if ( window.sessionStorage.getItem( key ) === id ) { el.hidden = true; return; } } catch ( e ) {}
		if ( el.classList.contains( 'is-moved' ) && document.body.firstChild !== el ) {
			document.body.insertBefore( el, document.body.firstChild );
		}
		var close = el.querySelector( '.lavabp-bar__close' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				el.hidden = true;
				try { window.sessionStorage.setItem( key, id ); } catch ( e ) {}
			} );
		}
	}

	// Share: the phone's share sheet where there is one, else copy the link.
	function share() {
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest ? e.target.closest( '.lavabp-share' ) : null;
			if ( ! b ) { return; }
			var url = b.getAttribute( 'data-url' );
			if ( navigator.share ) {
				navigator.share( { title: b.getAttribute( 'data-title' ), text: b.getAttribute( 'data-text' ), url: url } ).catch( function () {} );
				return;
			}
			var done = function () {
				var was = b.textContent;
				b.textContent = b.getAttribute( 'data-copied' );
				setTimeout( function () { b.textContent = was; }, 1800 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( url ).then( done, function () { window.prompt( '', url ); } );
			} else {
				window.prompt( '', url );
			}
		} );
	}

	function init() {
		bar();
		share();
		if ( document.querySelector( '.lavabp--wide' ) ) {
			scrollbar();
			window.addEventListener( 'resize', scrollbar );
		}
		localTimes();
		var boxes = document.querySelectorAll( '.lavabp-live[data-lavabp-refresh]' );
		for ( var i = 0; i < boxes.length; i++ ) { refresher( boxes[ i ] ); }
		if ( document.querySelector( '.lavabp-countdown' ) ) {
			tick();
			setInterval( tick, 1000 );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
