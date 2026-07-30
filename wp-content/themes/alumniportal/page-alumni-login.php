<?php
/**
 * Alumni Login page.
 *
 * A standalone screen: no site header or footer, matching the supplied design.
 * The form posts to itself and alumniportal_process_login() (inc/authentication.php)
 * handles it on template_redirect, so anything that reaches this template has
 * either not submitted yet or failed.
 *
 * @package AlumniPortal
 */

// A signed-in alumni belongs on their dashboard. Anyone else — an administrator
// previewing the page — stays put rather than being bounced into wp-admin.
if ( is_user_logged_in() && alumniportal_is_alumni() ) {
	wp_safe_redirect( alumniportal_dashboard_url() );
	exit;
}

$login_image  = get_field( 'login_image' );
$login_signup = get_field( 'login_signup' );
$login_error  = isset( $GLOBALS['alumniportal_login_error'] ) ? $GLOBALS['alumniportal_login_error'] : '';

// The arrow repeats on both buttons.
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

				<h1 class="login-heading"><?php the_field( 'login_heading' ); ?></h1>

				<?php if ( get_field( 'login_intro' ) ) : ?>
					<p class="login-subtext"><?php the_field( 'login_intro' ); ?></p>
				<?php endif; ?>

				<?php if ( isset( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<div class="login-notice" role="status">
						<?php esc_html_e( 'Your password has been set. You can sign in now.', 'alumniportal' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( isset( $_GET['notice'] ) && 'usealumnilogin' === $_GET['notice'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<div class="login-error" role="alert">
						<?php esc_html_e( 'Alumni members sign in here, not through the WordPress admin. Please log in below.', 'alumniportal' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $login_error ) : ?>
					<?php
					// "Under review" is guidance, not a failure, so it gets the amber
					// treatment rather than the red one used for a bad password.
					$is_pending = ! empty( $GLOBALS['alumniportal_login_pending'] );
					?>
					<div class="login-error<?php echo $is_pending ? ' is-pending' : ''; ?>" role="alert">
						<?php echo wp_kses( $login_error, array( 'strong' => array(), 'em' => array(), 'br' => array() ) ); ?>
					</div>
				<?php endif; ?>

				<?php if ( is_user_logged_in() ) : ?>
					<div class="login-notice" role="status">
						<?php
						printf(
							/* translators: %s: user display name. */
							esc_html__( 'You are already signed in as %s.', 'alumniportal' ),
							'<strong>' . esc_html( wp_get_current_user()->display_name ) . '</strong>'
						);
						?>
						<a href="<?php echo esc_url( wp_logout_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Sign out', 'alumniportal' ); ?></a>
					</div>
				<?php endif; ?>

				<form class="login-form" action="<?php echo esc_url( get_permalink() ); ?>" method="POST">
					<?php wp_nonce_field( 'alumniportal_login', 'alumniportal_login_nonce' ); ?>

					<div class="login-input-group">
						<label for="email" class="login-label"><?php esc_html_e( 'Email Address or Username', 'alumniportal' ); ?></label>
						<input
							type="text"
							id="email"
							name="user_login"
							class="login-input"
							placeholder="<?php esc_attr_e( 'your@email.com or username', 'alumniportal' ); ?>"
							value="<?php echo isset( $_POST['user_login'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- redisplayed after a failed sign-in. ?>"
							autocomplete="username">
					</div>

					<div class="login-input-group">
						<label for="password" class="login-label"><?php esc_html_e( 'Password', 'alumniportal' ); ?></label>
						<div class="login-pass-field">
							<input
								type="password"
								id="password"
								name="user_password"
								class="login-input"
								placeholder="••••••••••••"
								autocomplete="current-password">
							<button type="button" class="login-pass-toggle" aria-label="<?php esc_attr_e( 'Show password', 'alumniportal' ); ?>" aria-pressed="false">
								<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
								<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
							</button>
						</div>
					</div>

					<div class="login-forgot-wrap">
						<a href="<?php echo esc_url( alumniportal_forgot_page_url() ); ?>" class="login-forgot-link"><?php esc_html_e( 'Forgot password?', 'alumniportal' ); ?></a>
					</div>

					<button type="submit" class="login-btn login-btn-solid common-btn">
						<?php esc_html_e( 'Sign in', 'alumniportal' ); ?>
						<?php alumniportal_svg( $arrow ); ?>
					</button>

					<?php
					// The signup button always shows; it falls back to the Register
					// page when the ACF Link field is empty.
					$register_page = get_page_by_path( 'register' );
					$signup_url    = ! empty( $login_signup['url'] ) ? $login_signup['url'] : ( $register_page ? get_permalink( $register_page ) : home_url( '/register/' ) );
					$signup_title  = ! empty( $login_signup['title'] ) ? $login_signup['title'] : __( 'Sign up', 'alumniportal' );
					$signup_target = ! empty( $login_signup['target'] ) ? $login_signup['target'] : '_self';
					?>
					<a href="<?php echo esc_url( $signup_url ); ?>" target="<?php echo esc_attr( $signup_target ); ?>" class="login-btn login-btn-outline common-btn">
						<?php echo esc_html( $signup_title ); ?>
						<?php alumniportal_svg( $arrow ); ?>
					</a>
				</form>
			</div>

			<!-- Right Side - Image -->
			<?php if ( $login_image ) : ?>
				<div class="login-right-col">
					<img src="<?php echo esc_url( $login_image['url'] ); ?>" alt="<?php echo esc_attr( $login_image['alt'] ); ?>">
				</div>
			<?php endif; ?>

		</div>
	</div>
	<?php wp_footer(); ?>
</body>

</html>