/**
 * Proper (non-native) validation for the two forgot-password forms.
 *
 * Same styled inline messages as the sign-in form, in place of the browser's
 * default tooltip. Covers both steps: the "email me a link" form and the
 * "choose a new password" form the emailed link opens.
 *
 * The server checks all of this again in alumniportal_process_password_reset()
 * — this only saves the round trip, it is not the guard.
 */
( function () {
	var form = document.querySelector( '.login-form' );
	if ( ! form ) {
		return;
	}

	var email = form.querySelector( '[name="user_email"]' );
	var pass1 = form.querySelector( '[name="pass1"]' );
	var pass2 = form.querySelector( '[name="pass2"]' );

	// Neither forgot-password form is on screen — leave the sign-in form to
	// alumni-login-validate.js.
	if ( ! email && ! pass1 ) {
		return;
	}

	function group( input ) {
		return input.closest( '.login-input-group' );
	}

	function showError( input, message ) {
		var g = group( input );
		if ( ! g ) {
			return;
		}
		var err = g.querySelector( '.login-field-error' );
		if ( ! err ) {
			err = document.createElement( 'p' );
			err.className = 'login-field-error';
			g.appendChild( err );
		}
		err.textContent = message;
	}

	function clearError( input ) {
		var g = group( input );
		var err = g ? g.querySelector( '.login-field-error' ) : null;
		if ( err ) {
			err.remove();
		}
	}

	[ email, pass1, pass2 ].forEach( function ( input ) {
		if ( input ) {
			input.addEventListener( 'input', function () { clearError( input ); } );
		}
	} );

	form.addEventListener( 'submit', function ( e ) {
		var invalid = null;

		/* ---- Step 1: request a reset link ---- */
		if ( email ) {
			var value = email.value.trim();

			if ( ! value ) {
				showError( email, 'Please enter your email address.' );
				invalid = invalid || email;
			} else if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( value ) ) {
				showError( email, 'Please enter a valid email address.' );
				invalid = invalid || email;
			}
		}

		/* ---- Step 2: set the new password ---- */
		if ( pass1 && pass2 ) {
			// Passwords are checked as typed — no trim, a leading or trailing
			// space is a real character here and the server keeps it too.
			if ( ! pass1.value ) {
				showError( pass1, 'Please enter a new password.' );
				invalid = invalid || pass1;
			} else if ( pass1.value.length < 8 ) {
				showError( pass1, 'Please use a password of at least 8 characters.' );
				invalid = invalid || pass1;
			}

			if ( ! pass2.value ) {
				showError( pass2, 'Please confirm your new password.' );
				invalid = invalid || pass2;
			} else if ( pass1.value && pass1.value !== pass2.value ) {
				showError( pass2, 'Those passwords do not match.' );
				invalid = invalid || pass2;
			}
		}

		if ( invalid ) {
			e.preventDefault();
			invalid.focus();
		}
	} );
} )();
