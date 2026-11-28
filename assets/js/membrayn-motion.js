/**
 * Membrayn Motion: reads the Motion settings Elementor exposes on each element
 * and applies GSAP + ScrollTrigger animations.
 *
 * Effects (one movement effect per element; scroll wins, then mouse, then entrance):
 *  - Scroll effects: movement, fade, blur, rotate and scale tied to scroll position.
 *  - Mouse effects: mouse track and 3D tilt.
 *  - Entrance effects and parallax.
 * Sticky is pure CSS (see the PHP controls) and needs no script.
 *
 * Elementor editor: effects preview live and replay when a setting changes.
 */
( function ( w, d ) {
	'use strict';

	if ( ! w.gsap ) {
		return;
	}
	if ( w.ScrollTrigger ) {
		gsap.registerPlugin( ScrollTrigger );
	}

	var cfg = w.MembraynMotionConfig || { mobileBp: 767, tabletBp: 1024, debug: false };
	var reduce = w.matchMedia && w.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var hasMouse = w.matchMedia && w.matchMedia( '(hover: hover) and (pointer: fine)' ).matches;
	var CLEAR = 'opacity,visibility,transform,filter';
	var SELECTOR = '[class*="mbm-anim-"],[class*="mbm-scroll-"],[class*="mbm-mouse-"]';
	var CLASS_TEST = /mbm-(anim|scroll|mouse)-/;

	var FROM = {
		'fade':       function () { return { opacity: 0 }; },
		'fade-up':    function ( n ) { return { opacity: 0, y: n }; },
		'fade-down':  function ( n ) { return { opacity: 0, y: -n }; },
		'fade-left':  function ( n ) { return { opacity: 0, x: -n }; },
		'fade-right': function ( n ) { return { opacity: 0, x: n }; },
		'zoom-in':    function () { return { opacity: 0, scale: 0.85 }; },
		'zoom-out':   function () { return { opacity: 0, scale: 1.15 }; },
		'blur-in':    function () { return { opacity: 0, filter: 'blur(12px)' }; }
	};

	/* ---------------------------------------------------------------- */
	/* Helpers                                                           */
	/* ---------------------------------------------------------------- */

	function isEditing() {
		return !! ( w.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode() );
	}

	function settingsFromAttr( el ) {
		var raw = el.getAttribute( 'data-settings' );
		try {
			return raw ? JSON.parse( raw ) : {};
		} catch ( e ) {
			return {};
		}
	}

	function viewport() {
		var wd = w.innerWidth;
		if ( wd <= cfg.mobileBp ) { return 'mobile'; }
		if ( wd <= cfg.tabletBp ) { return 'tablet'; }
		return 'desktop';
	}

	// With Lenis on, scrolling is already smoothed, so keep effect smoothing short.
	function smoothing( v ) {
		return cfg.lenis ? Math.min( v, 0.15 ) : v;
	}

	function num( v, fallback ) {
		var n = parseFloat( v );
		return isNaN( n ) ? fallback : n;
	}

	function isOffFor( code, vp ) {
		return ( code === 'mobile' && vp === 'mobile' ) || ( code === 'tablet_mobile' && vp !== 'desktop' );
	}

	/* ---------------------------------------------------------------- */
	/* Mouse registry (one shared pointer listener)                      */
	/* ---------------------------------------------------------------- */

	var mouseItems = [];
	var mouseBound = false;

	function bindMouse() {
		if ( mouseBound ) {
			return;
		}
		mouseBound = true;
		w.addEventListener( 'pointermove', function ( e ) {
			for ( var i = 0; i < mouseItems.length; i++ ) {
				mouseItems[ i ].move( e );
			}
		}, { passive: true } );
	}

	function addMouseItem( item ) {
		bindMouse();
		mouseItems.push( item );
	}

	function removeMouseItem( item ) {
		var i = mouseItems.indexOf( item );
		if ( i > -1 ) {
			mouseItems.splice( i, 1 );
		}
	}

	/* ---------------------------------------------------------------- */
	/* Teardown                                                          */
	/* ---------------------------------------------------------------- */

	function teardown( el ) {
		if ( el._mbmTween ) {
			if ( el._mbmTween.scrollTrigger ) {
				el._mbmTween.scrollTrigger.kill();
			}
			el._mbmTween.kill();
			el._mbmTween = null;
		}
		if ( el._mbmMouse ) {
			removeMouseItem( el._mbmMouse );
			if ( el._mbmMouse.cleanup ) {
				el._mbmMouse.cleanup();
			}
			el._mbmMouse = null;
		}
		gsap.set( el, { clearProps: CLEAR } );
	}

	/* ---------------------------------------------------------------- */
	/* Effects                                                           */
	/* ---------------------------------------------------------------- */

	function applyScroll( el, s ) {
		var y = num( s.mbm_scroll_y, 0 );
		var x = num( s.mbm_scroll_x, 0 );
		var rot = num( s.mbm_scroll_rotate, 0 );
		var sFrom = num( s.mbm_scroll_scale_from, 1 );
		var sTo = num( s.mbm_scroll_scale_to, 1 );
		var opMode = s.mbm_scroll_opacity || '';
		var blMode = s.mbm_scroll_blur_mode || '';
		var blur = num( s.mbm_scroll_blur, 8 );
		var smooth = smoothing( num( s.mbm_scroll_smooth, 0.5 ) );

		var ranges = {
			full:  [ 'top bottom', 'bottom top' ],
			enter: [ 'top bottom', 'top 30%' ],
			leave: [ 'center center', 'bottom top' ]
		};
		var range = ranges[ s.mbm_scroll_range ] || ranges.full;

		var tl = gsap.timeline( {
			defaults: { ease: 'none' },
			scrollTrigger: {
				trigger: el,
				start: range[ 0 ],
				end: range[ 1 ],
				scrub: smooth > 0 ? smooth : true,
				markers: !! cfg.debug
			}
		} );

		// Movement, rotation and scale share one tween.
		var from = {};
		var to = {};
		var moves = false;
		if ( y ) { from.y = y / 2; to.y = -y / 2; moves = true; }
		if ( x ) { from.x = x / 2; to.x = -x / 2; moves = true; }
		if ( rot ) { from.rotation = -rot / 2; to.rotation = rot / 2; moves = true; }
		if ( sFrom !== sTo ) { from.scale = sFrom; to.scale = sTo; moves = true; }
		if ( moves ) {
			to.duration = 1;
			tl.fromTo( el, from, to, 0 );
		}

		// Transparency and blur: in / out / in then out.
		function fade( prop, mode, visible, hidden ) {
			var a = {}, b = {}, c = {};
			if ( mode === 'in' ) {
				a[ prop ] = hidden; b[ prop ] = visible; b.duration = 1;
				tl.fromTo( el, a, b, 0 );
			} else if ( mode === 'out' ) {
				a[ prop ] = visible; b[ prop ] = hidden; b.duration = 1;
				tl.fromTo( el, a, b, 0 );
			} else if ( mode === 'in-out' ) {
				a[ prop ] = hidden; b[ prop ] = visible; b.duration = 0.5;
				c[ prop ] = hidden; c.duration = 0.5;
				tl.fromTo( el, a, b, 0 ).to( el, c, 0.5 );
			}
		}
		fade( 'opacity', opMode, 1, 0 );
		fade( 'filter', blMode, 'blur(0px)', 'blur(' + blur + 'px)' );

		if ( ! tl.getChildren().length ) {
			if ( tl.scrollTrigger ) { tl.scrollTrigger.kill(); }
			tl.kill();
			return;
		}
		el._mbmTween = tl;
	}

	function applyMouse( el, s ) {
		var mode = s.mbm_mouse;
		var depth = num( s.mbm_mouse_depth, 1 );
		var item;

		function setVar( name, value ) {
			el.style.setProperty( name, value );
		}
		function clearVars() {
			[ '--mbm-mx', '--mbm-my', '--mbm-spot-o', '--mbm-spot-size', '--mbm-spot-color' ].forEach( function ( v ) {
				el.style.removeProperty( v );
			} );
		}

		if ( mode === 'track' ) {
			var strength = num( s.mbm_mouse_strength, 30 ) * depth;
			var dir = s.mbm_mouse_direction === 'against' ? -1 : 1;
			var qx = gsap.quickTo( el, 'x', { duration: 0.8, ease: 'power3.out' } );
			var qy = gsap.quickTo( el, 'y', { duration: 0.8, ease: 'power3.out' } );
			item = {
				move: function ( e ) {
					var nx = ( e.clientX / w.innerWidth - 0.5 ) * 2;
					var ny = ( e.clientY / w.innerHeight - 0.5 ) * 2;
					qx( nx * strength * dir );
					qy( ny * strength * dir );
				}
			};
		} else if ( mode === 'tilt' ) {
			var max = num( s.mbm_tilt_max, 10 ) * depth;
			var glare = s.mbm_tilt_glare === 'yes';
			gsap.set( el, { transformPerspective: 900 } );
			var qrx = gsap.quickTo( el, 'rotationX', { duration: 0.6, ease: 'power3.out' } );
			var qry = gsap.quickTo( el, 'rotationY', { duration: 0.6, ease: 'power3.out' } );
			if ( glare ) {
				el.classList.add( 'mbm-glare' );
			}
			item = {
				move: function ( e ) {
					var r = el.getBoundingClientRect();
					var inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
					if ( ! inside || ! r.width || ! r.height ) {
						qrx( 0 );
						qry( 0 );
						if ( glare ) { setVar( '--mbm-spot-o', '0' ); }
						return;
					}
					var px = ( ( e.clientX - r.left ) / r.width - 0.5 ) * 2;
					var py = ( ( e.clientY - r.top ) / r.height - 0.5 ) * 2;
					qry( px * max );
					qrx( -py * max );
					if ( glare ) {
						setVar( '--mbm-spot-size', Math.round( Math.max( r.width, r.height ) * 0.9 ) + 'px' );
						setVar( '--mbm-mx', ( e.clientX - r.left ) + 'px' );
						setVar( '--mbm-my', ( e.clientY - r.top ) + 'px' );
						setVar( '--mbm-spot-o', '0.35' );
					}
				},
				cleanup: function () {
					el.classList.remove( 'mbm-glare' );
					clearVars();
				}
			};
		} else if ( mode === 'magnetic' ) {
			var pull = num( s.mbm_magnet_strength, 0.3 );
			var radius = num( s.mbm_magnet_radius, 100 );
			var mx = gsap.quickTo( el, 'x', { duration: 0.5, ease: 'power3.out' } );
			var my = gsap.quickTo( el, 'y', { duration: 0.5, ease: 'power3.out' } );
			item = {
				move: function ( e ) {
					var r = el.getBoundingClientRect();
					// Work from where the element sits without the pull, so it does not chase itself.
					var cx = r.left + r.width / 2 - gsap.getProperty( el, 'x' );
					var cy = r.top + r.height / 2 - gsap.getProperty( el, 'y' );
					var dx = e.clientX - cx;
					var dy = e.clientY - cy;
					var gapX = Math.max( Math.abs( dx ) - r.width / 2, 0 );
					var gapY = Math.max( Math.abs( dy ) - r.height / 2, 0 );
					if ( Math.sqrt( gapX * gapX + gapY * gapY ) <= radius ) {
						mx( dx * pull );
						my( dy * pull );
					} else {
						mx( 0 );
						my( 0 );
					}
				}
			};
		} else if ( mode === 'spotlight' ) {
			var intensity = num( s.mbm_spot_opacity, 0.25 );
			setVar( '--mbm-spot-color', s.mbm_spot_color || '#ffffff' );
			setVar( '--mbm-spot-size', num( s.mbm_spot_size, 260 ) + 'px' );
			item = {
				move: function ( e ) {
					var r = el.getBoundingClientRect();
					var inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
					if ( ! inside ) {
						setVar( '--mbm-spot-o', '0' );
						return;
					}
					setVar( '--mbm-mx', ( e.clientX - r.left ) + 'px' );
					setVar( '--mbm-my', ( e.clientY - r.top ) + 'px' );
					setVar( '--mbm-spot-o', String( intensity ) );
				},
				cleanup: clearVars
			};
		}

		if ( item ) {
			el._mbmMouse = item;
			addMouseItem( item );
		}
	}

	function applyEntrance( el, s, editing ) {
		var type = s.mbm_anim;
		var st = {
			trigger: el,
			start: s.mbm_start || 'top 85%',
			markers: !! cfg.debug
		};

		if ( type === 'parallax' ) {
			var speed = num( s.mbm_speed, 0.2 );
			st.start = 'top bottom';
			st.end = 'bottom top';
			st.scrub = true;
			el._mbmTween = gsap.fromTo(
				el,
				{ yPercent: speed * 50 },
				{ yPercent: -speed * 50, ease: 'none', scrollTrigger: st }
			);
		} else if ( FROM[ type ] ) {
			var vars = FROM[ type ]( num( s.mbm_distance, 40 ) );
			vars.duration = num( s.mbm_duration, 0.8 );
			vars.delay = num( s.mbm_delay, 0 );
			vars.ease = s.mbm_ease || 'power3.out';

			// In the editor the effect plays straight away so it can be previewed.
			if ( ! editing ) {
				var once = s.mbm_once === undefined ? true : s.mbm_once === 'yes';
				if ( once ) {
					st.once = true;
				} else {
					st.toggleActions = 'play none none reverse';
				}
				vars.scrollTrigger = st;
			}
			el._mbmTween = gsap.from( el, vars );
		}
	}

	/* ---------------------------------------------------------------- */
	/* Init                                                              */
	/* ---------------------------------------------------------------- */

	function init( el, s ) {
		teardown( el );

		s = s || settingsFromAttr( el );
		var editing = isEditing();
		var vp = viewport();
		el._mbmVp = vp;

		var scrollOn = s.mbm_scroll_on === 'yes';
		var mouse = s.mbm_mouse;
		var entrance = s.mbm_anim;

		// In the editor we preview everything, ignoring device switches and reduced motion.
		var skip = function ( code ) {
			return ! editing && ( reduce || isOffFor( code, vp ) );
		};

		if ( scrollOn ) {
			if ( ! skip( s.mbm_scroll_off ) ) {
				applyScroll( el, s );
			}
		} else if ( mouse ) {
			if ( ( hasMouse || editing ) && ! reduce ) {
				applyMouse( el, s );
			}
		} else if ( entrance ) {
			if ( ! skip( s.mbm_disable_on ) ) {
				applyEntrance( el, s, editing );
			}
		}

		// Entrance effects hide the element until ready; always release it.
		el.classList.add( 'mbm-ready' );
	}

	/* ---------------------------------------------------------------- */
	/* Pinned Reveal widget                                              */
	/* ---------------------------------------------------------------- */

	var PIN_SELECTOR = '.elementor-widget-mbm_pinned_reveal';

	function initPinned( scope ) {
		var root = scope && scope.querySelector( '.mbm-pr' );
		if ( ! root ) {
			return;
		}

		// Clean up a previous run (the editor re-renders the widget on every change).
		if ( scope._mbmPr ) {
			try { scope._mbmPr(); } catch ( e ) {}
			scope._mbmPr = null;
		}

		var stage = root.querySelector( '.mbm-pr__stage' );
		var items = [].slice.call( root.querySelectorAll( '.mbm-pr__item' ) );
		var dots = [].slice.call( root.querySelectorAll( '.mbm-pr__dot' ) );
		var n = items.length;
		if ( ! stage || ! n ) {
			return;
		}

		var perStep = num( root.getAttribute( 'data-per-step' ), 100 );
		var smooth = smoothing( num( root.getAttribute( 'data-smooth' ), 0.5 ) );
		var transition = root.getAttribute( 'data-transition' ) || 'slide';
		var pin = root.getAttribute( 'data-pin' ) || 'desktop';
		var editing = isEditing();
		var previewInEditor = root.getAttribute( 'data-editor-preview' ) === 'yes';

		function stack( on ) {
			root.classList.toggle( 'mbm-pr--stacked', on );
		}

		// Not pinned: single step, reduced motion, or the editor without preview.
		if ( n < 2 || reduce || ( editing && ! previewInEditor ) || ! w.ScrollTrigger || ! gsap.matchMedia ) {
			stack( true );
			return;
		}

		var query;
		if ( pin === 'all' ) {
			query = '(min-width: 1px)';
		} else if ( pin === 'tablet' ) {
			query = '(min-width: ' + ( cfg.mobileBp + 1 ) + 'px)';
		} else {
			query = '(min-width: ' + ( cfg.tabletBp + 1 ) + 'px)';
		}

		var fromState = { fade: {}, slide: { y: 40 }, zoom: { scale: 0.94 } }[ transition ] || { y: 40 };
		var outState = { fade: {}, slide: { y: -40 }, zoom: { scale: 1.06 } }[ transition ] || { y: -40 };

		function setDots( progress ) {
			var active = Math.min( n - 1, Math.floor( progress * n ) );
			dots.forEach( function ( dot, i ) {
				dot.classList.toggle( 'is-active', i === active );
			} );
		}

		var mm = gsap.matchMedia();
		stack( ! w.matchMedia( query ).matches );

		mm.add( query, function () {
			stack( false );

			gsap.set( items[ 0 ], { autoAlpha: 1 } );
			gsap.set( items.slice( 1 ), Object.assign( { autoAlpha: 0 }, fromState ) );

			var tl = gsap.timeline( {
				defaults: { ease: 'none' },
				scrollTrigger: {
					trigger: root,
					start: 'top top',
					end: function () { return '+=' + Math.round( n * ( perStep / 100 ) * w.innerHeight ); },
					pin: stage,
					scrub: smooth > 0 ? smooth : true,
					anticipatePin: 1,
					invalidateOnRefresh: true,
					markers: !! cfg.debug,
					onUpdate: function ( self ) { setDots( self.progress ); }
				}
			} );

			// Step k is on screen for the stretch [k, k + 1); the swap happens around each whole number.
			for ( var k = 1; k < n; k++ ) {
				var out = Object.assign( { autoAlpha: 0, duration: 0.3 }, outState );
				var into = { autoAlpha: 1, duration: 0.3 };
				if ( fromState.y !== undefined ) { into.y = 0; }
				if ( fromState.scale !== undefined ) { into.scale = 1; }
				tl.to( items[ k - 1 ], out, k - 0.15 );
				tl.to( items[ k ], into, k - 0.15 );
			}
			tl.set( {}, {}, n ); // makes the timeline exactly n long, so the last step holds.

			setDots( 0 );

			return function () {
				stack( true );
				dots.forEach( function ( dot, i ) { dot.classList.toggle( 'is-active', i === 0 ); } );
			};
		} );

		// Images change the page height, so re-measure as they load.
		var refreshTimer;
		function refreshSoon() {
			clearTimeout( refreshTimer );
			refreshTimer = setTimeout( function () { ScrollTrigger.refresh(); }, 150 );
		}
		root.querySelectorAll( 'img' ).forEach( function ( img ) {
			if ( ! img.complete ) {
				img.addEventListener( 'load', refreshSoon );
			}
		} );

		scope._mbmPr = function () {
			clearTimeout( refreshTimer );
			mm.revert();
		};
	}

	/* ---------------------------------------------------------------- */
	/* Image Sequence widget                                             */
	/* ---------------------------------------------------------------- */

	var SEQ_SELECTOR = '.elementor-widget-mbm_image_sequence';

	function initSequence( scope ) {
		var root = scope && scope.querySelector( '.mbm-seq' );
		if ( ! root ) {
			return;
		}

		// Clean up a previous run (the editor re-renders the widget on every change).
		if ( scope._mbmSeq ) {
			try { scope._mbmSeq(); } catch ( e ) {}
			scope._mbmSeq = null;
		}

		var stage = root.querySelector( '.mbm-seq__stage' );
		var canvas = root.querySelector( '.mbm-seq__canvas' );
		var overlay = root.querySelector( '.mbm-seq__overlay' );
		var bar = root.querySelector( '.mbm-seq__loader span' );
		var total = parseInt( root.getAttribute( 'data-frames' ), 10 ) || 0;
		var base = root.getAttribute( 'data-base' ) || '';
		var ext = root.getAttribute( 'data-ext' ) || 'webp';
		var scrollLen = num( root.getAttribute( 'data-scroll' ), 300 );
		var smooth = smoothing( num( root.getAttribute( 'data-smooth' ), 0.3 ) );
		var fit = root.getAttribute( 'data-fit' ) === 'contain' ? 'contain' : 'cover';
		var stepSmall = parseInt( root.getAttribute( 'data-step-small' ), 10 ) || 2;
		var fadeOverlay = root.getAttribute( 'data-overlay-fade' ) === 'yes';
		var editing = isEditing();
		var previewInEditor = root.getAttribute( 'data-editor-preview' ) === 'yes';

		// The poster (first frame) stays visible when the effect is not running.
		if ( ! stage || ! canvas || ! canvas.getContext || total < 2 || reduce || ! w.ScrollTrigger || ( editing && ! previewInEditor ) ) {
			return;
		}

		var small = viewport() !== 'desktop';
		var step = small ? stepSmall : 1;
		var list = [];
		for ( var f = 1; f <= total; f += step ) {
			list.push( f );
		}
		if ( list[ list.length - 1 ] !== total ) {
			list.push( total );
		}

		var ctx = canvas.getContext( '2d' );
		if ( ! ctx ) {
			return;
		}
		var images = new Array( list.length );
		var loaded = 0;
		var next = 0;
		var active = 0;
		var dead = false;
		var current = 0;
		var drawn = -1;
		var raf = 0;
		var state = { p: 0 };

		function frameUrl( n ) {
			return base + 'f' + ( '0000' + n ).slice( -4 ) + '.' + ext;
		}

		function nearest( i ) {
			var k;
			for ( k = i; k >= 0; k-- ) {
				if ( images[ k ] ) { return images[ k ]; }
			}
			for ( k = i + 1; k < images.length; k++ ) {
				if ( images[ k ] ) { return images[ k ]; }
			}
			return null;
		}

		function draw() {
			var img = nearest( Math.round( current ) );
			if ( ! img ) {
				return;
			}
			var cw = canvas.width;
			var ch = canvas.height;
			var iw = img.naturalWidth;
			var ih = img.naturalHeight;
			if ( ! cw || ! ch || ! iw || ! ih ) {
				return;
			}
			var scale = fit === 'contain' ? Math.min( cw / iw, ch / ih ) : Math.max( cw / iw, ch / ih );
			var dw = iw * scale;
			var dh = ih * scale;
			ctx.clearRect( 0, 0, cw, ch );
			ctx.drawImage( img, ( cw - dw ) / 2, ( ch - dh ) / 2, dw, dh );
		}

		function tick() {
			raf = 0;
			var i = Math.round( current );
			if ( i !== drawn ) {
				draw();
				drawn = i;
			}
		}

		function schedule() {
			if ( ! raf && ! dead ) {
				raf = w.requestAnimationFrame( tick );
			}
		}

		function resize() {
			var cap = small ? 1.5 : 2;
			var dpr = Math.min( w.devicePixelRatio || 1, cap );
			var r = stage.getBoundingClientRect();
			canvas.width = Math.max( 1, Math.round( r.width * dpr ) );
			canvas.height = Math.max( 1, Math.round( r.height * dpr ) );
			drawn = -1;
			schedule();
		}

		function progress() {
			if ( bar ) {
				bar.style.transform = 'scaleX(' + ( loaded / list.length ) + ')';
			}
			if ( loaded >= list.length ) {
				root.classList.add( 'mbm-seq--loaded' );
			}
		}

		function pump() {
			while ( ! dead && active < 6 && next < list.length ) {
				( function ( k ) {
					active++;
					var img = new Image();
					img.decoding = 'async';
					img.onload = function () {
						if ( dead ) { return; }
						images[ k ] = img;
						loaded++;
						active--;
						if ( k === 0 ) {
							root.classList.add( 'mbm-seq--ready' );
							resize();
						}
						drawn = -1;
						schedule();
						progress();
						pump();
					};
					img.onerror = function () {
						if ( dead ) { return; }
						loaded++;
						active--;
						progress();
						pump();
					};
					img.src = frameUrl( list[ k ] );
				} )( next++ );
			}
		}

		function apply() {
			current = state.p * ( list.length - 1 );
			if ( overlay && fadeOverlay ) {
				overlay.style.opacity = String( Math.max( 0, 1 - state.p / 0.25 ) );
			}
			schedule();
		}

		var st = ScrollTrigger.create( {
			trigger: root,
			start: 'top top',
			end: function () { return '+=' + Math.round( ( scrollLen / 100 ) * w.innerHeight ); },
			pin: stage,
			anticipatePin: 1,
			invalidateOnRefresh: true,
			markers: !! cfg.debug,
			onUpdate: function ( self ) {
				if ( smooth > 0 ) {
					gsap.to( state, { p: self.progress, duration: smooth, ease: 'power1.out', overwrite: true, onUpdate: apply } );
				} else {
					state.p = self.progress;
					apply();
				}
			}
		} );

		var resizeTimer;
		function onResize() {
			clearTimeout( resizeTimer );
			resizeTimer = setTimeout( resize, 150 );
		}
		w.addEventListener( 'resize', onResize );

		pump();

		scope._mbmSeq = function () {
			dead = true;
			clearTimeout( resizeTimer );
			w.removeEventListener( 'resize', onResize );
			if ( raf ) { w.cancelAnimationFrame( raf ); }
			gsap.killTweensOf( state );
			st.kill();
			images = [];
			root.classList.remove( 'mbm-seq--ready', 'mbm-seq--loaded' );
			if ( overlay ) { overlay.style.opacity = ''; }
		};
	}

	/* ---------------------------------------------------------------- */
	/* Elementor integration                                             */
	/* ---------------------------------------------------------------- */

	var Handler = null;
	function getHandler() {
		if ( Handler ) {
			return Handler;
		}
		var Base = elementorModules.frontend.handlers.Base;
		Handler = Base.extend( {
			onInit: function () {
				if ( Base.prototype.onInit ) {
					Base.prototype.onInit.apply( this, arguments );
				}
				this.run();
			},
			// Fires in the editor whenever any control of this element changes.
			onElementChange: function ( prop ) {
				if ( /^mbm_/.test( prop ) ) {
					this.run();
				}
			},
			run: function () {
				var el = this.$element && this.$element[ 0 ];
				if ( ! el ) {
					return;
				}
				el._mbmInit = true;
				init( el, this.getElementSettings() );
			}
		} );
		return Handler;
	}

	var hooked = false;
	function hookElementor() {
		if ( hooked || ! ( w.elementorFrontend && elementorFrontend.hooks && w.elementorModules ) ) {
			return;
		}
		hooked = true;
		elementorFrontend.hooks.addAction( 'frontend/element_ready/mbm_image_sequence.default', function ( $scope ) {
			var scope = $scope && $scope[ 0 ];
			if ( scope && ( isEditing() || ! scope._mbmSeq ) ) {
				initSequence( scope );
			}
		} );

		elementorFrontend.hooks.addAction( 'frontend/element_ready/mbm_pinned_reveal.default', function ( $scope ) {
			var scope = $scope && $scope[ 0 ];
			if ( scope && ( isEditing() || ! scope._mbmPr ) ) {
				initPinned( scope );
			}
		} );

		elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
			var el = $scope && $scope[ 0 ];
			if ( ! el ) {
				return;
			}
			var editing = isEditing();
			// On the live site only elements that use an effect need a handler.
			// In the editor every element gets one, so an effect can be switched on later.
			if ( ! editing && ( el._mbmInit || ! CLASS_TEST.test( el.className ) ) ) {
				return;
			}
			elementorFrontend.elementsHandler.addHandler( getHandler(), { $element: $scope } );
		} );
	}

	function scan() {
		d.querySelectorAll( SEQ_SELECTOR ).forEach( function ( scope ) {
			if ( ! scope._mbmSeq ) {
				initSequence( scope );
			}
		} );
		d.querySelectorAll( PIN_SELECTOR ).forEach( function ( scope ) {
			if ( ! scope._mbmPr ) {
				initPinned( scope );
			}
		} );
		d.querySelectorAll( SELECTOR ).forEach( function ( el ) {
			if ( ! el._mbmInit ) {
				el._mbmInit = true;
				init( el );
			}
		} );
	}

	hookElementor();
	if ( w.jQuery ) {
		w.jQuery( w ).on( 'elementor/frontend/init', hookElementor );
	}

	if ( d.readyState === 'loading' ) {
		d.addEventListener( 'DOMContentLoaded', scan );
	} else {
		scan();
	}

	w.addEventListener( 'load', function () {
		scan();
		if ( w.ScrollTrigger ) {
			ScrollTrigger.refresh();
		}
	} );

	// Re-apply "turn off on mobile/tablet" if the viewport class changes (rotate, resize).
	var timer;
	w.addEventListener( 'resize', function () {
		clearTimeout( timer );
		timer = setTimeout( function () {
			d.querySelectorAll( SELECTOR ).forEach( function ( el ) {
				if ( el._mbmVp && el._mbmVp !== viewport() ) {
					init( el );
				}
			} );
		}, 250 );
	} );
} )( window, document );
