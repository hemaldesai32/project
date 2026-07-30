/**
 * Show / hide password on the login and forgot-password screens.
 *
 * Delegated so it covers every .login-pass-toggle, including the two fields on
 * the forgot-password page.
 */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.login-pass-toggle' );
		if ( ! btn ) {
			return;
		}

		var field = btn.closest( '.login-pass-field' );
		var input = field ? field.querySelector( 'input' ) : null;
		if ( ! input ) {
			return;
		}

		var show = input.type === 'password';
		input.type = show ? 'text' : 'password';

		btn.classList.toggle( 'is-visible', show );
		btn.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
		btn.setAttribute( 'aria-label', show ? 'Hide password' : 'Show password' );

		// Keep focus/caret in the field so typing can continue.
		input.focus();
	} );
} )();
