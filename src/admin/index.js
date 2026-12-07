/**
 * Programme details meta box (React via @wordpress/element).
 *
 * The app keeps its state in React and mirrors it, as JSON, into the hidden
 * input #unipro-program-meta-input. PHP verifies the nonce, checks the
 * capability and sanitizes every value on save (inc/meta.php).
 */
import { createElement, createRoot } from '@wordpress/element';
import App from './App';
import './style.css';

function mount() {
	const root = document.getElementById( 'unipro-program-meta-root' );
	const input = document.getElementById( 'unipro-program-meta-input' );
	if ( ! root || ! input ) {
		return;
	}

	let initial = {};
	try {
		initial = JSON.parse( root.dataset.initial || '{}' );
	} catch ( e ) {
		initial = {};
	}

	createRoot( root ).render( <App initial={ initial } input={ input } /> );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mount );
} else {
	mount();
}
