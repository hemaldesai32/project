/**
 * Alumni dashboard — client-side validation for the Edit Profile, Refer Someone
 * and Change Password forms, plus show/hide password toggles.
 */
( function () {
	var TEXT_RE  = /^[\p{L}\p{N}\s&\-,.\/]+$/u;
	var NAME_RE  = /^[\p{L}\s'\-]+$/u;
	var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	var URL_RE   = /^https?:\/\/\S+\.\S+/i;
	var YEARS_RE = /^[\p{L}\p{N}\s]+$/u;

	function box( el ) {
		return el.closest( 'label' ) || el.parentNode;
	}
	function labelOf( el ) {
		var l = el.closest( 'label' );
		var span = l ? l.querySelector( 'span' ) : null;
		return span ? span.textContent.replace( '*', '' ).trim() : 'This field';
	}
	function clearErr( el ) {
		var b = box( el );
		var e = b ? b.querySelector( '.ad-field-error' ) : null;
		if ( e ) {
			e.remove();
		}
	}
	function showErr( el, msg ) {
		var b = box( el );
		if ( ! b ) {
			return;
		}
		var e = b.querySelector( '.ad-field-error' );
		if ( ! e ) {
			e = document.createElement( 'p' );
			e.className = 'ad-field-error';
			b.appendChild( e );
		}
		e.textContent = msg;
	}

	// --- Show / hide password toggles ---
	document.addEventListener( 'click', function ( ev ) {
		var btn = ev.target.closest( '.ad-pass-toggle' );
		if ( ! btn ) {
			return;
		}
		var field = btn.closest( '.ad-pass-field' );
		var input = field ? field.querySelector( 'input' ) : null;
		if ( ! input ) {
			return;
		}
		var show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		btn.classList.toggle( 'is-visible', show );
		btn.setAttribute( 'aria-label', show ? 'Hide password' : 'Show password' );
		input.focus();
	} );

	// --- Per-field validation ---
	function validateField( el ) {
		var name = el.getAttribute( 'name' );
		var val  = String( el.value ).trim();

		if ( el.hasAttribute( 'required' ) && ! val ) {
			showErr( el, labelOf( el ) + ' is required.' );
			return false;
		}
		if ( ! val ) {
			clearErr( el );
			return true;
		}

		switch ( name ) {
			case 'first_name':
			case 'last_name':
			case 'candidate_name':
				if ( ! NAME_RE.test( val ) ) { showErr( el, 'Only letters are allowed.' ); return false; }
				break;
			case 'candidate_email':
				if ( ! EMAIL_RE.test( val ) ) { showErr( el, 'Please enter a valid email address.' ); return false; }
				break;
			case 'linkedin':
			case 'candidate_link':
				if ( ! URL_RE.test( val ) ) { showErr( el, 'Please enter a valid URL starting with http:// or https://.' ); return false; }
				break;
			case 'mobile':
				if ( ! /^[0-9\s+\-]{7,20}$/.test( val ) ) { showErr( el, 'Please enter a valid mobile number.' ); return false; }
				break;
			case 'business_unit':
			case 'office_location':
			case 'designation_msc':
			case 'current_org':
			case 'current_designation':
			case 'industry':
			case 'reporting_manager':
				if ( ! TEXT_RE.test( val ) ) { showErr( el, 'Special characters are not allowed.' ); return false; }
				break;
			case 'year_left':
			case 'years_experience':
				if ( ! YEARS_RE.test( val ) ) { showErr( el, 'Only letters, numbers, and spaces are allowed.' ); return false; }
				break;
			case 'employee_id':
				if ( ! /^[a-zA-Z0-9-]+$/.test( val ) ) { showErr( el, 'Only letters, numbers, and hyphens are allowed.' ); return false; }
				break;
		}
		clearErr( el );
		return true;
	}

	// --- Profile photo: WordPress media-library picker ---
	// Picking an image just stores its attachment ID in a hidden input, so
	// choosing the same picture again reuses it instead of re-uploading a copy.
	( function () {
		var picker = document.querySelector( '.ad-photo-picker' );
		if ( ! picker || typeof wp === 'undefined' || ! wp.media ) {
			return;
		}

		var input     = document.querySelector( '.ad-photo-input' );
		var preview    = picker.querySelector( '.ad-photo-img' );
		var selectBtn  = picker.querySelector( '.ad-photo-select' );
		var removeBtn  = picker.querySelector( '.ad-photo-remove' );
		var frame;

		selectBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: 'Select or upload a profile photo',
				button: { text: 'Use this image' },
				library: { type: 'image' },
				multiple: false
			} );

			frame.on( 'select', function () {
				var att = frame.state().get( 'selection' ).first().toJSON();
				var url = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;

				input.value = att.id;
				preview.src = url;
				preview.hidden = false;
				removeBtn.hidden = false;
				selectBtn.textContent = 'Change image';
			} );

			frame.open();
		} );

		removeBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			input.value = '0';
			preview.removeAttribute( 'src' );
			preview.hidden = true;
			removeBtn.hidden = true;
			selectBtn.textContent = 'Select image';
		} );
	} )();

	document.querySelectorAll( '.ad-form' ).forEach( function ( form ) {
		form.querySelectorAll( 'input, textarea' ).forEach( function ( el ) {
			el.addEventListener( 'input', function () { clearErr( el ); } );
			el.addEventListener( 'blur', function () { validateField( el ); } );
		} );

		form.addEventListener( 'submit', function ( e ) {
			var firstBad = null;

			form.querySelectorAll( 'input, textarea, select' ).forEach( function ( el ) {
				if ( el.type === 'file' || el.disabled ) {
					return;
				}
				if ( ! validateField( el ) && ! firstBad ) {
					firstBad = el;
				}
			} );

			// Change-password extra rules: length + match.
			var np = form.querySelector( '[name="new_password"]' );
			var cp = form.querySelector( '[name="confirm_password"]' );
			if ( np && cp ) {
				if ( np.value && np.value.length < 8 ) {
					showErr( np, 'Password must be at least 8 characters.' );
					firstBad = firstBad || np;
				}
				if ( cp.value && np.value !== cp.value ) {
					showErr( cp, 'Passwords do not match.' );
					firstBad = firstBad || cp;
				}
			}

			if ( firstBad ) {
				e.preventDefault();
				firstBad.focus();
				firstBad.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} );
	} );
} )();
