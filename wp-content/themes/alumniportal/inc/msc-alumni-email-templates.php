<?php
/**
 * File: msc-alumni-email-templates.php
 * Add this to functions.php (or require_once it), BEFORE class-alumni-approval-admin-db.php
 * since that file calls the functions defined here.
 *
 * Provides styled HTML email bodies for the Approve and Reject actions.
 * Uses inline CSS throughout — email clients (Gmail, Outlook, etc.) strip
 * out <style> blocks and external stylesheets, so inline is the only
 * reliable way to style HTML email.
 */

/**
 * Shared wrapper so both emails look consistent (logo bar + footer).
 */
function msc_alumni_email_wrapper( $body_html ) {
	$site_name = get_bloginfo( 'name' );
	$site_url  = home_url();

	return '
	<div style="font-family: Arial, Helvetica, sans-serif; max-width:600px; margin:0 auto; background:#ffffff;">

		<div style="background:#284181; padding:24px 32px;">
			<span style="color:#ffffff; font-size:20px; font-weight:700;">' . esc_html( $site_name ) . '</span>
		</div>

		<div style="padding:32px; color:#5a5a5a; font-size:15px; line-height:1.6;">
			' . $body_html . '
		</div>

		<div style="padding:20px 32px; background:#f4f4f4; color:#9a9a9a; font-size:12px; text-align:center;">
			© ' . esc_html( date( 'Y' ) ) . ' ' . esc_html( $site_name ) . ' &middot; <a href="' . esc_url( $site_url ) . '" style="color:#284181;">' . esc_html( $site_url ) . '</a>
		</div>

	</div>';
}

/**
 * A consistent call-to-action button (the orange pill used across every email).
 *
 * @param string $url   Destination.
 * @param string $label Button text.
 * @return string
 */
function msc_alumni_email_button( $url, $label ) {
	return '<p style="text-align:center; margin:32px 0;">
		<a href="' . esc_url( $url ) . '" style="background:#f79433; color:#ffffff; text-decoration:none; padding:14px 32px; border-radius:8px; font-weight:600; display:inline-block;">' . esc_html( $label ) . '</a>
	</p>';
}

/**
 * A section heading in the brand navy, matching the approval email.
 *
 * @param string $text Heading text.
 * @return string
 */
function msc_alumni_email_heading( $text ) {
	return '<h2 style="color:#284181; margin-top:0;">' . esc_html( $text ) . '</h2>';
}

/**
 * Approval email — includes the "set your password" activation link.
 */
function msc_alumni_get_approval_email_html( $first_name, $reset_url, $login_url = '' ) {
	if ( ! $login_url ) {
		$login_url = function_exists( 'alumniportal_login_page_url' ) ? alumniportal_login_page_url() : home_url( '/alumni-login/' );
	}

	$body = '
		<h2 style="color:#284181; margin-top:0;">Welcome to the MSC Alumni Network! &#127881;</h2>
		<p>Hi ' . esc_html( $first_name ) . ',</p>
		<p>Congratulations! Your MSC Alumni registration has been successfully approved.</p>
		<p>We\'re delighted to welcome you to the MSC Alumni Network&mdash;a community of graduates, professionals, and lifelong learners dedicated to staying connected, sharing opportunities, and supporting one another.</p>
		<p>To activate your account and gain access to the Alumni Portal, please create your password by clicking the button below.</p>

		<p style="font-weight:600; color:#284181; margin-bottom:0;">Set Up Your Account</p>
		<p style="text-align:center; margin:32px 0;">
			<a href="' . esc_url( $reset_url ) . '" style="background:#f79433; color:#ffffff; text-decoration:none; padding:14px 32px; border-radius:8px; font-weight:600; display:inline-block;">Set Your Password</a>
		</p>

		<p style="font-weight:600; margin-bottom:4px;">Can\'t click the button?</p>
		<p style="font-size:13px; color:#9a9a9a;">If the button above doesn\'t work, copy and paste the following link into your browser:<br>
		<a href="' . esc_url( $reset_url ) . '" style="color:#00bfdf;">' . esc_html( $reset_url ) . '</a></p>

		<div style="background:#f4f4f4; border-radius:8px; padding:16px 20px; margin:24px 0;">
			<p style="font-weight:600; color:#284181; margin:0 0 8px;">Important Security Notice</p>
			<ul style="margin:0; padding-left:20px;">
				<li>This password setup link is valid for 5 minutes for your security.</li>
				<li>If the link expires, simply click "Forgot Password" on the login page to request a new one.</li>
			</ul>
		</div>

		<p style="font-weight:600; color:#284181; margin-bottom:4px;">What You\'ll Get Access To</p>
		<p style="margin-top:0;">Once your account is activated, you\'ll be able to:</p>
		<ul style="padding-left:20px;">
			<li>Connect with fellow MSC alumni</li>
			<li>Update your professional profile</li>
			<li>Discover career and networking opportunities</li>
			<li>Stay informed about alumni events and announcements</li>
			<li>Access exclusive alumni resources and community updates</li>
		</ul>

		<p>We\'re excited to have you as part of our growing alumni family and look forward to staying connected.</p>
		<p>Welcome aboard!</p>
		<p style="margin-top:24px;">Best Regards,<br><strong>MSC Alumni Team</strong></p>
	';
	return msc_alumni_email_wrapper( $body );
}

/**
 * Rejection email — polite, no specific reason exposed (avoids liability/argument).
 */
function msc_alumni_get_rejection_email_html( $first_name ) {
	$body = '
		<h2 style="color:#284181; margin-top:0;">Update on your Alumni Registration</h2>
		<p>Hi ' . esc_html( $first_name ) . ',</p>
		<p>Thank you for registering with the MSC Alumni Network and for taking the time to share your details with us.</p>
		<p>After carefully reviewing your application, we are <strong>unable to approve your registration at this time</strong>. This usually happens when some of the information provided could not be verified against our records, or when a few required details were incomplete.</p>
		<p>If you believe this was a mistake, or you can share additional details that would help confirm your association with MSC, simply reply to this email and our team will be happy to take another look.</p>
		<p>We truly appreciate your interest, and we wish you all the very best.</p>
		<p style="margin-top:24px;">Warm regards,<br><strong>The MSC Alumni Team</strong></p>
	';
	return msc_alumni_email_wrapper( $body );
}

/**
 * Registration received — confirmation to the applicant while approval is pending.
 * Sent immediately after a successful registration, before any admin decision.
 */
function msc_alumni_get_registration_received_email_html( $first_name ) {
	$body = '
		<p>Hello ' . esc_html( $first_name ) . ',</p>
		<p>Thanks for reaching out to MSC Alumni Network.</p>
		<p>We would like to inform you, that we\'ve received your registration. Our team of experts will get back to you soon.</p>
		<p>Thank You,</p>
		<p>MSC Alumni Team</p>
	';
	return msc_alumni_email_wrapper( $body );
}

/**
 * In Review — lets the applicant know their registration is actively being
 * looked at (sent when an admin marks the status as In Review).
 */
function msc_alumni_get_in_review_email_html( $first_name ) {
	$body = '
		<h2 style="color:#284181; margin-top:0;">Thanks for registering</h2>
		<p>Hi ' . esc_html( $first_name ) . ',</p>
		<p>Thank you for registering with the MSC Alumni Network. We have received your details and our team is reviewing them.</p>
		<p>You\'ll receive another email as soon as your account is approved, with a link to set your password and sign in.</p>
		<p>No action is needed from you right now.</p>
		<p style="margin-top:24px;">Warm regards,<br><strong>The MSC Alumni Team</strong></p>
	';
	return msc_alumni_email_wrapper( $body );
}

/**
 * Helper — sends an HTML email (sets the Content-Type header wp_mail needs).
 */
function msc_alumni_send_html_email( $to, $subject, $html_body ) {
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	return wp_mail( $to, $subject, $html_body, $headers );
}