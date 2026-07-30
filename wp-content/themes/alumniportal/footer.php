<?php
/**
 * Footer template.
 *
 * Logo, copyright, social links and policy links come from
 * Appearance > Customize > Footer Options. The nav comes from Appearance > Menus.
 *
 * @package AlumniPortal
 */

$alumni_socials = array(
	'alumniportal_facebook_url' => array(
		'title' => 'Facebook',
		'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><g><path d="m512 256c0-141.4-114.6-256-256-256s-256 114.6-256 256 114.6 256 256 256c1.5 0 3 0 4.5-.1v-199.2h-55v-64.1h55v-47.2c0-54.7 33.4-84.5 82.2-84.5 23.4 0 43.5 1.7 49.3 2.5v57.2h-33.6c-26.5 0-31.7 12.6-31.7 31.1v40.8h63.5l-8.3 64.1h-55.2v189.5c107-30.7 185.3-129.2 185.3-246.1z"></path></g></svg>',
	),
	'alumniportal_linkedin_url' => array(
		'title' => 'LinkedIn',
		'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><g><path d="m256 0c-141.363281 0-256 114.636719-256 256s114.636719 256 256 256 256-114.636719 256-256-114.636719-256-256-256zm-74.390625 387h-62.347656v-187.574219h62.347656zm-31.171875-213.1875h-.40625c-20.921875 0-34.453125-14.402344-34.453125-32.402344 0-18.40625 13.945313-32.410156 35.273437-32.410156 21.328126 0 34.453126 14.003906 34.859376 32.410156 0 18-13.53125 32.402344-35.273438 32.402344zm255.984375 213.1875h-62.339844v-100.347656c0-25.21875-9.027343-42.417969-31.585937-42.417969-17.222656 0-27.480469 11.601563-31.988282 22.800781-1.648437 4.007813-2.050781 9.609375-2.050781 15.214844v104.75h-62.34375s.816407-169.976562 0-187.574219h62.34375v26.558594c8.285157-12.78125 23.109375-30.960937 56.1875-30.960937 41.019531 0 71.777344 26.808593 71.777344 84.421874zm0 0"></path></g></svg>',
	),
	'alumniportal_twitter_url'  => array(
		'title' => 'Twitter',
		'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><g transform="translate(4.681712062256807 4.681712062256807) scale(2.73 2.73)"><polygon points="24.89,23.01 57.79,66.99 65.24,66.99 32.34,23.01 "/><path d="M 45 0 L 45 0 C 20.147 0 0 20.147 0 45 v 0 c 0 24.853 20.147 45 45 45 h 0 c 24.853 0 45 -20.147 45 -45 v 0 C 90 20.147 69.853 0 45 0 z M 56.032 70.504 L 41.054 50.477 L 22.516 70.504 h -4.765 L 38.925 47.63 L 17.884 19.496 h 16.217 L 47.895 37.94 l 17.072 -18.444 h 4.765 L 50.024 40.788 l 22.225 29.716 H 56.032 z"/></g></svg>',
	),
	'alumniportal_youtube_url'  => array(
		'title' => 'Youtube',
		'svg'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><g><path d="m224.113281 303.960938 83.273438-47.960938-83.273438-47.960938zm0 0"></path><path d="m256 0c-141.363281 0-256 114.636719-256 256s114.636719 256 256 256 256-114.636719 256-256-114.636719-256-256-256zm159.960938 256.261719s0 51.917969-6.585938 76.953125c-3.691406 13.703125-14.496094 24.507812-28.199219 28.195312-25.035156 6.589844-125.175781 6.589844-125.175781 6.589844s-99.878906 0-125.175781-6.851562c-13.703125-3.6875-24.507813-14.496094-28.199219-28.199219-6.589844-24.769531-6.589844-76.949219-6.589844-76.949219s0-51.914062 6.589844-76.949219c3.6875-13.703125 14.757812-24.773437 28.199219-28.460937 25.035156-6.589844 125.175781-6.589844 125.175781-6.589844s100.140625 0 125.175781 6.851562c13.703125 3.6875 24.507813 14.496094 28.199219 28.199219 6.851562 25.035157 6.585938 77.210938 6.585938 77.210938zm0 0"></path></g></svg>',
	),
);

$alumni_terms_url    = get_theme_mod( 'alumniportal_terms_url', '' );
$alumni_terms_text   = get_theme_mod( 'alumniportal_terms_text', 'Terms of use' );
$alumni_privacy_url  = get_theme_mod( 'alumniportal_privacy_url', '' );
$alumni_privacy_text = get_theme_mod( 'alumniportal_privacy_text', 'Privacy policy' );
$alumni_has_terms    = $alumni_terms_url && $alumni_terms_text;
$alumni_has_privacy  = $alumni_privacy_url && $alumni_privacy_text;
?>
	<!-- ============ FOOTER START ============ -->
	<footer class="alumni-footer">
		<div class="custom-container">
			<div class="alumni-footer-top">
				<div class="alumni-footer-logo-desc">
					<a href="<?php echo esc_url( alumniportal_logo_url() ); ?>" title="<?php bloginfo( 'name' ); ?>" target="_self">
						<?php alumniportal_logo( 'alumniportal_footer_logo' ); ?>
					</a>
				</div>
				<div class="alumni-footer-links">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => '',
							'depth'          => 1,
							'fallback_cb'    => false,
						)
					);
					?>
				</div>
			</div>
			<div class="alumni-footer-bottom">
				<?php $alumni_copyright = get_theme_mod( 'alumniportal_footer_copyright', '&copy; ' . gmdate( 'Y' ) . ' MicroSave Consulting (MSC)' ); ?>
				<?php if ( $alumni_copyright ) : ?>
					<div class="alumni-footer-copy">
						<p><?php echo wp_kses_post( $alumni_copyright ); ?></p>
					</div>
				<?php endif; ?>

				<?php
				// Only render the list if at least one social URL is filled in.
				$alumni_active_socials = array_filter(
					$alumni_socials,
					function ( $icon, $setting ) {
						return (bool) get_theme_mod( $setting, '' );
					},
					ARRAY_FILTER_USE_BOTH
				);
				?>
				<?php if ( $alumni_active_socials ) : ?>
					<div class="alumni-footer-social">
						<ul>
							<?php foreach ( $alumni_active_socials as $alumni_setting => $alumni_data ) : ?>
								<li>
									<a href="<?php echo esc_url( get_theme_mod( $alumni_setting, '' ) ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( $alumni_data['title'] ); ?>">
										<?php echo $alumni_data['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted static SVG markup. ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<?php if ( $alumni_has_terms || $alumni_has_privacy ) : ?>
					<div class="alumni-footer-policy">
						<ul>
							
							<?php if ( $alumni_has_privacy ) : ?>
								<li><a target="_blank" href="<?php echo esc_url( $alumni_privacy_url ); ?>" title="<?php echo esc_attr( $alumni_privacy_text ); ?>"><?php echo esc_html( $alumni_privacy_text ); ?></a></li>
							<?php endif; ?>
							
							<?php if ( $alumni_has_terms && $alumni_has_privacy ) : ?>
								<li><span class="divider">|</span></li>
							<?php endif; ?>
							
							<?php if ( $alumni_has_terms ) : ?>
								<li><a target="_blank" href="<?php echo esc_url( $alumni_terms_url ); ?>" title="<?php echo esc_attr( $alumni_terms_text ); ?>"><?php echo esc_html( $alumni_terms_text ); ?></a></li>
							<?php endif; ?>
							
						</ul>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</footer>
	<!-- ============ FOOTER CLOSE ============ -->
	<div class="back-to-top">
		<a href="javascript:void(0);" title="Back To Top">
			<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<polyline points="18 15 12 9 6 15"></polyline>
			</svg>
		</a>
	</div>
	<?php wp_footer(); ?>
</body>

</html>
