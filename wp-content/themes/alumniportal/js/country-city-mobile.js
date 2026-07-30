/* country-city-mobile.js
 * Powers the Contact Information section of the Alumni Registration form:
 * 1. "Country" dropdown — full list of world countries
 * 2. "+xx" dial-code dropdown next to Mobile Number — auto-syncs to the
 *    country picked, and gets folded into the actual submitted mobile value
 * 3. "City" dropdown — dynamically loads that country's cities from a free
 *    public API (countriesnow.space, no API key required)
 */

// Full country list: { name, iso2, dial_code }
const MSC_COUNTRIES = [
	{ name: "Afghanistan", iso2: "AF", dial_code: "+93", phone_min: 9, phone_max: 9 },
	{ name: "Albania", iso2: "AL", dial_code: "+355", phone_min: 9, phone_max: 9 },
	{ name: "Algeria", iso2: "DZ", dial_code: "+213", phone_min: 9, phone_max: 9 },
	{ name: "Argentina", iso2: "AR", dial_code: "+54", phone_min: 10, phone_max: 10 },
	{ name: "Armenia", iso2: "AM", dial_code: "+374", phone_min: 8, phone_max: 8 },
	{ name: "Australia", iso2: "AU", dial_code: "+61", phone_min: 9, phone_max: 9 },
	{ name: "Austria", iso2: "AT", dial_code: "+43", phone_min: 10, phone_max: 11 },
	{ name: "Azerbaijan", iso2: "AZ", dial_code: "+994", phone_min: 9, phone_max: 9 },
	{ name: "Bahrain", iso2: "BH", dial_code: "+973", phone_min: 8, phone_max: 8 },
	{ name: "Bangladesh", iso2: "BD", dial_code: "+880", phone_min: 10, phone_max: 10 },
	{ name: "Belarus", iso2: "BY", dial_code: "+375", phone_min: 9, phone_max: 9 },
	{ name: "Belgium", iso2: "BE", dial_code: "+32", phone_min: 9, phone_max: 9 },
	{ name: "Bhutan", iso2: "BT", dial_code: "+975", phone_min: 8, phone_max: 8 },
	{ name: "Bolivia", iso2: "BO", dial_code: "+591", phone_min: 8, phone_max: 8 },
	{ name: "Bosnia and Herzegovina", iso2: "BA", dial_code: "+387", phone_min: 8, phone_max: 9 },
	{ name: "Botswana", iso2: "BW", dial_code: "+267", phone_min: 8, phone_max: 8 },
	{ name: "Brazil", iso2: "BR", dial_code: "+55", phone_min: 10, phone_max: 11 },
	{ name: "Brunei", iso2: "BN", dial_code: "+673", phone_min: 7, phone_max: 7 },
	{ name: "Bulgaria", iso2: "BG", dial_code: "+359", phone_min: 9, phone_max: 9 },
	{ name: "Burkina Faso", iso2: "BF", dial_code: "+226", phone_min: 8, phone_max: 8 },
	{ name: "Burundi", iso2: "BI", dial_code: "+257", phone_min: 8, phone_max: 8 },
	{ name: "Cambodia", iso2: "KH", dial_code: "+855", phone_min: 8, phone_max: 9 },
	{ name: "Cameroon", iso2: "CM", dial_code: "+237", phone_min: 9, phone_max: 9 },
	{ name: "Canada", iso2: "CA", dial_code: "+1", phone_min: 10, phone_max: 10 },
	{ name: "Chad", iso2: "TD", dial_code: "+235", phone_min: 8, phone_max: 8 },
	{ name: "Chile", iso2: "CL", dial_code: "+56", phone_min: 9, phone_max: 9 },
	{ name: "China", iso2: "CN", dial_code: "+86", phone_min: 11, phone_max: 11 },
	{ name: "Colombia", iso2: "CO", dial_code: "+57", phone_min: 10, phone_max: 10 },
	{ name: "Costa Rica", iso2: "CR", dial_code: "+506", phone_min: 8, phone_max: 8 },
	{ name: "Croatia", iso2: "HR", dial_code: "+385", phone_min: 8, phone_max: 9 },
	{ name: "Cuba", iso2: "CU", dial_code: "+53", phone_min: 8, phone_max: 8 },
	{ name: "Cyprus", iso2: "CY", dial_code: "+357", phone_min: 8, phone_max: 8 },
	{ name: "Czech Republic", iso2: "CZ", dial_code: "+420", phone_min: 9, phone_max: 9 },
	{ name: "Denmark", iso2: "DK", dial_code: "+45", phone_min: 8, phone_max: 8 },
	{ name: "Dominican Republic", iso2: "DO", dial_code: "+1", phone_min: 10, phone_max: 10 },
	{ name: "Ecuador", iso2: "EC", dial_code: "+593", phone_min: 9, phone_max: 9 },
	{ name: "Egypt", iso2: "EG", dial_code: "+20", phone_min: 10, phone_max: 10 },
	{ name: "El Salvador", iso2: "SV", dial_code: "+503", phone_min: 8, phone_max: 8 },
	{ name: "Estonia", iso2: "EE", dial_code: "+372", phone_min: 7, phone_max: 8 },
	{ name: "Ethiopia", iso2: "ET", dial_code: "+251", phone_min: 9, phone_max: 9 },
	{ name: "Fiji", iso2: "FJ", dial_code: "+679", phone_min: 7, phone_max: 7 },
	{ name: "Finland", iso2: "FI", dial_code: "+358", phone_min: 9, phone_max: 10 },
	{ name: "France", iso2: "FR", dial_code: "+33", phone_min: 9, phone_max: 9 },
	{ name: "Gabon", iso2: "GA", dial_code: "+241", phone_min: 7, phone_max: 8 },
	{ name: "Gambia", iso2: "GM", dial_code: "+220", phone_min: 7, phone_max: 7 },
	{ name: "Georgia", iso2: "GE", dial_code: "+995", phone_min: 9, phone_max: 9 },
	{ name: "Germany", iso2: "DE", dial_code: "+49", phone_min: 10, phone_max: 11 },
	{ name: "Ghana", iso2: "GH", dial_code: "+233", phone_min: 9, phone_max: 9 },
	{ name: "Greece", iso2: "GR", dial_code: "+30", phone_min: 10, phone_max: 10 },
	{ name: "Guatemala", iso2: "GT", dial_code: "+502", phone_min: 8, phone_max: 8 },
	{ name: "Guinea", iso2: "GN", dial_code: "+224", phone_min: 8, phone_max: 9 },
	{ name: "Haiti", iso2: "HT", dial_code: "+509", phone_min: 8, phone_max: 8 },
	{ name: "Honduras", iso2: "HN", dial_code: "+504", phone_min: 8, phone_max: 8 },
	{ name: "Hong Kong", iso2: "HK", dial_code: "+852", phone_min: 8, phone_max: 8 },
	{ name: "Hungary", iso2: "HU", dial_code: "+36", phone_min: 9, phone_max: 9 },
	{ name: "Iceland", iso2: "IS", dial_code: "+354", phone_min: 7, phone_max: 7 },
	{ name: "India", iso2: "IN", dial_code: "+91", phone_min: 10, phone_max: 10 },
	{ name: "Indonesia", iso2: "ID", dial_code: "+62", phone_min: 9, phone_max: 12 },
	{ name: "Iran", iso2: "IR", dial_code: "+98", phone_min: 10, phone_max: 10 },
	{ name: "Iraq", iso2: "IQ", dial_code: "+964", phone_min: 10, phone_max: 10 },
	{ name: "Ireland", iso2: "IE", dial_code: "+353", phone_min: 9, phone_max: 9 },
	{ name: "Israel", iso2: "IL", dial_code: "+972", phone_min: 9, phone_max: 9 },
	{ name: "Italy", iso2: "IT", dial_code: "+39", phone_min: 9, phone_max: 10 },
	{ name: "Ivory Coast", iso2: "CI", dial_code: "+225", phone_min: 8, phone_max: 10 },
	{ name: "Jamaica", iso2: "JM", dial_code: "+1", phone_min: 10, phone_max: 10 },
	{ name: "Japan", iso2: "JP", dial_code: "+81", phone_min: 10, phone_max: 10 },
	{ name: "Jordan", iso2: "JO", dial_code: "+962", phone_min: 9, phone_max: 9 },
	{ name: "Kazakhstan", iso2: "KZ", dial_code: "+7", phone_min: 10, phone_max: 10 },
	{ name: "Kenya", iso2: "KE", dial_code: "+254", phone_min: 9, phone_max: 9 },
	{ name: "Kuwait", iso2: "KW", dial_code: "+965", phone_min: 8, phone_max: 8 },
	{ name: "Kyrgyzstan", iso2: "KG", dial_code: "+996", phone_min: 9, phone_max: 9 },
	{ name: "Laos", iso2: "LA", dial_code: "+856", phone_min: 8, phone_max: 9 },
	{ name: "Latvia", iso2: "LV", dial_code: "+371", phone_min: 8, phone_max: 8 },
	{ name: "Lebanon", iso2: "LB", dial_code: "+961", phone_min: 7, phone_max: 8 },
	{ name: "Lesotho", iso2: "LS", dial_code: "+266", phone_min: 8, phone_max: 8 },
	{ name: "Liberia", iso2: "LR", dial_code: "+231", phone_min: 7, phone_max: 9 },
	{ name: "Libya", iso2: "LY", dial_code: "+218", phone_min: 9, phone_max: 9 },
	{ name: "Lithuania", iso2: "LT", dial_code: "+370", phone_min: 8, phone_max: 8 },
	{ name: "Luxembourg", iso2: "LU", dial_code: "+352", phone_min: 9, phone_max: 9 },
	{ name: "Madagascar", iso2: "MG", dial_code: "+261", phone_min: 9, phone_max: 9 },
	{ name: "Malawi", iso2: "MW", dial_code: "+265", phone_min: 9, phone_max: 9 },
	{ name: "Malaysia", iso2: "MY", dial_code: "+60", phone_min: 9, phone_max: 10 },
	{ name: "Maldives", iso2: "MV", dial_code: "+960", phone_min: 7, phone_max: 7 },
	{ name: "Mali", iso2: "ML", dial_code: "+223", phone_min: 8, phone_max: 8 },
	{ name: "Malta", iso2: "MT", dial_code: "+356", phone_min: 8, phone_max: 8 },
	{ name: "Mauritania", iso2: "MR", dial_code: "+222", phone_min: 7, phone_max: 8 },
	{ name: "Mauritius", iso2: "MU", dial_code: "+230", phone_min: 7, phone_max: 8 },
	{ name: "Mexico", iso2: "MX", dial_code: "+52", phone_min: 10, phone_max: 10 },
	{ name: "Moldova", iso2: "MD", dial_code: "+373", phone_min: 8, phone_max: 8 },
	{ name: "Mongolia", iso2: "MN", dial_code: "+976", phone_min: 8, phone_max: 8 },
	{ name: "Montenegro", iso2: "ME", dial_code: "+382", phone_min: 8, phone_max: 9 },
	{ name: "Morocco", iso2: "MA", dial_code: "+212", phone_min: 9, phone_max: 9 },
	{ name: "Mozambique", iso2: "MZ", dial_code: "+258", phone_min: 9, phone_max: 9 },
	{ name: "Myanmar", iso2: "MM", dial_code: "+95", phone_min: 8, phone_max: 10 },
	{ name: "Namibia", iso2: "NA", dial_code: "+264", phone_min: 9, phone_max: 9 },
	{ name: "Nepal", iso2: "NP", dial_code: "+977", phone_min: 10, phone_max: 10 },
	{ name: "Netherlands", iso2: "NL", dial_code: "+31", phone_min: 9, phone_max: 9 },
	{ name: "New Zealand", iso2: "NZ", dial_code: "+64", phone_min: 8, phone_max: 10 },
	{ name: "Nicaragua", iso2: "NI", dial_code: "+505", phone_min: 8, phone_max: 8 },
	{ name: "Niger", iso2: "NE", dial_code: "+227", phone_min: 8, phone_max: 8 },
	{ name: "Nigeria", iso2: "NG", dial_code: "+234", phone_min: 10, phone_max: 10 },
	{ name: "North Macedonia", iso2: "MK", dial_code: "+389", phone_min: 8, phone_max: 8 },
	{ name: "Norway", iso2: "NO", dial_code: "+47", phone_min: 8, phone_max: 8 },
	{ name: "Oman", iso2: "OM", dial_code: "+968", phone_min: 8, phone_max: 8 },
	{ name: "Pakistan", iso2: "PK", dial_code: "+92", phone_min: 10, phone_max: 10 },
	{ name: "Panama", iso2: "PA", dial_code: "+507", phone_min: 7, phone_max: 8 },
	{ name: "Papua New Guinea", iso2: "PG", dial_code: "+675", phone_min: 8, phone_max: 8 },
	{ name: "Paraguay", iso2: "PY", dial_code: "+595", phone_min: 9, phone_max: 9 },
	{ name: "Peru", iso2: "PE", dial_code: "+51", phone_min: 9, phone_max: 9 },
	{ name: "Philippines", iso2: "PH", dial_code: "+63", phone_min: 10, phone_max: 10 },
	{ name: "Poland", iso2: "PL", dial_code: "+48", phone_min: 9, phone_max: 9 },
	{ name: "Portugal", iso2: "PT", dial_code: "+351", phone_min: 9, phone_max: 9 },
	{ name: "Qatar", iso2: "QA", dial_code: "+974", phone_min: 8, phone_max: 8 },
	{ name: "Romania", iso2: "RO", dial_code: "+40", phone_min: 9, phone_max: 9 },
	{ name: "Russia", iso2: "RU", dial_code: "+7", phone_min: 10, phone_max: 10 },
	{ name: "Rwanda", iso2: "RW", dial_code: "+250", phone_min: 9, phone_max: 9 },
	{ name: "Saudi Arabia", iso2: "SA", dial_code: "+966", phone_min: 9, phone_max: 9 },
	{ name: "Senegal", iso2: "SN", dial_code: "+221", phone_min: 9, phone_max: 9 },
	{ name: "Serbia", iso2: "RS", dial_code: "+381", phone_min: 8, phone_max: 9 },
	{ name: "Sierra Leone", iso2: "SL", dial_code: "+232", phone_min: 8, phone_max: 8 },
	{ name: "Singapore", iso2: "SG", dial_code: "+65", phone_min: 8, phone_max: 8 },
	{ name: "Slovakia", iso2: "SK", dial_code: "+421", phone_min: 9, phone_max: 9 },
	{ name: "Slovenia", iso2: "SI", dial_code: "+386", phone_min: 8, phone_max: 8 },
	{ name: "Somalia", iso2: "SO", dial_code: "+252", phone_min: 8, phone_max: 9 },
	{ name: "South Africa", iso2: "ZA", dial_code: "+27", phone_min: 9, phone_max: 9 },
	{ name: "South Korea", iso2: "KR", dial_code: "+82", phone_min: 9, phone_max: 10 },
	{ name: "South Sudan", iso2: "SS", dial_code: "+211", phone_min: 9, phone_max: 9 },
	{ name: "Spain", iso2: "ES", dial_code: "+34", phone_min: 9, phone_max: 9 },
	{ name: "Sri Lanka", iso2: "LK", dial_code: "+94", phone_min: 9, phone_max: 9 },
	{ name: "Sudan", iso2: "SD", dial_code: "+249", phone_min: 9, phone_max: 9 },
	{ name: "Sweden", iso2: "SE", dial_code: "+46", phone_min: 7, phone_max: 9 },
	{ name: "Switzerland", iso2: "CH", dial_code: "+41", phone_min: 9, phone_max: 9 },
	{ name: "Syria", iso2: "SY", dial_code: "+963", phone_min: 9, phone_max: 9 },
	{ name: "Taiwan", iso2: "TW", dial_code: "+886", phone_min: 9, phone_max: 9 },
	{ name: "Tajikistan", iso2: "TJ", dial_code: "+992", phone_min: 9, phone_max: 9 },
	{ name: "Tanzania", iso2: "TZ", dial_code: "+255", phone_min: 9, phone_max: 9 },
	{ name: "Thailand", iso2: "TH", dial_code: "+66", phone_min: 9, phone_max: 9 },
	{ name: "Togo", iso2: "TG", dial_code: "+228", phone_min: 8, phone_max: 8 },
	{ name: "Trinidad and Tobago", iso2: "TT", dial_code: "+1", phone_min: 10, phone_max: 10 },
	{ name: "Tunisia", iso2: "TN", dial_code: "+216", phone_min: 8, phone_max: 8 },
	{ name: "Turkey", iso2: "TR", dial_code: "+90", phone_min: 10, phone_max: 10 },
	{ name: "Turkmenistan", iso2: "TM", dial_code: "+993", phone_min: 8, phone_max: 8 },
	{ name: "Uganda", iso2: "UG", dial_code: "+256", phone_min: 9, phone_max: 9 },
	{ name: "Ukraine", iso2: "UA", dial_code: "+380", phone_min: 9, phone_max: 9 },
	{ name: "United Arab Emirates", iso2: "AE", dial_code: "+971", phone_min: 9, phone_max: 9 },
	{ name: "United Kingdom", iso2: "GB", dial_code: "+44", phone_min: 10, phone_max: 10 },
	{ name: "United States", iso2: "US", dial_code: "+1", phone_min: 10, phone_max: 10 },
	{ name: "Uruguay", iso2: "UY", dial_code: "+598", phone_min: 8, phone_max: 8 },
	{ name: "Uzbekistan", iso2: "UZ", dial_code: "+998", phone_min: 9, phone_max: 9 },
	{ name: "Venezuela", iso2: "VE", dial_code: "+58", phone_min: 10, phone_max: 10 },
	{ name: "Vietnam", iso2: "VN", dial_code: "+84", phone_min: 9, phone_max: 10 },
	{ name: "Yemen", iso2: "YE", dial_code: "+967", phone_min: 9, phone_max: 9 },
	{ name: "Zambia", iso2: "ZM", dial_code: "+260", phone_min: 9, phone_max: 9 },
	{ name: "Zimbabwe", iso2: "ZW", dial_code: "+263", phone_min: 9, phone_max: 9 }
];

document.addEventListener( 'DOMContentLoaded', function () {

	const countrySelect     = document.getElementById( 'country' );
	const citySelect        = document.getElementById( 'city' );
	const mobileInput       = document.getElementById( 'mobile' );
	const countryCodeSelect = document.getElementById( 'country-code' );
	const form              = document.querySelector( '.registration-form' );

	if ( ! countrySelect ) return;

	// --- Inline field-error helpers (the consent checkbox lives in
	//     .form-consent-submit, not a .form-group, so fall back to that). ---
	const errorBox = function ( el ) {
		return el.closest( '.form-group' ) || el.closest( '.form-consent-submit' );
	};
	const clearError = function ( el ) {
		const box = errorBox( el );
		const err = box ? box.querySelector( '.field-error' ) : null;
		if ( err ) {
			err.remove();
		}
	};
	const showError = function ( el, message ) {
		const box = errorBox( el );
		if ( ! box ) {
			return;
		}
		let err = box.querySelector( '.field-error' );
		if ( ! err ) {
			err = document.createElement( 'p' );
			err.className = 'field-error';
			err.style.cssText = 'color:#d63638;font-size:16px;margin:6px 0 0;';
			box.appendChild( err );
		}
		err.textContent = message;
	};
	const fieldLabel = function ( el ) {
		const group = el.closest( '.form-group' );
		const label = group ? group.querySelector( 'label' ) : null;
		return label ? label.textContent.replace( '*', '' ).trim() : 'This field';
	};

	if ( form ) {
		// Clear a field's error the moment the user edits or selects it
		// (change covers dropdowns/checkboxes, input covers typing).
		form.querySelectorAll( 'input, select, textarea' ).forEach( function ( el ) {
			el.addEventListener( 'change', function () { clearError( el ); } );
			el.addEventListener( 'input', function () { clearError( el ); } );
		} );

		// --- Live per-field validation: show the message as the user types or
		//     leaves a field, not only on submit. Mirrors the server rules. ---
		const TEXT_RE = /^[\p{L}\p{N}\s&\-,.\/]+$/u;
		const NAME_RE = /^[\p{L}\s'\-]+$/u;
		const liveRules = {
			first_name:          { re: NAME_RE, msg: 'First name can only contain letters.' },
			last_name:           { re: NAME_RE, msg: 'Last name can only contain letters.' },
			employee_id:         { re: /^[a-zA-Z0-9-]+$/, msg: 'Employee ID can only contain letters, numbers, and hyphens.' },
			business_unit:       { re: TEXT_RE, msg: 'Business unit / practice cannot contain special characters.' },
			office_location:     { re: TEXT_RE, msg: 'Office location cannot contain special characters.' },
			designation_msc:     { re: TEXT_RE, msg: 'Designation at MSC cannot contain special characters.' },
			reporting_manager:   { re: TEXT_RE, msg: 'Reporting manager cannot contain special characters.' },
			current_org:         { re: TEXT_RE, msg: 'Current organization cannot contain special characters.' },
			current_designation: { re: TEXT_RE, msg: 'Current designation cannot contain special characters.' },
			industry:            { re: TEXT_RE, msg: 'Industry cannot contain special characters.' },
			year_left:           { re: /^[\p{L}\p{N}\s]+$/u, msg: 'Year left can only contain letters, numbers, and spaces.' }
		};
		const validateLive = function ( el ) {
			const name = el.getAttribute( 'name' );
			const val  = String( el.value ).trim();
			if ( name === 'years_experience' ) {
				if ( val && ! /^[\p{L}\p{N}\s]+$/u.test( val ) ) { showError( el, 'Years of experience can only contain letters, numbers, and spaces.' ); } else { clearError( el ); }
				return;
			}
			if ( name === 'linkedin' ) {
				if ( val && ! /^https?:\/\/\S+\.\S+/i.test( val ) ) { showError( el, 'Please enter a valid URL starting with http:// or https://.' ); } else { clearError( el ); }
				return;
			}
			const rule = liveRules[ name ];
			if ( ! rule ) { return; }
			if ( val && ! rule.re.test( val ) ) { showError( el, rule.msg ); } else { clearError( el ); }
		};
		Object.keys( liveRules ).concat( [ 'years_experience', 'linkedin' ] ).forEach( function ( name ) {
			const el = form.querySelector( '[name="' + name + '"]' );
			if ( el ) {
				el.addEventListener( 'input', function () { validateLive( el ); } );
				el.addEventListener( 'blur', function () { validateLive( el ); } );
			}
		} );

		// Validate required fields on the client, so an empty submit shows the
		// inline messages instantly instead of reloading the page. Added before
		// the mobile-format handler below, so it runs first.
		form.addEventListener( 'submit', function ( e ) {
			let firstInvalid = null;
			form.querySelectorAll( '[required]' ).forEach( function ( el ) {
				const empty = ( el.type === 'checkbox' ) ? ! el.checked : ! String( el.value ).trim();
				if ( empty ) {
					showError( el, el.type === 'checkbox' ? 'You must agree to the terms to continue.' : fieldLabel( el ) + ' is required.' );
					if ( ! firstInvalid ) {
						firstInvalid = el;
					}
				}
			} );
			if ( firstInvalid ) {
				e.preventDefault();
				firstInvalid.focus();
				firstInvalid.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} );
	}

	const oldValues = window.mscOldValues || { country: '', city: '', mobile: '' };

	const firstNameInput = document.getElementById( 'first-name' );
	const lastNameInput  = document.getElementById( 'last-name' );
	const emailInput     = document.getElementById( 'email' );
	const employeeIdInput = document.getElementById( 'employee-id' );

	// ---- Restrict First/Last name to letters, spaces, hyphens, apostrophes ----
	function restrictToLetters( e ) {
		e.target.value = e.target.value.replace( /[^\p{L}\s'-]/gu, '' );
	}
	if ( firstNameInput ) firstNameInput.addEventListener( 'input', restrictToLetters );
	if ( lastNameInput ) lastNameInput.addEventListener( 'input', restrictToLetters );

	// ---- Restrict Employee ID to letters, numbers, and hyphens only ----
	if ( employeeIdInput ) {
		employeeIdInput.addEventListener( 'input', function () {
			employeeIdInput.value = employeeIdInput.value.replace( /[^a-zA-Z0-9\-]/g, '' );
		} );
	}

	// ---- Real-time email format check (on blur, so it doesn't nag mid-typing) ----
	if ( emailInput ) {
		const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

		function checkEmail() {
			let hint = document.getElementById( 'email-format-hint' );
			if ( ! hint ) {
				hint = document.createElement( 'p' );
				hint.id = 'email-format-hint';
				hint.style.cssText = 'color:#d63638;font-size:16px;margin:6px 0 0;';
				emailInput.closest( '.form-group' ).appendChild( hint );
			}

			if ( emailInput.value && ! emailPattern.test( emailInput.value ) ) {
				hint.textContent = 'Please enter a valid email address (e.g. name@example.com).';
			} else {
				hint.textContent = '';
			}
		}

		emailInput.addEventListener( 'blur', checkEmail );
		emailInput.addEventListener( 'input', function () {
			// Clear the warning as soon as they start fixing it — don't wait for blur.
			const hint = document.getElementById( 'email-format-hint' );
			if ( hint && emailPattern.test( emailInput.value ) ) {
				hint.textContent = '';
			}
		} );
	}

	// ---- Restrict Mobile Number to digits only while typing ----
	if ( mobileInput ) {
		mobileInput.addEventListener( 'input', function () {
			mobileInput.value = mobileInput.value.replace( /\D/g, '' );
			checkMobileLength();
		} );
	}

	// ---- Shows/clears an inline "must be N digits" message under the mobile field ----
	function checkMobileLength() {
		if ( ! mobileInput ) return;

		let hint = document.getElementById( 'mobile-length-hint' );
		if ( ! hint ) {
			hint = document.createElement( 'p' );
			hint.id = 'mobile-length-hint';
			hint.style.cssText = 'color:#d63638;font-size:16px;margin:6px 0 0;';
			mobileInput.closest( '.form-group' ).appendChild( hint );
		}

		const min = parseInt( mobileInput.dataset.phoneMin || '7', 10 );
		const max = parseInt( mobileInput.dataset.phoneMax || '15', 10 );
		const len = mobileInput.value.length;

		if ( len === 0 ) {
			hint.textContent = '';
			return;
		}

		if ( len < min || len > max ) {
			hint.textContent = min === max
				? `Must be exactly ${min} digits (currently ${len}).`
				: `Must be ${min}–${max} digits (currently ${len}).`;
		} else {
			hint.textContent = '';
		}
	}

	// ---- 1. Populate the Country dropdown ----
	MSC_COUNTRIES.forEach( function ( c ) {
		const opt = document.createElement( 'option' );
		opt.value = c.name;
		opt.textContent = c.name;
		opt.dataset.dialCode = c.dial_code;
		if ( c.name === oldValues.country ) {
			opt.selected = true;
		}
		countrySelect.appendChild( opt );
	} );

	// ---- 2. Populate the dial-code dropdown ----
	if ( countryCodeSelect ) {
		countryCodeSelect.innerHTML = '';
		MSC_COUNTRIES.forEach( function ( c ) {
			const opt = document.createElement( 'option' );
			opt.value = c.dial_code;
			opt.textContent = c.dial_code;
			opt.title = c.dial_code + ' — ' + c.name; // full detail on hover, doesn't affect layout
			countryCodeSelect.appendChild( opt );
		} );
	}

	// ---- 3. Country change: sync dial code + load cities + set expected phone length ----
	countrySelect.addEventListener( 'change', function () {
		const selected = MSC_COUNTRIES.find( c => c.name === countrySelect.value );

		if ( countryCodeSelect && selected ) {
			countryCodeSelect.value = selected.dial_code;
		}

		if ( mobileInput && selected ) {
			mobileInput.setAttribute( 'maxlength', selected.phone_max );
			mobileInput.dataset.phoneMin = selected.phone_min;
			mobileInput.dataset.phoneMax = selected.phone_max;
			mobileInput.placeholder = selected.phone_min === selected.phone_max
				? selected.phone_min + ' digit number'
				: selected.phone_min + '–' + selected.phone_max + ' digit number';
			checkMobileLength();
		}

		loadCities( countrySelect.value, '' );
	} );

	// ---- Fetch cities for the selected country from a free public API ----
	function loadCities( countryName, presetCity ) {
		if ( ! citySelect ) return;

		if ( ! countryName ) {
			citySelect.innerHTML = '<option value="">Select a country first</option>';
			citySelect.disabled = true;
			return;
		}

		citySelect.disabled = true;
		citySelect.innerHTML = '<option value="">Loading cities…</option>';

		fetch( 'https://countriesnow.space/api/v0.1/countries/cities', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { country: countryName } )
		} )
			.then( function ( res ) { return res.json(); } )
			.then( function ( data ) {
				citySelect.innerHTML = '';
				citySelect.disabled = false;

				if ( data.error || ! data.data || ! data.data.length ) {
					// No data for this country — fall back to a plain text field.
					const textInput = document.createElement( 'input' );
					textInput.type = 'text';
					textInput.id = 'city';
					textInput.name = 'city';
					textInput.className = 'form-control';
					textInput.required = true;
					textInput.placeholder = 'Enter your city';
					textInput.value = presetCity || '';
					citySelect.replaceWith( textInput );
					return;
				}

				const placeholder = document.createElement( 'option' );
				placeholder.value = '';
				placeholder.textContent = 'Select a city';
				citySelect.appendChild( placeholder );

				data.data.sort().forEach( function ( cityName ) {
					const opt = document.createElement( 'option' );
					opt.value = cityName;
					opt.textContent = cityName;
					if ( presetCity && cityName === presetCity ) {
						opt.selected = true;
					}
					citySelect.appendChild( opt );
				} );
			} )
			.catch( function () {
				const textInput = document.createElement( 'input' );
				textInput.type = 'text';
				textInput.id = 'city';
				textInput.name = 'city';
				textInput.className = 'form-control';
				textInput.required = true;
				textInput.placeholder = 'Enter your city';
				textInput.value = presetCity || '';
				citySelect.replaceWith( textInput );
			} );
	}

	// ---- Restore country/city on validation-error redisplay ----
	if ( oldValues.country ) {
		const match = MSC_COUNTRIES.find( c => c.name === oldValues.country );
		if ( countryCodeSelect && match ) {
			countryCodeSelect.value = match.dial_code;
		}
		loadCities( oldValues.country, oldValues.city );
	}

	// ---- Restore the mobile number's local part (strip any code already there) ----
	if ( mobileInput && oldValues.mobile ) {
		mobileInput.value = oldValues.mobile.replace( /^\+\d+\s*/, '' );
	}

	// ---- On submit: block ONLY if mobile has digits but the wrong count ----
	if ( form && mobileInput && countryCodeSelect ) {
		form.addEventListener( 'submit', function ( e ) {
			const min = parseInt( mobileInput.dataset.phoneMin || '7', 10 );
			const max = parseInt( mobileInput.dataset.phoneMax || '15', 10 );
			const len = mobileInput.value.replace( /\D/g, '' ).length;

			// If the field is empty, let the submission go through — the
			// normal "Mobile number is required" message (and every other
			// required-field message) should show up together, instead of
			// this check silently hijacking the whole submit with no
			// visible error at all.
			if ( len > 0 && ( len < min || len > max ) ) {
				e.preventDefault();
				checkMobileLength();
				mobileInput.focus();
				return;
			}

			const digitsOnly = mobileInput.value.replace( /^\+\d+\s*/, '' ).trim();
			if ( digitsOnly ) {
				mobileInput.value = countryCodeSelect.value + ' ' + digitsOnly;
			}
		} );
	}

	// ---- After a validation-error reload, focus the FIRST field that has
	// an error, so the person lands right where they need to fix things
	// instead of the page just sitting wherever it scrolled to. ----
	const firstErrorField = document.querySelector( '.field-error' );
	if ( firstErrorField ) {
		const group = firstErrorField.closest( '.form-group' );
		const input = group ? group.querySelector( 'input, select, textarea' ) : null;
		if ( input ) {
			input.focus();
			input.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		}
	}

	// ---- Prevent double submission ----
	// Registered LAST, so every validation handler above runs first. If any of
	// them called preventDefault (empty/invalid fields), we leave the button
	// alone; otherwise the form is genuinely submitting, so disable the button
	// to block a second click / double-click firing a duplicate registration.
	// The submit flag is a hidden field, so a disabled button never affects the
	// POST. On a PRG reload the button comes back fresh automatically.
	if ( form ) {
		const submitBtn = form.querySelector( '.registration-submit-btn' );
		form.addEventListener( 'submit', function ( e ) {
			if ( e.defaultPrevented || ! submitBtn ) {
				return;
			}
			// Defer so the button stays enabled through this submit event (a
			// disabled submit button can cancel submission in some browsers).
			setTimeout( function () {
				submitBtn.disabled = true;
				submitBtn.classList.add( 'is-submitting' );
			}, 0 );
		} );
	}
} );