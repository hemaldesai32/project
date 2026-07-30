<?php
/**
 * Header template.
 *
 * @package AlumniPortal
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#ffffff">
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'alumniportal-page' ); ?>>
<?php wp_body_open(); ?>
	<!-- ============ HEADER START ============ -->
	<header class="alumni-header">
		<div class="custom-container">
			<div class="alumni-header-box">
				<div class="alumni-header-left">
					<div class="alumni-logo-box">
						<a href="<?php echo esc_url( alumniportal_logo_url() ); ?>" title="<?php bloginfo( 'name' ); ?>" target="_self">
							<?php alumniportal_logo( 'alumniportal_header_logo' ); ?>
						</a>
					</div>
					<div class="alumni-header-divider"></div>
					<nav class="alumni-nav">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'primary',
								'container'      => false,
								'menu_class'     => 'alumni-menu',
								'depth'          => 2,
								'fallback_cb'    => false,
							)
						);
						?>
					</nav>
				</div>
				<?php
				$alumni_login_text = get_theme_mod( 'alumniportal_login_button_text', 'Alumni login' );
				$alumni_login_url  = get_theme_mod( 'alumniportal_login_button_url', '' );

				if ( is_user_logged_in() && function_exists( 'alumniportal_is_alumni' ) && alumniportal_is_alumni() ) {
					$alumni_login_text = __( 'Logout', 'alumniportal' );
					$alumni_login_url  = wp_logout_url( alumniportal_login_page_url() );
				}
				?>
				<?php if ( $alumni_login_text && $alumni_login_url ) : ?>
					<div class="alumni-header-actions">
						<a href="<?php echo esc_url( $alumni_login_url ); ?>" class="common-btn alumni-btn-outline"><?php echo esc_html( $alumni_login_text ); ?></a>
					</div>
				<?php endif; ?>
				<div class="alumni-menu-toggle">
					<a href="javascript:void(0);" title="Menu" class="menu-btn">
						<span></span>
						<span></span>
						<span></span>
					</a>
				</div>
			</div>
		</div>
	</header>
	<!-- ============ HEADER CLOSE ============ -->
