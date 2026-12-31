/**
 * Stack cards (service pages).
 *
 * Cards with the Elementor global class "stack-card" that sit together inside a
 * "stack-zone" container stack on desktop and tablet: each card stays pinned while the next
 * one slides over it. A card taller than the screen is pinned by its bottom edge,
 * so all of it is read before the next card covers it.
 *
 * Without this script (or on phones, or in the Elementor editor) the cards
 * simply scroll. The last card of a zone is never pinned.
 */
( function () {
	'use strict';

	var desktop = window.matchMedia( '(min-width: 721px)' );
	var frame = 0;

	function zones() {
		return Array.prototype.slice.call( document.querySelectorAll( '.stack-zone' ) );
	}

	function cardsOf( zone ) {
		return Array.prototype.filter.call( zone.children, function ( el ) {
			return el.classList.contains( 'stack-card' );
		} );
	}

	function pin() {
		frame = 0;
		var editing = document.body && document.body.classList.contains( 'elementor-editor-active' );
		zones().forEach( function ( zone ) {
			var cards = cardsOf( zone );
			cards.forEach( function ( card, i ) {
				var last = i === cards.length - 1;
				if ( editing || last || ! desktop.matches ) {
					card.classList.remove( 'is-stack-pinned' );
					card.style.removeProperty( 'top' );
					return;
				}
				card.style.top = Math.min( 0, window.innerHeight - card.offsetHeight ) + 'px';
				card.classList.add( 'is-stack-pinned' );
			} );
		} );
	}

	function schedule() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( pin );
		}
	}

	// Sticky does not work inside a box with overflow hidden/auto. Many themes put
	// overflow-x: hidden on html/body to stop sideways scrolling; "clip" does the same
	// job without breaking sticky. Only done on pages that have a stack zone.
	function unblockSticky() {
		if ( ! window.CSS || ! CSS.supports || ! CSS.supports( 'overflow-x', 'clip' ) ) {
			return false;
		}
		[ document.documentElement, document.body ].forEach( function ( el ) {
			var s = window.getComputedStyle( el );
			if ( 'hidden' === s.overflowX || 'auto' === s.overflowX ) {
				el.style.overflowX = 'clip';
			}
			if ( el === document.body && ( 'auto' === s.overflowY || 'hidden' === s.overflowY ) ) {
				el.style.overflowY = 'visible';
			}
		} );
		return true;
	}

	function start() {
		if ( ! zones().length || ! unblockSticky() ) {
			return;
		}
		pin();
		window.addEventListener( 'resize', schedule );
		window.addEventListener( 'load', schedule );
		if ( desktop.addEventListener ) {
			desktop.addEventListener( 'change', schedule );
		}
		// Card heights change when tabs switch or fonts load.
		if ( 'ResizeObserver' in window ) {
			var ro = new ResizeObserver( schedule );
			zones().forEach( function ( zone ) {
				cardsOf( zone ).forEach( function ( card ) { ro.observe( card ); } );
			} );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
