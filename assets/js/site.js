/**
 * Site behaviour: mobile navigation and the home page hero slider.
 * Vanilla JS, no jQuery.
 */
( function () {
	'use strict';

	/* Mobile navigation ------------------------------------------------- */
	var toggle = document.querySelector( '.nav-toggle' );
	var nav = document.getElementById( 'primary-nav' );

	if ( toggle && nav ) {
		toggle.addEventListener( 'click', function () {
			var open = toggle.getAttribute( 'aria-expanded' ) === 'true';
			toggle.setAttribute( 'aria-expanded', String( ! open ) );
			nav.classList.toggle( 'is-open', ! open );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && nav.classList.contains( 'is-open' ) ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
				nav.classList.remove( 'is-open' );
				toggle.focus();
			}
		} );
	}

	/* Hero slider -------------------------------------------------------- */
	var slider = document.querySelector( '[data-slider]' );
	if ( ! slider ) {
		return;
	}

	var slides = Array.prototype.slice.call( slider.querySelectorAll( '.hero__slide' ) );
	var dots = Array.prototype.slice.call( slider.querySelectorAll( '[data-slider-dot]' ) );
	if ( slides.length < 2 ) {
		return;
	}

	var current = 0;
	var timer = null;
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function show( index ) {
		current = ( index + slides.length ) % slides.length;
		slides.forEach( function ( slide, i ) {
			var active = i === current;
			slide.classList.toggle( 'is-active', active );
			if ( active ) {
				slide.removeAttribute( 'aria-hidden' );
			} else {
				slide.setAttribute( 'aria-hidden', 'true' );
			}
			slide.querySelectorAll( 'a' ).forEach( function ( link ) {
				if ( active ) {
					link.removeAttribute( 'tabindex' );
				} else {
					link.setAttribute( 'tabindex', '-1' );
				}
			} );
		} );
		dots.forEach( function ( dot, i ) {
			dot.classList.toggle( 'is-active', i === current );
			dot.setAttribute( 'aria-current', i === current ? 'true' : 'false' );
		} );
	}

	function stop() {
		if ( timer ) {
			window.clearInterval( timer );
			timer = null;
		}
	}

	function start() {
		if ( reduceMotion ) {
			return;
		}
		stop();
		timer = window.setInterval( function () {
			show( current + 1 );
		}, 6000 );
	}

	slider.addEventListener( 'click', function ( event ) {
		var target = event.target.closest( 'button' );
		if ( ! target ) {
			return;
		}
		if ( target.hasAttribute( 'data-slider-prev' ) ) {
			show( current - 1 );
		} else if ( target.hasAttribute( 'data-slider-next' ) ) {
			show( current + 1 );
		} else if ( target.hasAttribute( 'data-slider-dot' ) ) {
			show( parseInt( target.getAttribute( 'data-slider-dot' ), 10 ) || 0 );
		}
		start();
	} );

	slider.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'ArrowLeft' ) {
			show( current - 1 );
		} else if ( event.key === 'ArrowRight' ) {
			show( current + 1 );
		}
	} );

	// Pause on hover and keyboard focus.
	slider.addEventListener( 'mouseenter', stop );
	slider.addEventListener( 'mouseleave', start );
	slider.addEventListener( 'focusin', stop );
	slider.addEventListener( 'focusout', start );

	start();
} )();
