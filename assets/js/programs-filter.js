/**
 * Programme filter (WordPress Interactivity API, script module).
 *
 * - Filter items are real links, so the page works without JS.
 * - With JS, clicks are intercepted, results are fetched from
 *   /wp-json/programs/v1/programs and swapped in, and the URL is updated
 *   with history.pushState. Back/forward is handled through popstate.
 * - The results container sits outside the interactive regions, so swapping
 *   its HTML never fights the Interactivity runtime. Card links keep their
 *   data-track attributes and are covered by the delegated tracker.
 */
import * as iapi from '@wordpress/interactivity';

const { store, getContext } = iapi;
// withSyncEvent exists from WP 6.8; fall back to a no-op wrapper on older versions.
const withSyncEvent = iapi.withSyncEvent || ( ( fn ) => fn );

const cache = new Map();
let controller = null;

const $ = ( id ) => document.getElementById( id );

const { state, actions } = store( 'unipro/programs', {
	state: {
		get heading() {
			return state.headings[ state.current ] || '';
		},
		get isActive() {
			return getContext().type === state.current;
		},
		get ariaCurrent() {
			return getContext().type === state.current ? 'page' : false;
		},
		get isEmpty() {
			return ! state.isLoading && ! state.hasError && state.count === 0;
		},
		get statusText() {
			return state.isLoading ? '' : state.i18n.showing.replace( '%d', String( state.count ) );
		},
	},

	actions: {
		filter: withSyncEvent( ( event ) => {
			// Let modified clicks open a new tab as usual.
			if ( event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
				return;
			}
			const { type, url } = getContext();
			event.preventDefault();
			if ( type === state.current && ! state.hasError ) {
				return;
			}
			actions.load( type, url, true );
		} ),

		*load( type, url, push ) {
			const results = $( 'unipro-program-results' );
			if ( ! results ) {
				return;
			}

			if ( controller ) {
				controller.abort();
			}
			const request = new AbortController();
			controller = request;

			state.isLoading = true;
			state.hasError = false;
			results.classList.add( 'is-loading' );
			results.setAttribute( 'aria-busy', 'true' );

			try {
				let data = cache.get( type );
				if ( ! data ) {
					const endpoint = new URL( state.restUrl, window.location.origin );
					endpoint.searchParams.set( 'type', type );
					const response = yield fetch( endpoint.toString(), {
						headers: { Accept: 'application/json' },
						signal: request.signal,
					} );
					if ( ! response.ok ) {
						throw new Error( `HTTP ${ response.status }` );
					}
					data = yield response.json();
					cache.set( type, data );
				}

				results.innerHTML = data.html;
				const crumbs = $( 'unipro-breadcrumbs' );
				if ( crumbs && data.breadcrumbs ) {
					crumbs.innerHTML = data.breadcrumbs;
				}

				state.current = type;
				state.count = data.count;
				if ( data.title ) {
					document.title = data.title;
				}
				if ( push ) {
					window.history.pushState( { uniproType: type }, '', url || data.url );
				}
			} catch ( error ) {
				if ( error && error.name === 'AbortError' ) {
					return;
				}
				state.hasError = true;
				// Fall back to a normal page load so the visitor still gets the list.
				if ( push && url ) {
					window.location.assign( url );
				}
			} finally {
				// Only the latest request owns the loading state.
				if ( controller === request ) {
					controller = null;
					state.isLoading = false;
					results.classList.remove( 'is-loading' );
					results.removeAttribute( 'aria-busy' );
				}
			}
		},
	},

	callbacks: {
		init() {
			window.history.replaceState( { uniproType: state.current }, '' );
			window.addEventListener( 'popstate', ( event ) => {
				const type = event.state && event.state.uniproType;
				if ( type ) {
					actions.load( type, null, false );
				}
			} );
		},
	},
} );
