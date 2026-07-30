<?php
/**
 * Forgot Password page.
 *
 * Same standalone shell and classes as the login screen. Shows the "choose a new
 * password" form when the URL carries a valid key, otherwise the "email me a link"
 * form. Both are handled in inc/password-reset.php on template_redirect.
 *
 * @package AlumniPortal
 */

$error        = isset( $GLOBALS['alumniportal_forgot_error'] ) ? $GLOBALS['alumniportal_forgot_error'] : '';
$sent         = ! empty( $GLOBALS['alumniportal_forgot_sent'] );
$forgot_image = get_field( 'forgot_image' );

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading the emailed link, not acting on it.
$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
$login = isset( $_GET['login'] ) ? sanitize_text_field( wp_unslash( $_GET['login'] ) ) : '';
// phpcs:enable

// Validate the key before drawing the form, so an expired link says so up front
// rather than after they have typed a new password.
$reset_user = ( $key && $login ) ? check_password_reset_key( $key, $login ) : null;
$show_reset = $reset_user && ! is_wp_error( $reset_user );

if ( $key && $login && ! $show_reset && ! $error ) {
	$error = __( 'That link has expired or has already been used. Please request a new one below.', 'alumniportal' );
}

$arrow = '<svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path></svg>';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#ffffff">
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'alumniportal-login-body' ); ?>>
<?php wp_body_open(); ?>
	<div class="login-wrapper">
		<div class="login-card">

			<!-- Left Side - Form -->
			<div class="login-left-col">
				<div class="login-logo">
					<a href="<?php echo esc_url( alumniportal_logo_url() ); ?>" title="<?php bloginfo( 'name' ); ?>" target="_self">
						<?php alumniportal_logo( 'alumniportal_header_logo' ); ?>
					</a>
				</div>

				<?php if ( $error ) : ?>
					<div class="login-error" role="alert"><?php echo esc_html( $error ); ?></div>
				<?php endif; ?>

				<?php if ( $show_reset ) : ?>

					<h1 class="login-heading"><?php esc_html_e( 'Choose a new password', 'alumniportal' ); ?></h1>
					<p class="login-subtext">
						<?php
						printf(
							/* translators: %s: username. */
							esc_html__( 'Setting a new password for %s.', 'alumniportal' ),
							'<strong>' . esc_html( $reset_user->user_login ) . '</strong>'
						);
						?>
					</p>

					<?php // novalidate: the fields keep required/minlength for assistive tech, but ?>
					<?php // alumni-forgot-validate.js draws the messages instead of the browser tooltip. ?>
					<form class="login-form" action="<?php echo esc_url( get_permalink() ); ?>" method="POST" novalidate>
						<?php wp_nonce_field( 'alumniportal_reset', 'alumniportal_reset_nonce' ); ?>
						<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
						<input type="hidden" name="login" value="<?php echo esc_attr( $login ); ?>">

						<div class="login-input-group">
							<label for="pass1" class="login-label"><?php esc_html_e( 'New password', 'alumniportal' ); ?></label>
							<div class="login-pass-field">
								<input type="password" id="pass1" name="pass1" class="login-input" placeholder="••••••••••••" minlength="8" required autocomplete="new-password">
								<button type="button" class="login-pass-toggle" aria-label="<?php esc_attr_e( 'Show password', 'alumniportal' ); ?>" aria-pressed="false">
									<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
									<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
								</button>
							</div>
						</div>

						<div class="login-input-group">
							<label for="pass2" class="login-label"><?php esc_html_e( 'Confirm new password', 'alumniportal' ); ?></label>
							<div class="login-pass-field">
								<input type="password" id="pass2" name="pass2" class="login-input" placeholder="••••••••••••" minlength="8" required autocomplete="new-password">
								<button type="button" class="login-pass-toggle" aria-label="<?php esc_attr_e( 'Show password', 'alumniportal' ); ?>" aria-pressed="false">
									<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
									<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
								</button>
							</div>
						</div>

						<button type="submit" class="login-btn login-btn-solid common-btn">
							<?php esc_html_e( 'Save password', 'alumniportal' ); ?>
							<?php alumniportal_svg( $arrow ); ?>
						</button>
					</form>

				<?php elseif ( $sent ) : ?>

					<h1 class="login-heading"><?php esc_html_e( 'Check your email', 'alumniportal' ); ?></h1>
					<p class="login-subtext">
						<?php esc_html_e( 'If that email address matches an alumni account, we have sent a link to set a new password. The link can only be used once.', 'alumniportal' ); ?>
					</p>

					<a href="<?php echo esc_url( alumniportal_login_page_url() ); ?>" class="login-btn login-btn-outline common-btn">
						<?php esc_html_e( 'Back to sign in', 'alumniportal' ); ?>
						<?php alumniportal_svg( $arrow ); ?>
					</a>

				<?php else : ?>

					<h1 class="login-heading"><?php esc_html_e( 'Forgot your password?', 'alumniportal' ); ?></h1>
					<p class="login-subtext">
						<?php esc_html_e( 'Enter the email address you registered with and we will send you a link to set a new password.', 'alumniportal' ); ?>
					</p>

					<form class="login-form" action="<?php echo esc_url( get_permalink() ); ?>" method="POST" novalidate>
						<?php wp_nonce_field( 'alumniportal_forgot', 'alumniportal_forgot_nonce' ); ?>

						<div class="login-input-group">
							<label for="user_email" class="login-label"><?php esc_html_e( 'Email Address', 'alumniportal' ); ?></label>
							<input type="email" id="user_email" name="user_email" class="login-input" placeholder="your@email.com" required autocomplete="email">
						</div>

						<button type="submit" class="login-btn login-btn-solid common-btn">
							<?php esc_html_e( 'Send reset link', 'alumniportal' ); ?>
							<?php alumniportal_svg( $arrow ); ?>
						</button>

						<a href="<?php echo esc_url( alumniportal_login_page_url() ); ?>" class="login-btn login-btn-outline common-btn">
							<?php esc_html_e( 'Back to sign in', 'alumniportal' ); ?>
							<?php alumniportal_svg( $arrow ); ?>
						</a>
					</form>

				<?php endif; ?>
			</div>

			<!-- Right Side - Image -->
			<?php if ( $forgot_image ) : ?>
				<div class="login-right-col">
					<img src="<?php echo esc_url( $forgot_image['url'] ); ?>" alt="<?php echo esc_attr( $forgot_image['alt'] ); ?>">
				</div>
			<?php endif; ?>

		</div>
	</div>
	<?php wp_footer(); ?>
</body>

</html>
