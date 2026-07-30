<?php
/**
 * Alumni auth: custom login + forgot-password screens.
 *
 * Self-contained support for page-alumni-login.php and page-forgot-password.php.
 * It reads approval state from the `approval_status` user meta that the colleague's
 * registration/approval system (register.php + class-alumni-approval-admin.php)
 * maintains, so there is a single source of truth and no second approval store.
 *
 * This replaces an older, now-removed authentication/password-reset include set.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Password set / reset links expire after 5 minutes.
 *
 * Applies to the activation link in the approval email and the forgot-password
 * link alike (both use WordPress reset keys). After 5 minutes the link shows
 * "expired or already used" and the user must request a new one.
 */
add_filter( 'password_reset_expiration', 'alumniportal_reset_link_expiration' );
function alumniportal_reset_link_expiration() {
	return 5 * MINUTE_IN_SECONDS;
}

if ( ! function_exists( 'alumniportal_approval_status' ) ) {
	/**
	 * An alumni's approval status.
	 *
	 * Read straight from the wp_msc_alumni_profiles table, which is the source of
	 * truth the Alumni Registrations screen writes on every approve / reject
	 * (single or bulk). Reading it here means login gating can never disagree with
	 * what the admin sees, regardless of which approval path was used. Falls back
	 * to user meta for accounts that have no profile row.
	 *
	 * Returns 'approved', 'pending', 'rejected', or ''.
	 *
	 * @param int|WP_User $user User or ID.
	 * @return string
	 */
	function alumniportal_approval_status( $user ) {
		$user = is_numeric( $user ) ? get_userdata( $user ) : $user;

		if ( ! $user instanceof WP_User ) {
			return '';
		}

		global $wpdb;
		$table  = $wpdb->prefix . 'msc_alumni_profiles';
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT approval_status FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT 1", $user->ID ) );

		if ( $status ) {
			return (string) $status;
		}

		return (string) get_user_meta( $user->ID, 'approval_status', true );
	}
}

if ( ! function_exists( 'alumniportal_mail' ) ) {
	/**
	 * Send a branded HTML email.
	 *
	 * The body is the inner content only (headings, paragraphs, a button); this
	 * drops it into the shared navy-header / footer shell so every message the
	 * theme sends looks like the approval email. Delegates delivery to the
	 * colleague's HTML sender when present, otherwise to core wp_mail.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject line.
	 * @param string $body    Inner HTML body (without the wrapper).
	 * @return bool
	 */
	function alumniportal_mail( $to, $subject, $body ) {
		if ( function_exists( 'msc_alumni_email_wrapper' ) ) {
			$body = msc_alumni_email_wrapper( $body );
		}

		if ( function_exists( 'msc_alumni_send_html_email' ) ) {
			return msc_alumni_send_html_email( $to, $subject, $body );
		}

		return wp_mail( $to, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
}

/**
 * Brand the "Password Changed" notice WordPress sends the administrator.
 *
 * Core builds this as plain text; the filter lets us swap in the same HTML shell
 * as every other email. The subject keeps its "%s" placeholder — core runs
 * sprintf() on it after this filter.
 *
 * @param array   $email    to / subject / message / headers.
 * @param WP_User $user     The user whose password changed.
 * @param string  $blogname Site name.
 * @return array
 */
function alumniportal_brand_admin_password_change_email( $email, $user, $blogname ) {
	$heading = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( 'Password changed' ) : '';

	$body = $heading . sprintf(
		'<p>The password was just changed for the following account:</p>
		<p><strong>Username:</strong> %1$s<br>
		<strong>Email:</strong> %2$s</p>
		<p style="font-size:13px; color:#9a9a9a;">This is an automatic security notice. If the change was expected, no action is needed.</p>',
		esc_html( $user->user_login ),
		esc_html( $user->user_email )
	);

	$email['message'] = function_exists( 'msc_alumni_email_wrapper' ) ? msc_alumni_email_wrapper( $body ) : $body;
	$email['headers'] = array( 'Content-Type: text/html; charset=UTF-8' );

	return $email;
}
add_filter( 'wp_password_change_notification_email', 'alumniportal_brand_admin_password_change_email', 10, 3 );

/**
 * Brand the "your password was changed" confirmation sent to the user.
 *
 * The ###TOKENS### are replaced by WordPress after this filter, so they are left
 * in place inside the HTML.
 *
 * @param array $email    to / subject / message / headers.
 * @param array $user     New user data.
 * @param array $userdata Existing user data.
 * @return array
 */
function alumniportal_brand_user_password_change_email( $email, $user, $userdata ) {
	$heading = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( 'Your password was changed' ) : '';

	$body = $heading .
		'<p>Hi ###USERNAME###,</p>
		<p>This is a confirmation that the password for your account on <strong>###SITENAME###</strong> was just changed.</p>
		<p style="font-size:13px; color:#9a9a9a;">If you did not make this change, please contact us at ###ADMIN_EMAIL### right away.</p>';

	$email['message'] = function_exists( 'msc_alumni_email_wrapper' ) ? msc_alumni_email_wrapper( $body ) : $body;
	$email['headers'] = array( 'Content-Type: text/html; charset=UTF-8' );

	return $email;
}
add_filter( 'password_change_email', 'alumniportal_brand_user_password_change_email', 10, 3 );

/* -------------------------------------------------------------------------
 * URL helpers used by the templates.
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'alumniportal_login_page_url' ) ) {
	/**
	 * URL of the Alumni Login page.
	 *
	 * @param array $args Optional query args.
	 * @return string
	 */
	function alumniportal_login_page_url( $args = array() ) {
		$page = get_page_by_path( 'alumni-login' );
		$url  = $page ? get_permalink( $page ) : wp_login_url();

		return $args ? add_query_arg( $args, $url ) : $url;
	}
}

if ( ! function_exists( 'alumniportal_forgot_page_url' ) ) {
	/**
	 * URL of the forgot-password page.
	 *
	 * @param array $args Optional query args.
	 * @return string
	 */
	function alumniportal_forgot_page_url( $args = array() ) {
		$page = get_page_by_path( 'forgot-password' );
		$url  = $page ? get_permalink( $page ) : wp_lostpassword_url();

		return $args ? add_query_arg( $args, $url ) : $url;
	}
}

if ( ! function_exists( 'alumniportal_dashboard_url' ) ) {
	/**
	 * Where an alumni lands once signed in.
	 *
	 * The Alumni Stories screen rather than the WordPress Dashboard, since that is
	 * one of the only three menus they keep and the Dashboard is hidden from them.
	 *
	 * @return string
	 */
	function alumniportal_dashboard_url() {
		if ( function_exists( 'alumniportal_dashboard_page_url' ) ) {
			return alumniportal_dashboard_page_url();
		}

		return home_url( '/alumni-dashboard/' );
	}
}

if ( ! function_exists( 'alumniportal_set_password_url' ) ) {
	/**
	 * Link a user follows to set or reset their password on our own screen.
	 *
	 * @param WP_User $user User.
	 * @return string Empty string if a key could not be made.
	 */
	function alumniportal_set_password_url( $user ) {
		$key = get_password_reset_key( $user );

		if ( is_wp_error( $key ) ) {
			return '';
		}

		return alumniportal_forgot_page_url(
			array(
				'key'   => rawurlencode( $key ),
				'login' => rawurlencode( $user->user_login ),
			)
		);
	}
}

/* -------------------------------------------------------------------------
 * Login gating: only approved alumni may sign in.
 * ---------------------------------------------------------------------- */

/**
 * Stop pending and rejected alumni from signing in.
 *
 * Hooks `authenticate` (priority 30, after WordPress has checked the password),
 * so every route — the custom form, wp-login.php, REST — is gated the same way.
 * Administrators and other roles are never touched.
 *
 * @param null|WP_User|WP_Error $user     User so far, or an error.
 * @param string                $username Submitted username.
 * @param string                $password Submitted password.
 * @return WP_User|WP_Error
 */
function alumniportal_block_unapproved_login( $user, $username, $password ) {
	if ( ! $user instanceof WP_User ) {
		return $user;
	}

	// Only alumni accounts are subject to approval.
	if ( ! in_array( 'alumni', (array) $user->roles, true ) ) {
		return $user;
	}

	$status = alumniportal_approval_status( $user );

	if ( 'rejected' === $status ) {
		return new WP_Error(
			'alumniportal_rejected',
			__( '<strong>Your registration was not approved.</strong> Please contact the alumni team if you think this is a mistake.', 'alumniportal' )
		);
	}

	// Anything that is not an explicit "approved" (pending, or missing) is held back.
	if ( 'approved' !== $status ) {
		return new WP_Error(
			'alumniportal_pending',
			__( '<strong>Your registration is under review.</strong> You will receive an email once an administrator approves your account.', 'alumniportal' )
		);
	}

	return $user;
}
add_filter( 'authenticate', 'alumniportal_block_unapproved_login', 30, 3 );

/**
 * Alumni may only sign in through the Alumni Login page — never wp-login.php.
 *
 * When an alumni submits the WordPress form (i.e. reached via /wp-admin), we stop
 * before a session is created and send them to the Alumni Login page with a notice,
 * so wp-admin stays staff-only. Runs at priority 25 — after the password has been
 * checked (priority 20) but before the approval gate (priority 30) — so every
 * alumni is bounced regardless of approval state and re-checked on our own form.
 *
 * Administrators (even one who also holds the alumni role) pass straight through to
 * the normal WordPress dashboard, and our own front-end form is exempt because it
 * carries alumniportal_login_nonce.
 *
 * @param null|WP_User|WP_Error $user     User so far, or an error.
 * @param string                $username Submitted username.
 * @param string                $password Submitted password.
 * @return null|WP_User|WP_Error
 */
function alumniportal_redirect_alumni_from_wp_login( $user, $username, $password ) {
	// Only a successful authentication is redirected; a wrong password falls
	// through so wp-login.php shows its normal error and never reveals the role.
	if ( ! $user instanceof WP_User ) {
		return $user;
	}

	// Our own Alumni Login form handles alumni sign-in — leave it untouched.
	if ( isset( $_POST['alumniportal_login_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return $user;
	}

	// Act only on the wp-login.php route.
	if ( ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) {
		return $user;
	}

	// Staff/administrators keep the normal WordPress dashboard; only alumni bounce.
	if ( user_can( $user, 'manage_options' ) || ! in_array( 'alumni', (array) $user->roles, true ) ) {
		return $user;
	}

	wp_safe_redirect( alumniportal_login_page_url( array( 'notice' => 'usealumnilogin' ) ) );
	exit;
}
add_filter( 'authenticate', 'alumniportal_redirect_alumni_from_wp_login', 25, 3 );

/**
 * Send alumni to the custom login page after they log out, not wp-login.php.
 *
 * Administrators keep the normal WordPress logout screen so they always have a
 * predictable way back into wp-admin.
 *
 * @param string           $redirect_to Default destination.
 * @param string           $requested   Explicitly requested destination, if any.
 * @param WP_User|null     $user        The user who just logged out.
 * @return string
 */
function alumniportal_logout_redirect( $redirect_to, $requested, $user ) {
	if ( $user instanceof WP_User && ! user_can( $user, 'manage_options' ) && in_array( 'alumni', (array) $user->roles, true ) ) {
		return alumniportal_login_page_url( array( 'loggedout' => 'true' ) );
	}

	return $redirect_to;
}
add_filter( 'logout_redirect', 'alumniportal_logout_redirect', 10, 3 );

/**
 * Trim the wp-admin menu for alumni down to Stories, Events and Profile.
 *
 * Runs late (priority 999) so every other menu — including CPTs registered by
 * plugins — is already in place before we strip it. Administrators are untouched.
 */
function alumniportal_restrict_alumni_admin_menu() {
	$user = wp_get_current_user();

	if ( ! $user->exists() || current_user_can( 'manage_options' ) || ! in_array( 'alumni', (array) $user->roles, true ) ) {
		return;
	}

	$allowed = array(
		'edit.php?post_type=alumni_story',
		'edit.php?post_type=alumni_event',
		'profile.php',
	);

	global $menu;

	if ( empty( $menu ) ) {
		return;
	}

	foreach ( $menu as $item ) {
		$slug = isset( $item[2] ) ? $item[2] : '';

		if ( $slug && ! in_array( $slug, $allowed, true ) ) {
			remove_menu_page( $slug );
		}
	}
}
add_action( 'admin_menu', 'alumniportal_restrict_alumni_admin_menu', 999 );

/**
 * Keep alumni off the WordPress Dashboard page itself.
 *
 * The Dashboard menu is already hidden, but the page still loads if they land on
 * wp-admin/index.php (e.g. straight after login or via the toolbar logo), so send
 * them to their Stories screen instead. AJAX is left alone.
 */
function alumniportal_redirect_alumni_from_dashboard() {
	if ( ! wp_doing_ajax() && is_user_logged_in() && alumniportal_is_alumni() ) {
		wp_safe_redirect( alumniportal_dashboard_url() );
		exit;
	}
}
add_action( 'admin_init', 'alumniportal_redirect_alumni_from_dashboard', 1 );

/* -------------------------------------------------------------------------
 * The custom login form (page-alumni-login.php).
 * ---------------------------------------------------------------------- */

/**
 * Handle the login form on the Alumni Login page.
 *
 * Runs on template_redirect. On failure it stashes an error for the template to
 * print above the form; on success it signs the user in and redirects.
 */
function alumniportal_process_login() {
	if ( ! isset( $_POST['alumniportal_login_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['alumniportal_login_nonce'] ) ), 'alumniportal_login' ) ) {
		$GLOBALS['alumniportal_login_error'] = __( 'Your session expired. Please try again.', 'alumniportal' );
		return;
	}

	// sanitize_text_field already trims the email/username; trim covers stray copy-paste spaces.
	$login = isset( $_POST['user_login'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) ) : '';

	// Passwords are not sanitized (it would alter valid characters), but stray
	// leading/trailing spaces from a copy-paste are trimmed so a correct password
	// with an accidental space still signs in.
	$password = isset( $_POST['user_password'] ) ? trim( (string) wp_unslash( $_POST['user_password'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( ! $login || ! $password ) {
		$GLOBALS['alumniportal_login_error'] = __( 'Please enter your email address and password.', 'alumniportal' );
		return;
	}

	// This one field accepts either a username or an email address.
	$user_obj = get_user_by( 'login', $login );
	if ( ! $user_obj && is_email( $login ) ) {
		$user_obj = get_user_by( 'email', $login );
	}
	if ( $user_obj ) {
		$login = $user_obj->user_login;
	}

	$user = wp_signon(
		array(
			'user_login'    => $login,
			'user_password' => $password,
			'remember'      => ! empty( $_POST['remember'] ),
		),
		is_ssl()
	);

	if ( is_wp_error( $user ) ) {
		$code = $user->get_error_code();

		if ( in_array( $code, array( 'alumniportal_pending', 'alumniportal_rejected' ), true ) ) {
			$GLOBALS['alumniportal_login_error']   = $user->get_error_message();
			$GLOBALS['alumniportal_login_pending'] = ( 'alumniportal_pending' === $code );
		} else {
			$GLOBALS['alumniportal_login_error'] = __( 'Those details do not match an account. Please check and try again.', 'alumniportal' );
		}

		return;
	}

	if ( ! in_array( 'alumni', (array) $user->roles, true ) ) {
		wp_logout();
		$GLOBALS['alumniportal_login_error'] = __( 'Admins should log in from wp-admin.', 'alumniportal' );
		return;
	}

	wp_set_current_user( $user->ID );

	wp_safe_redirect( alumniportal_dashboard_url() );
	exit;
}
add_action( 'template_redirect', 'alumniportal_process_login' );

/* -------------------------------------------------------------------------
 * The forgot-password / set-password flow (page-forgot-password.php).
 * ---------------------------------------------------------------------- */

/**
 * Handle both steps of the flow before anything is printed.
 */
function alumniportal_process_password_reset() {
	if ( ! is_page( 'forgot-password' ) ) {
		return;
	}

	/* ---- Step 1: request a reset link ---- */
	if ( isset( $_POST['alumniportal_forgot_nonce'] ) ) {
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['alumniportal_forgot_nonce'] ) ), 'alumniportal_forgot' ) ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'Your session expired. Please try again.', 'alumniportal' );
			return;
		}

		$email = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'Please enter a valid email address.', 'alumniportal' );
			return;
		}

		$user = get_user_by( 'email', $email );

		// This reset screen is for alumni accounts — show a clear error when the
		// email is not registered to one (per the requested UX).
		if ( ! $user || ! in_array( 'alumni', (array) $user->roles, true ) ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'This email does not match an alumni account.', 'alumniportal' );
			return;
		}

		if ( $user ) {
			$url = alumniportal_set_password_url( $user );

			if ( $url ) {
				$name    = $user->first_name ? $user->first_name : $user->display_name;
				$heading = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( __( 'Reset your password', 'alumniportal' ) ) : '';
				$button  = function_exists( 'msc_alumni_email_button' )
					? msc_alumni_email_button( $url, __( 'Choose a new password', 'alumniportal' ) )
					: '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Choose a new password', 'alumniportal' ) . '</a></p>';

				$body = $heading . sprintf(
					'<p>Hi %1$s,</p>
					<p>We received a request to reset the password for your MSC alumni account.</p>
					%2$s
					<p style="font-size:13px; color:#9a9a9a;">If the button doesn\'t work, copy and paste this link into your browser:<br>
					<a href="%3$s" style="color:#00bfdf;">%3$s</a></p>
					<p>If you did not ask for this, you can ignore this email — your password will not change.</p>',
					esc_html( $name ),
					$button,
					esc_url( $url )
				);

				alumniportal_mail( $user->user_email, __( 'Reset your alumni password', 'alumniportal' ), $body );
			}
		}

		$GLOBALS['alumniportal_forgot_sent'] = true;
		return;
	}

	/* ---- Step 2: set the new password ---- */
	if ( isset( $_POST['alumniportal_reset_nonce'] ) ) {
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['alumniportal_reset_nonce'] ) ), 'alumniportal_reset' ) ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'Your session expired. Please request a new link.', 'alumniportal' );
			return;
		}

		$key   = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$login = isset( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : '';

		$user = check_password_reset_key( $key, $login );

		if ( is_wp_error( $user ) ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'That link has expired or has already been used. Please request a new one.', 'alumniportal' );
			return;
		}

		// Passwords are never sanitized — it would alter valid characters.
		$pass1 = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$pass2 = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! $pass1 || ! $pass2 ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'Please enter your new password twice.', 'alumniportal' );
			return;
		}

		if ( $pass1 !== $pass2 ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'Those passwords do not match.', 'alumniportal' );
			return;
		}

		if ( strlen( $pass1 ) < 8 ) {
			$GLOBALS['alumniportal_forgot_error'] = __( 'Please use a password of at least 8 characters.', 'alumniportal' );
			return;
		}

		reset_password( $user, $pass1 );

		wp_safe_redirect( add_query_arg( 'reset', 'true', alumniportal_login_page_url() ) );
		exit;
	}
}
add_action( 'template_redirect', 'alumniportal_process_password_reset' );

/**
 * Keep everyone off wp-login.php's lost/reset screens and onto ours.
 *
 * The colleague's approval email builds a wp-login.php?action=rp link; this carries
 * its key over to our own set-password screen so nobody sees the WordPress form.
 */
function alumniportal_redirect_wp_login() {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// The default wp-login.php screen is left alone so it shows the normal
	// WordPress form and administrators sign straight into wp-admin. Alumni who
	// submit it are caught by alumniportal_redirect_alumni_from_wp_login() on the
	// `authenticate` filter, which sends them to the Alumni Login page instead.
	// Only the lost/reset-password actions below are diverted to our own screens.
	if ( 'lostpassword' === $action ) {
		wp_safe_redirect( alumniportal_forgot_page_url() );
		exit;
	}

	if ( in_array( $action, array( 'rp', 'resetpass' ), true ) ) {
		$key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : '';   // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$login = isset( $_REQUEST['login'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Without a key WordPress has already moved it into a cookie; let its own
		// screen finish rather than sending a keyless link to ours.
		if ( ! $key || ! $login ) {
			return;
		}

		wp_safe_redirect(
			alumniportal_forgot_page_url(
				array(
					'key'   => rawurlencode( $key ),
					'login' => rawurlencode( $login ),
				)
			)
		);
		exit;
	}
}
add_action( 'login_init', 'alumniportal_redirect_wp_login' );