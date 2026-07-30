<?php
/**
 * Template Name: Alumni Registration
 * File: page-register.php  (place in your active theme's root folder)
 *
 * Self-contained: form + PHP processing in one file. No plugin, no CF7.
 * The markup uses the new "registration-*" design classes; the field name
 * attributes are unchanged so the existing insert into wp_msc_alumni_profiles
 * keeps working exactly as before.
 *
 * ------------------------------------------------------------------
 * ADD THIS TO functions.php ONCE (registers the "alumni" role):
 *
 * add_action( 'init', function () {
 *     if ( ! get_role( 'alumni' ) ) {
 *         add_role( 'alumni', 'Alumni', array( 'read' => true ) );
 *     }
 * } );
 * ------------------------------------------------------------------
 */

$msc_errors  = array();
$msc_success = false;

// ============================================================
// FORM SUBMISSION HANDLING (runs before any HTML is echoed)
// ============================================================
if ( isset( $_POST['msc_register_submit'] ) ) {

	if ( ! isset( $_POST['msc_register_nonce'] )
		|| ! wp_verify_nonce( $_POST['msc_register_nonce'], 'msc_register_action' ) ) {
		$msc_errors[] = 'Security check failed. Please refresh the page and try again.';
	} else {

		$required = array(
			'first_name'          => 'First name',
			'last_name'           => 'Last name',
			'email'               => 'Email address',
			'mobile'              => 'Mobile number',
			'country'             => 'Country',
			'city'                => 'City',
			'business_unit'       => 'Business unit / practice',
			'office_location'     => 'Office location',
			'designation_msc'     => 'Designation at MSC',
			'year_joined'         => 'Year joined MSC',
			'current_org'         => 'Current organization',
			'current_designation' => 'Current designation',
			'industry'            => 'Industry',
			'years_experience'    => 'Years of experience',
		);

		foreach ( $required as $field => $label ) {
			if ( empty( $_POST[ $field ] ) ) {
				$msc_errors[] = $label . ' is required.';
			}
		}

		// Mobile number format check (digits, spaces, +, - only, 7–15 digits).
		if ( ! empty( $_POST['mobile'] ) && ! preg_match( '/^[0-9\s\+\-]{7,20}$/', $_POST['mobile'] ) ) {
			$msc_errors[] = 'Please enter a valid mobile number.';
		}

		// Year joined shouldn't be in the future or before MSC existed.
		if ( ! empty( $_POST['year_joined'] ) ) {
			$year_joined = (int) $_POST['year_joined'];
			if ( $year_joined < 1995 || $year_joined > (int) date( 'Y' ) ) {
				$msc_errors[] = 'Please select a valid year joined.';
			}
		}

		// Years of experience must be a sane, non-negative number.
		if ( isset( $_POST['years_experience'] ) && $_POST['years_experience'] !== '' ) {
			if ( ! is_numeric( $_POST['years_experience'] ) || (int) $_POST['years_experience'] < 0 || (int) $_POST['years_experience'] > 60 ) {
				$msc_errors[] = 'Please enter a valid number of years of experience.';
			}
		}

		// Profile photo — validate type and size server-side (never trust the client).
		if ( ! empty( $_FILES['profile_photo']['name'] ) ) {
			$allowed_types = array( 'image/jpeg', 'image/png', 'image/webp' );
			$file_type     = wp_check_filetype( $_FILES['profile_photo']['name'] );

			if ( ! in_array( $_FILES['profile_photo']['type'], $allowed_types, true ) || empty( $file_type['ext'] ) ) {
				$msc_errors[] = 'Profile photo must be a JPG, PNG, or WEBP image.';
			}
			if ( $_FILES['profile_photo']['size'] > 2 * 1024 * 1024 ) {
				$msc_errors[] = 'Profile photo must be smaller than 2MB.';
			}
		}

		$first_name = sanitize_text_field( $_POST['first_name'] ?? '' );
		$last_name  = sanitize_text_field( $_POST['last_name'] ?? '' );
		$email      = sanitize_email( $_POST['email'] ?? '' );
		$username   = sanitize_user( current( explode( '@', $email ) ) );

		if ( $email && ! is_email( $email ) ) {
			$msc_errors[] = 'Please enter a valid email address.';
		}
		if ( $email && email_exists( $email ) ) {
			$msc_errors[] = 'An account with this email already exists.';
		}
		if ( $username && username_exists( $username ) ) {
			$username = $username . '_' . wp_generate_password( 4, false );
		}

		if ( empty( $_POST['consent'] ) ) {
			$msc_errors[] = 'You must agree to the terms to continue.';
		}

		// Only create the account if nothing above failed.
		// Note: no password fields in this version — password gets set via
		// the activation email link after admin approval (see approval flow).
		if ( empty( $msc_errors ) ) {

			$random_password = wp_generate_password( 20, true );

			$user_id = wp_insert_user( array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $random_password,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => $first_name . ' ' . $last_name,
				'role'         => 'alumni',
			) );

			if ( is_wp_error( $user_id ) ) {
				$msc_errors[] = $user_id->get_error_message();
			} else {

				// Mirror the profile row's starting status onto the user so the
				// table and the user meta agree from the very first moment.
				update_user_meta( $user_id, 'approval_status', 'pending' );

				// Handle profile photo upload first, so we have the attachment ID
				// ready before inserting the profile row.
				$profile_photo_id = null;
				if ( ! empty( $_FILES['profile_photo']['name'] ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					require_once ABSPATH . 'wp-admin/includes/media.php';
					require_once ABSPATH . 'wp-admin/includes/image.php';
					$attachment_id = media_handle_upload( 'profile_photo', 0 );
					if ( ! is_wp_error( $attachment_id ) ) {
						$profile_photo_id = $attachment_id;
					}
				}

				// Insert the full profile into our custom table (wp_msc_alumni_profiles).
				global $wpdb;
				$wpdb->insert(
					$wpdb->prefix . 'msc_alumni_profiles',
					array(
						'user_id'              => $user_id,
						'first_name'           => $first_name,
						'last_name'            => $last_name,
						'gender'               => sanitize_text_field( $_POST['gender'] ?? '' ),
						'email'                => $email,
						'mobile'               => sanitize_text_field( $_POST['mobile'] ?? '' ),
						'country'              => sanitize_text_field( $_POST['country'] ?? '' ),
						'city'                 => sanitize_text_field( $_POST['city'] ?? '' ),
						'linkedin'             => esc_url_raw( $_POST['linkedin'] ?? '' ),
						'employee_id'          => sanitize_text_field( $_POST['employee_id'] ?? '' ),
						'business_unit'        => sanitize_text_field( $_POST['business_unit'] ?? '' ),
						'office_location'      => sanitize_text_field( $_POST['office_location'] ?? '' ),
						'designation_msc'      => sanitize_text_field( $_POST['designation_msc'] ?? '' ),
						'year_joined'          => sanitize_text_field( $_POST['year_joined'] ?? '' ),
						'year_left'            => sanitize_text_field( $_POST['year_left'] ?? '' ),
						'reporting_manager'    => sanitize_text_field( $_POST['reporting_manager'] ?? '' ),
						'current_org'          => sanitize_text_field( $_POST['current_org'] ?? '' ),
						'current_designation'  => sanitize_text_field( $_POST['current_designation'] ?? '' ),
						'industry' 			   => sanitize_text_field($_POST['industry'] ?? ''),
						'years_experience'     => absint( $_POST['years_experience'] ?? 0 ),
						'bio'      			   => sanitize_textarea_field($_POST['bio'] ?? ''),
						'profile_photo_id'     => $profile_photo_id,
						'approval_status'      => 'pending',
						'registered_date'      => current_time( 'mysql' ),
					),
					array(
						'%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
						'%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s',
						'%d', '%s', '%s',
					)
				);

				$admin_email = get_option( 'admin_email' );
				$review_url  = admin_url( 'admin.php?page=msc-alumni-approvals&status=pending' );
				$heading     = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( 'New alumni registration' ) : '';
				$button      = function_exists( 'msc_alumni_email_button' )
					? msc_alumni_email_button( $review_url, 'Review registration' )
					: '<p><a href="' . esc_url( $review_url ) . '">Review registration</a></p>';

				$admin_body = $heading . sprintf(
					'<p>A new alumni registration is pending approval.</p>
					<p><strong>Name:</strong> %1$s<br>
					<strong>Email:</strong> %2$s</p>
					%3$s',
					esc_html( $first_name . ' ' . $last_name ),
					esc_html( $email ),
					$button
				);

				if ( function_exists( 'alumniportal_mail' ) ) {
					alumniportal_mail( $admin_email, 'New Alumni Registration: ' . $first_name . ' ' . $last_name, $admin_body );
				} else {
					wp_mail(
						$admin_email,
						'New Alumni Registration: ' . $first_name . ' ' . $last_name,
						$admin_body,
						array( 'Content-Type: text/html; charset=UTF-8' )
					);
				}

				$msc_success = true;
			}
		}
	}
}

$old = $_POST;

get_header();

// The registration page styles now live in the theme's main stylesheet.

// Echo an escaped previously-submitted value, so the form repopulates on error.
$v = function( $key ) use ( $old ) {
	echo isset( $old[ $key ] ) ? esc_attr( $old[ $key ] ) : '';
};

// Print " selected" when a saved value matches an option value.
$sel = function( $key, $value ) use ( $old ) {
	echo ( isset( $old[ $key ] ) && (string) $old[ $key ] === (string) $value ) ? ' selected' : '';
};

$arrow_svg = '<svg class="dropdown-arrow" width="12" height="6" viewBox="0 0 12 6" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.75 0.75L5.75 4.75L10.75 0.75" stroke="#5A5A5A" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

$profile_img = get_template_directory_uri() . '/images/profile-img.png';

// Editable page content (ACF field group "Registration Page"), with fallbacks.
$reg_id       = get_queried_object_id();
$reg_heading  = get_field( 'register_heading', $reg_id );
$reg_heading  = $reg_heading ? $reg_heading : 'MSC Alumni Registration Form';
$reg_intro    = get_field( 'register_intro', $reg_id );
$reg_success  = get_field( 'register_success_message', $reg_id );
$reg_success  = $reg_success ? $reg_success : "Thanks for registering! Your submission is pending admin approval. You'll receive an email once it's reviewed.";

// Consent line: [terms] and [privacy] placeholders become the two Link fields.
$reg_consent  = get_field( 'register_consent_text', $reg_id );
$reg_consent  = $reg_consent ? $reg_consent : 'I certify that the information provided is accurate and agree to the [terms], [privacy], and receiving communications related to the MSC Alumni Network.';
$reg_terms    = get_field( 'register_terms_link', $reg_id );
$reg_privacy  = get_field( 'register_privacy_link', $reg_id );

// Accept either an ACF Link field (an array with url/title) or a plain URL string,
// so the field works whether it is configured as a Link field or a Text/URL field.
$reg_link = function ( $val, $default_url, $default_title ) {
	$url   = $default_url;
	$title = $default_title;

	if ( is_array( $val ) ) {
		if ( ! empty( $val['url'] ) ) {
			$url = $val['url'];
		}
		if ( ! empty( $val['title'] ) ) {
			$title = $val['title'];
		}
	} elseif ( is_string( $val ) && '' !== trim( $val ) ) {
		$url = trim( $val );
	}

	return sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( $title ) );
};

$terms_a   = $reg_link( $reg_terms, home_url( '/terms/' ), 'Terms & Conditions' );
$privacy_a = $reg_link( $reg_privacy, home_url( '/privacy/' ), 'Privacy Policy' );
$consent_html = str_replace( array( '[terms]', '[privacy]' ), array( $terms_a, $privacy_a ), esc_html( $reg_consent ) );
?>

<!-- ============ REGISTRATION BANNER START ============ -->
<section class="registration-banner">
	<div class="custom-container">
		<h1><?php echo esc_html( $reg_heading ); ?></h1>
		<?php if ( $reg_intro ) : ?>
			<p class="registration-banner-intro"><?php echo wp_kses_post( nl2br( $reg_intro ) ); ?></p>
		<?php endif; ?>
	</div>
</section>
<!-- ============ REGISTRATION BANNER CLOSE ============ -->

<!-- ============ REGISTRATION FORM START ============ -->
<section class="registration-form-section">
	<div class="custom-container">

		<?php if ( $msc_success ) : ?>

			<div class="registration-alert registration-alert-success" role="status" style="background:#e6f4ea;border-left:4px solid #00a32a;color:#1e4620;padding:16px 20px;border-radius:6px;margin-bottom:24px;">
				<?php echo wp_kses_post( nl2br( $reg_success ) ); ?>
			</div>

		<?php else : ?>

			<?php if ( ! empty( $msc_errors ) ) : ?>
				<div class="registration-alert registration-alert-error" role="alert" style="background:#fde7e9;border-left:4px solid #d63638;color:#5c1a1b;padding:16px 20px;border-radius:6px;margin-bottom:24px;">
					<ul style="margin:0;padding-left:18px;">
						<?php foreach ( $msc_errors as $err ) : ?>
							<li><?php echo esc_html( $err ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<form class="registration-form" action="" method="POST" enctype="multipart/form-data" novalidate>

				<?php wp_nonce_field( 'msc_register_action', 'msc_register_nonce' ); ?>
				<input type="hidden" name="msc_register_submit" value="1">

				<!-- Section: Personal Information -->
				<div class="form-section">
					<h3 class="section-title">Personal Information</h3>

					<div class="profile-pic-container">
						<div class="profile-pic-wrapper">
							<img src="<?php echo esc_url( $profile_img ); ?>" alt="" id="profile-preview">
							<label for="profile-upload" class="upload-btn" title="Upload Photo">
								<svg width="16" height="15" viewBox="0 0 16 15" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M2 13.0659H14M9.18961 3.30486C9.18961 3.30486 9.18961 4.3219 10.2794 5.33894C11.3691 6.35598 12.4589 6.35598 12.4589 6.35598M4.87975 11.1919L7.16823 10.8868C7.49833 10.8428 7.80424 10.7 8.04003 10.48L13.5486 5.33894C14.1505 4.77724 14.1505 3.86655 13.5486 3.30486L12.4589 2.28782C11.857 1.72612 10.8812 1.72612 10.2794 2.28782L4.77078 7.42886C4.53499 7.64892 4.38203 7.93441 4.33488 8.24249L4.00795 10.3783C3.9353 10.8529 4.3712 11.2597 4.87975 11.1919Z" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
								</svg>
							</label>
							<input type="file" id="profile-upload" name="profile_photo" accept="image/*" style="display: none;">
						</div>
					</div>

					<div class="inputs-grid personal-grid">
						<div class="form-group">
							<label for="first-name" class="form-label">First name<span class="required">*</span></label>
							<input type="text" id="first-name" name="first_name" class="form-control" required value="<?php $v( 'first_name' ); ?>">
						</div>
						<div class="form-group">
							<label for="last-name" class="form-label">Last name<span class="required">*</span></label>
							<input type="text" id="last-name" name="last_name" class="form-control" required value="<?php $v( 'last_name' ); ?>">
						</div>
						<div class="form-group">
							<label for="gender" class="form-label">Gender (Optional)</label>
							<div class="select-wrapper">
								<select id="gender" name="gender" class="form-select">
									<option value=""<?php $sel( 'gender', '' ); ?>>Prefer not to say</option>
									<option value="female"<?php $sel( 'gender', 'female' ); ?>>Female</option>
									<option value="male"<?php $sel( 'gender', 'male' ); ?>>Male</option>
									<option value="other"<?php $sel( 'gender', 'other' ); ?>>Other</option>
								</select>
								<?php echo $arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							</div>
						</div>
					</div>
				</div>

				<!-- Section: Contact Information -->
				<div class="form-section">
					<h3 class="section-title">Contact Information</h3>
					<div class="inputs-grid contact-grid">
						<div class="form-group">
							<label for="email" class="form-label">Email Address<span class="required">*</span></label>
							<input type="email" id="email" name="email" class="form-control" required value="<?php $v( 'email' ); ?>">
						</div>
						<div class="form-group">
							<label for="mobile" class="form-label">Mobile Number<span class="required">*</span></label>
							<div class="mobile-input-wrapper">
								<div class="country-code-select-wrapper">
									<select id="country-code" class="country-code-select">
										<option value="+91">+91</option>
										<option value="+1">+1</option>
										<option value="+44">+44</option>
										<option value="+62">+62</option>
										<option value="+254">+254</option>
									</select>
									<?php echo $arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
								</div>
								<input type="tel" id="mobile" name="mobile" class="form-control mobile-number-input" required value="<?php $v( 'mobile' ); ?>">
							</div>
						</div>
						<div class="form-group">
							<label for="country" class="form-label">Country<span class="required">*</span></label>
							<div class="select-wrapper">
								<select id="country" name="country" class="form-select" required>
									<option value="" disabled <?php echo empty( $old['country'] ) ? 'selected' : ''; ?>>Select a country</option>
									<option value="India"<?php $sel( 'country', 'India' ); ?>>India</option>
									<option value="United States"<?php $sel( 'country', 'United States' ); ?>>United States</option>
									<option value="United Kingdom"<?php $sel( 'country', 'United Kingdom' ); ?>>United Kingdom</option>
									<option value="Kenya"<?php $sel( 'country', 'Kenya' ); ?>>Kenya</option>
									<option value="Indonesia"<?php $sel( 'country', 'Indonesia' ); ?>>Indonesia</option>
								</select>
								<?php echo $arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							</div>
						</div>
						<div class="form-group">
							<label for="city" class="form-label">City<span class="required">*</span></label>
							<input type="text" id="city" name="city" class="form-control" required value="<?php $v( 'city' ); ?>">
						</div>
						<div class="form-group form-group-full" style="grid-column: 1 / -1;">
							<label for="linkedin" class="form-label">LinkedIn Profile</label>
							<input type="url" id="linkedin" name="linkedin" class="form-control" value="<?php $v( 'linkedin' ); ?>">
						</div>
					</div>
				</div>

				<!-- Section: MSC Association -->
				<div class="form-section">
					<h3 class="section-title">MSC Association</h3>
					<div class="inputs-grid association-grid">
						<div class="form-group">
							<label for="employee-id" class="form-label">Employee ID</label>
							<input type="text" id="employee-id" name="employee_id" class="form-control" value="<?php $v( 'employee_id' ); ?>">
						</div>
						<div class="form-group">
							<label for="business-unit" class="form-label">Business Unit / Practice<span class="required">*</span></label>
							<input type="text" id="business-unit" name="business_unit" class="form-control" required value="<?php $v( 'business_unit' ); ?>">
						</div>
						<div class="form-group">
							<label for="office-location" class="form-label">Office Location<span class="required">*</span></label>
							<input type="text" id="office-location" name="office_location" class="form-control" required value="<?php $v( 'office_location' ); ?>">
						</div>
						<div class="form-group">
							<label for="designation" class="form-label">Designation at MSC<span class="required">*</span></label>
							<input type="text" id="designation" name="designation_msc" class="form-control" required value="<?php $v( 'designation_msc' ); ?>">
						</div>
						<div class="form-group">
							<label for="year-joined" class="form-label">Year Joined MSC<span class="required">*</span></label>
							<div class="select-wrapper">
								<select id="year-joined" name="year_joined" class="form-select" required>
									<option value="" disabled <?php echo empty( $old['year_joined'] ) ? 'selected' : ''; ?>>Select year</option>
									<?php for ( $y = (int) date( 'Y' ); $y >= 2010; $y-- ) : ?>
										<option value="<?php echo esc_attr( $y ); ?>"<?php $sel( 'year_joined', $y ); ?>><?php echo esc_html( $y ); ?></option>
									<?php endfor; ?>
								</select>
								<?php echo $arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							</div>
						</div>
						<div class="form-group">
							<label for="year-left" class="form-label">Year Left MSC (or "Currently Working")</label>
							<input type="text" id="year-left" name="year_left" class="form-control" value="<?php $v( 'year_left' ); ?>">
						</div>
						<div class="form-group">
							<label for="manager" class="form-label">Reporting Manager</label>
							<input type="text" id="manager" name="reporting_manager" class="form-control" value="<?php $v( 'reporting_manager' ); ?>">
						</div>
					</div>
				</div>

				<!-- Section: Current Professional Information -->
				<div class="form-section">
					<h3 class="section-title">Current Professional Information</h3>
					<div class="inputs-grid professional-grid">
						<div class="form-group">
							<label for="curr-org" class="form-label">Current Organization<span class="required">*</span></label>
							<input type="text" id="curr-org" name="current_org" class="form-control" required value="<?php $v( 'current_org' ); ?>">
						</div>
						<div class="form-group">
							<label for="curr-desig" class="form-label">Current Designation<span class="required">*</span></label>
							<input type="text" id="curr-desig" name="current_designation" class="form-control" required value="<?php $v( 'current_designation' ); ?>">
						</div>
						<div class="form-group">
							<label for="industry" class="form-label">Industry<span class="required">*</span></label>
							<input type="text" id="industry" name="industry" class="form-control" required value="<?php $v( 'industry' ); ?>">
						</div>
						<div class="form-group">
							<label for="exp-years" class="form-label">Years of Experience<span class="required">*</span></label>
							<input type="text" id="exp-years" name="years_experience" class="form-control" required value="<?php $v( 'years_experience' ); ?>">
						</div>
						<div class="form-group form-group-full" style="grid-column: 1 / -1;">
							<label for="bio" class="form-label">Professional Bio</label>
							<textarea id="bio" name="bio" rows="4" class="form-control" style="height:auto; min-height:120px; resize:vertical;"><?php echo isset( $old['bio'] ) ? esc_textarea( $old['bio'] ) : ''; ?></textarea>
						</div>
					</div>
				</div>

				<!-- Section: Consent Checkbox & Submit -->
				<div class="form-consent-submit">
					<div class="consent-checkbox-wrapper">
						<label class="consent-checkbox-label">
							<input type="checkbox" id="consent-check" name="consent" value="1" class="consent-checkbox" required>
							<span class="custom-checkbox"></span>
							<span class="consent-text"><?php echo wp_kses_post( $consent_html ); ?></span>
						</label>
					</div>

					<div class="submit-btn-wrapper">
						<button type="submit" class="registration-submit-btn common-btn">
							Submit
							<svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path>
							</svg>
						</button>
					</div>
				</div>

			</form>

		<?php endif; ?>

	</div>
</section>
<!-- ============ REGISTRATION FORM CLOSE ============ -->

<script>
// Preview the chosen profile photo in place, before upload.
( function () {
	var input = document.getElementById( 'profile-upload' );
	var preview = document.getElementById( 'profile-preview' );
	if ( input && preview ) {
		input.addEventListener( 'change', function () {
			if ( this.files && this.files[0] ) {
				preview.src = URL.createObjectURL( this.files[0] );
			}
		} );
	}
} )();
</script>

<?php get_footer(); ?>
