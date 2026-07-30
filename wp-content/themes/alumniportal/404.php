<?php
/**
 * 404 template.
 *
 * @package AlumniPortal
 */

get_header();
?>
	<section class="alumni-bottom-cta-section common-section">
		<div class="custom-container">
			<div class="alumni-bottom-cta-content" data-aos="zoom-in">
				<div class="title-box">
					<h2><?php esc_html_e( 'Page not found', 'alumniportal' ); ?></h2>
				</div>
				<p><?php esc_html_e( 'The page you are looking for has moved or no longer exists.', 'alumniportal' ); ?></p>
				<div class="alumni-button-row is-center">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="common-btn" title="Back to home">
						<?php esc_html_e( 'Back to home', 'alumniportal' ); ?>
						<svg class="arrow" width="27" height="27" viewBox="0 0 27 27" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path fill-rule="evenodd" clip-rule="evenodd" d="M5.09846 19.2357C5.45043 19.7384 6.14327 19.8605 6.64594 19.5086L19.0113 10.8502L17.567 19.0408C17.4605 19.6452 17.864 20.2215 18.4684 20.3281C19.0727 20.4346 19.6489 20.0311 19.7556 19.4268L21.6656 8.59436C21.7721 7.99011 21.3686 7.41383 20.7644 7.3072L9.93194 5.39723C9.32761 5.29065 8.75133 5.69417 8.64478 6.29851C8.5382 6.90284 8.94172 7.47912 9.54606 7.58567L17.7367 9.0299L5.37132 17.6882C4.86865 18.0402 4.74649 18.733 5.09846 19.2357Z"></path>
						</svg>
					</a>
				</div>
			</div>
		</div>
	</section>
<?php
get_footer();
