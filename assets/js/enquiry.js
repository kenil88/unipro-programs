/**
 * "Register your interest" popup.
 *
 * - Opens from any [data-enquiry-open] element (delegated), pre-selecting the
 *   programme when the button carries data-programme-id / data-level.
 * - Dependent selects: level -> programme, country -> city.
 * - Client-side validation, then POST to /wp-json/programs/v1/enquiry.
 * - On success the form is replaced by the "Thank you" alert.
 */
( function () {
	'use strict';

	var config = window.uniproEnquiryConfig || {};
	var i18n = config.i18n || {};
	var dialog = document.getElementById( 'enquiry-modal' );
	if ( ! dialog || ! config.endpoint ) {
		return;
	}

	var form = dialog.querySelector( '.enquiry-form' );
	var success = dialog.querySelector( '[data-enquiry-success]' );
	var submit = dialog.querySelector( '[data-enquiry-submit]' );
	var formError = dialog.querySelector( '[data-form-error]' );
	var level = form.elements.level;
	var programme = form.elements.programme;
	var country = form.elements.country;
	var city = form.elements.city;
	var opener = null;
	var cities = {};

	try {
		cities = JSON.parse( form.getAttribute( 'data-cities' ) || '{}' );
	} catch ( e ) {
		cities = {};
	}

	/* Dependent selects ------------------------------------------------- */
	function filterProgrammes() {
		var value = level.value;
		Array.prototype.forEach.call( programme.options, function ( option ) {
			if ( ! option.value ) {
				return;
			}
			var match = ! value || option.getAttribute( 'data-level' ) === value;
			option.hidden = ! match;
			option.disabled = ! match;
		} );
		var selected = programme.options[ programme.selectedIndex ];
		if ( selected && selected.disabled ) {
			programme.value = '';
		}
	}

	function fillCities() {
		var list = cities[ country.value ] || [];
		city.innerHTML = '';
		var placeholder = document.createElement( 'option' );
		placeholder.value = '';
		placeholder.textContent = i18n.select || 'Select an option';
		city.appendChild( placeholder );
		list.forEach( function ( name ) {
			var option = document.createElement( 'option' );
			option.value = name;
			option.textContent = name;
			city.appendChild( option );
		} );
		city.disabled = list.length === 0;
	}

	level.addEventListener( 'change', filterProgrammes );
	country.addEventListener( 'change', fillCities );

	/* Open / close ------------------------------------------------------ */
	function reset() {
		form.reset();
		form.hidden = false;
		success.hidden = true;
		formError.hidden = true;
		fillCities();
		filterProgrammes();
		clearErrors();
	}

	function open( trigger ) {
		opener = trigger;
		reset();

		var presetLevel = trigger.getAttribute( 'data-level' );
		var presetProgramme = trigger.getAttribute( 'data-programme-id' );
		if ( presetLevel ) {
			level.value = presetLevel;
			filterProgrammes();
		}
		if ( presetProgramme ) {
			programme.value = presetProgramme;
		}

		if ( typeof dialog.showModal === 'function' ) {
			dialog.showModal();
		} else {
			dialog.setAttribute( 'open', '' );
		}
		form.elements.enquiring_as.focus();
	}

	function close() {
		if ( typeof dialog.close === 'function' ) {
			dialog.close();
		} else {
			dialog.removeAttribute( 'open' );
		}
	}

	dialog.addEventListener( 'close', function () {
		if ( opener && typeof opener.focus === 'function' ) {
			opener.focus();
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var trigger = event.target.closest && event.target.closest( '[data-enquiry-open]' );
		if ( trigger ) {
			event.preventDefault();
			open( trigger );
			return;
		}
		if ( event.target.closest && event.target.closest( '[data-enquiry-close]' ) ) {
			close();
			return;
		}
		// Click on the backdrop closes the dialog.
		if ( event.target === dialog ) {
			close();
		}
	} );

	/* Validation -------------------------------------------------------- */
	function fieldError( input, message ) {
		var field = input.closest( '.field' );
		var holder = document.getElementById( input.id + '-error' );
		if ( field ) {
			field.classList.toggle( 'has-error', !! message );
		}
		if ( holder ) {
			holder.textContent = message || '';
		}
		if ( message ) {
			input.setAttribute( 'aria-invalid', 'true' );
			input.setAttribute( 'aria-describedby', input.id + '-error' );
		} else {
			input.removeAttribute( 'aria-invalid' );
		}
	}

	function clearErrors() {
		Array.prototype.forEach.call( form.elements, function ( input ) {
			if ( input.id ) {
				fieldError( input, '' );
			}
		} );
	}

	function validate() {
		var firstInvalid = null;
		Array.prototype.forEach.call( form.querySelectorAll( '[required]' ), function ( input ) {
			var value = ( input.value || '' ).trim();
			var message = '';
			if ( ! value || ( input.name === 'phone' && value.replace( /\D/g, '' ).length < 3 ) ) {
				message = i18n.required;
			} else if ( input.type === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( value ) ) {
				message = i18n.email;
			} else if ( input.name === 'phone' && ! /^\+?[0-9\s-]{7,16}$/.test( value ) ) {
				message = i18n.phone;
			}
			fieldError( input, message );
			if ( message && ! firstInvalid ) {
				firstInvalid = input;
			}
		} );
		if ( firstInvalid ) {
			firstInvalid.focus();
		}
		return ! firstInvalid;
	}

	form.addEventListener( 'change', function ( event ) {
		if ( event.target.closest( '.field.has-error' ) ) {
			fieldError( event.target, '' );
		}
	} );

	/* Submit ------------------------------------------------------------ */
	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		formError.hidden = true;
		if ( ! validate() ) {
			return;
		}

		var data = {};
		Array.prototype.forEach.call( form.elements, function ( input ) {
			if ( input.name ) {
				data[ input.name ] = input.value;
			}
		} );

		var label = submit.textContent;
		submit.disabled = true;
		submit.textContent = i18n.sending || label;

		window
			.fetch( config.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': config.restNonce || '',
				},
				body: JSON.stringify( data ),
			} )
			.then( function ( response ) {
				return response
					.json()
					.catch( function () {
						return {};
					} )
					.then( function ( json ) {
						return { ok: response.ok, json: json };
					} );
			} )
			.then( function ( result ) {
				if ( result.ok ) {
					form.hidden = true;
					success.hidden = false;
					success.focus();
					return;
				}
				var fields = result.json && result.json.data && result.json.data.fields;
				if ( fields ) {
					Object.keys( fields ).forEach( function ( name ) {
						if ( form.elements[ name ] ) {
							fieldError( form.elements[ name ], fields[ name ] );
						}
					} );
				}
				formError.textContent = ( result.json && result.json.message ) || i18n.error;
				formError.hidden = false;
			} )
			.catch( function () {
				formError.textContent = i18n.error;
				formError.hidden = false;
			} )
			.then( function () {
				submit.disabled = false;
				submit.textContent = label;
			} );
	} );
} )();
