/**
 * Proper (non-native) validation for the alumni sign-in form.
 *
 * Replaces the browser's default "Please fill out this field" tooltip with a
 * styled inline message, shown without reloading the page. Bad-credential errors
 * still come from the server after a real submit.
 */
( function () {
	var form = document.querySelector( '.login-form' );
	if ( ! form ) {
		return;
	}

	var email = form.querySelector( '[name="user_login"]' );
	var pass  = form.querySelector( '[name="user_password"]' );

	// Only the sign-in form has these two fields — skip the forgot-password form.
	if ( ! email || ! pass ) {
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

	email.addEventListener( 'input', function () { clearError( email ); } );
	pass.addEventListener( 'input', function () { clearError( pass ); } );

	form.addEventListener( 'submit', function ( e ) {
		var invalid = null;

		if ( ! email.value.trim() ) {
			showError( email, 'Please enter your email address or username.' );
			invalid = invalid || email;
		} else if ( email.value.trim().indexOf( '@' ) !== -1 && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email.value.trim() ) ) {
			// Only enforce the email shape when it looks like they meant to type
			// one (contains "@") — this field also accepts a plain username.
			showError( email, 'Please enter a valid email address.' );
			invalid = invalid || email;
		}
		if ( ! pass.value.trim() ) {
			showError( pass, 'Please enter your password.' );
			invalid = invalid || pass;
		}

		if ( invalid ) {
			e.preventDefault();
			invalid.focus();
		}
	} );
} )();