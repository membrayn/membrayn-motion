/**
 * Membrayn Motion: optional Lenis smooth scrolling.
 * Pairs with GSAP ScrollTrigger when it is on the page.
 */
( function ( w, d ) {
	'use strict';

	var cfg = w.MembraynLenisConfig || {};

	if ( ! w.Lenis ) {
		return;
	}
	// Respect visitors who ask for less motion.
	if ( w.matchMedia && w.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}

	function start() {
		if ( w.membraynLenis ) {
			return;
		}

		var lenis = new w.Lenis( {
			duration: cfg.duration > 0 ? cfg.duration : 1.2,
			smoothWheel: true,
			syncTouch: !! cfg.touch,
			allowNestedScroll: true,
			anchors: true,
			autoRaf: false
		} );
		w.membraynLenis = lenis;

		// Areas that must scroll normally (menus, popups, side panels).
		if ( cfg.exclude ) {
			try {
				d.querySelectorAll( cfg.exclude ).forEach( function ( el ) {
					el.setAttribute( 'data-lenis-prevent', '' );
				} );
			} catch ( e ) {}
		}

		if ( w.gsap && w.ScrollTrigger ) {
			// One shared clock, so pinned sections and scrubbed effects stay in step.
			lenis.on( 'scroll', w.ScrollTrigger.update );
			w.gsap.ticker.add( function ( time ) {
				lenis.raf( time * 1000 );
			} );
			w.gsap.ticker.lagSmoothing( 0 );
		} else {
			var loop = function ( time ) {
				lenis.raf( time );
				w.requestAnimationFrame( loop );
			};
			w.requestAnimationFrame( loop );
		}
	}

	if ( d.readyState === 'loading' ) {
		d.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )( window, document );
