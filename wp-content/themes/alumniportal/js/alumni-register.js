/* msc-alumni-theme/assets/js/alumni-register.js
 * Lightweight client-side checks. Server-side validation in class-registration.php
 * is the real source of truth — this is just for UX (instant feedback).
 */
document.addEventListener( 'DOMContentLoaded', function () {
	var form = document.getElementById( 'msc-alumni-register-form' );
	if ( ! form ) return;

	var password  = document.getElementById( 'password' );
	var confirm   = document.getElementById( 'password_confirm' );
	var mismatch  = document.getElementById( 'msc-password-mismatch' );
	var uploadBox = document.querySelector( '.msc-upload' );
	var uploadInput = document.getElementById( 'profile_photo' );

	function checkPasswords() {
		if ( password.value && confirm.value && password.value !== confirm.value ) {
			mismatch.hidden = false;
			confirm.setCustomValidity( 'Passwords do not match' );
		} else {
			mismatch.hidden = true;
			confirm.setCustomValidity( '' );
		}
	}

	password.addEventListener( 'input', checkPasswords );
	confirm.addEventListener( 'input', checkPasswords );

	// Show selected filename on the upload field
	if ( uploadInput ) {
		uploadInput.addEventListener( 'change', function () {
			var label = uploadBox.querySelector( '.msc-upload-label' );
			if ( uploadInput.files && uploadInput.files[0] ) {
				label.textContent = uploadInput.files[0].name;
			}
		} );
	}

	form.addEventListener( 'submit', function ( e ) {
		checkPasswords();
		if ( ! form.checkValidity() ) {
			e.preventDefault();
			form.reportValidity();
		}
	} );
} );
