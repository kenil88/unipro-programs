/**
 * Click tracking: one delegated listener for the whole document.
 *
 * Any element with a data-track attribute (or inside one) is tracked, including
 * cards rendered later by the programme filter, with no re-binding.
 * The payload goes out with navigator.sendBeacon (fetch keepalive as fallback),
 * so navigation is never blocked or delayed and failures are silent.
 */
( function () {
	'use strict';

	var config = window.uniproTrackConfig;
	if ( ! config || ! config.endpoint ) {
		return;
	}

	function buildUrl() {
		var url = new URL( config.endpoint, window.location.origin );
		url.searchParams.set( '_utn', config.nonce || '' );
		if ( config.restNonce ) {
			url.searchParams.set( '_wpnonce', config.restNonce );
		}
		return url.toString();
	}

	function send( payload ) {
		var body = JSON.stringify( {
			payload: payload,
			page_url: window.location.pathname,
		} );
		var url = buildUrl();

		try {
			if ( navigator.sendBeacon ) {
				var blob = new Blob( [ body ], { type: 'application/json' } );
				if ( navigator.sendBeacon( url, blob ) ) {
					return;
				}
			}
			if ( window.fetch ) {
				window
					.fetch( url, {
						method: 'POST',
						body: body,
						keepalive: true,
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json' },
					} )
					.catch( function () {} );
			}
		} catch ( e ) {
			// Tracking must never break the page.
		}
	}

	function onClick( event ) {
		var target = event.target;
		if ( ! target || typeof target.closest !== 'function' ) {
			target = target && target.parentElement;
		}
		var el = target && target.closest ? target.closest( '[data-track]' ) : null;
		if ( ! el ) {
			return;
		}

		var payload;
		try {
			payload = JSON.parse( el.getAttribute( 'data-track' ) );
		} catch ( e ) {
			return; // Invalid JSON is ignored.
		}
		if ( ! payload || typeof payload !== 'object' || payload.type !== 'click' ) {
			return;
		}

		send( payload );
	}

	// Capture phase so tracking still runs if another handler stops propagation.
	document.addEventListener( 'click', onClick, { capture: true, passive: true } );
} )();
