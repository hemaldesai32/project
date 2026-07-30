<?php
/**
 * Theme customizer settings.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register header and footer customizer fields.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 * @return void
 */
function alumniportal_customize_register( $wp_customize ) {

	/* -----------------------------------------------------------------
	 * Header Options
	 * -------------------------------------------------------------- */
	$wp_customize->add_section(
		'alumniportal_header_options',
		array(
			'title'       => esc_html__( 'Header Options', 'alumniportal' ),
			'description' => esc_html__( 'Logo and login button in the site header. The navigation itself is managed in Appearance > Menus.', 'alumniportal' ),
			'priority'    => 30,
		)
	);

	$wp_customize->add_setting(
		'alumniportal_header_logo',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'alumniportal_header_logo',
			array(
				'label'       => esc_html__( 'Header Logo', 'alumniportal' ),
				'description' => esc_html__( 'Leave empty to use the built-in MSC logo. Recommended height: 80px.', 'alumniportal' ),
				'section'     => 'alumniportal_header_options',
				'mime_type'   => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'alumniportal_logo_url',
		array(
			'default'           => home_url( '/' ),
			'sanitize_callback' => 'esc_url_raw',
		)
	);

	$wp_customize->add_control(
		'alumniportal_logo_url',
		array(
			'label'       => esc_html__( 'Logo Link URL', 'alumniportal' ),
			'description' => esc_html__( 'Where the MSC logo goes, in the header, the footer and the login screens.', 'alumniportal' ),
			'section'     => 'alumniportal_header_options',
			'type'        => 'url',
		)
	);

	$wp_customize->add_setting(
		'alumniportal_login_button_text',
		array(
			'default'           => 'Alumni login',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);

	$wp_customize->add_control(
		'alumniportal_login_button_text',
		array(
			'label'       => esc_html__( 'Login Button Text', 'alumniportal' ),
			'description' => esc_html__( 'Leave empty to hide the button.', 'alumniportal' ),
			'section'     => 'alumniportal_header_options',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'alumniportal_login_button_url',
		array(
			'default'           => home_url( '/alumni-login/' ),
			'sanitize_callback' => 'esc_url_raw',
		)
	);

	$wp_customize->add_control(
		'alumniportal_login_button_url',
		array(
			'label'   => esc_html__( 'Login Button URL', 'alumniportal' ),
			'section' => 'alumniportal_header_options',
			'type'    => 'url',
		)
	);

	/* -----------------------------------------------------------------
	 * Footer Options
	 * -------------------------------------------------------------- */
	$wp_customize->add_section(
		'alumniportal_footer_options',
		array(
			'title'       => esc_html__( 'Footer Options', 'alumniportal' ),
			'description' => esc_html__( 'Logo, copyright, social links and policy links. The footer navigation is managed in Appearance > Menus.', 'alumniportal' ),
			'priority'    => 31,
		)
	);

	$wp_customize->add_setting(
		'alumniportal_footer_logo',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'alumniportal_footer_logo',
			array(
				'label'       => esc_html__( 'Footer Logo', 'alumniportal' ),
				'description' => esc_html__( 'Leave empty to use the built-in MSC logo. Recommended height: 80px.', 'alumniportal' ),
				'section'     => 'alumniportal_footer_options',
				'mime_type'   => 'image',
			)
		)
	);

	$text_settings = array(
		'alumniportal_footer_copyright' => array(
			'label'   => esc_html__( 'Copyright Text', 'alumniportal' ),
			'default' => '&copy; ' . gmdate( 'Y' ) . ' MicroSave Consulting (MSC)',
			'type'    => 'text',
		),
		'alumniportal_facebook_url'     => array(
			'label'   => esc_html__( 'Facebook URL', 'alumniportal' ),
			'default' => '',
			'type'    => 'url',
		),
		'alumniportal_twitter_url'      => array(
			'label'   => esc_html__( 'Twitter URL', 'alumniportal' ),
			'default' => '',
			'type'    => 'url',
		),
		'alumniportal_linkedin_url'     => array(
			'label'   => esc_html__( 'LinkedIn URL', 'alumniportal' ),
			'default' => '',
			'type'    => 'url',
		),
		'alumniportal_youtube_url'      => array(
			'label'   => esc_html__( 'YouTube URL', 'alumniportal' ),
			'default' => '',
			'type'    => 'url',
		),
		'alumniportal_terms_text'       => array(
			'label'   => esc_html__( 'Terms Link Text', 'alumniportal' ),
			'default' => 'Terms of use',
			'type'    => 'text',
		),
		'alumniportal_terms_url'        => array(
			'label'   => esc_html__( 'Terms Link URL', 'alumniportal' ),
			'default' => '',
			'type'    => 'url',
		),
		'alumniportal_privacy_text'     => array(
			'label'   => esc_html__( 'Privacy Link Text', 'alumniportal' ),
			'default' => 'Privacy policy',
			'type'    => 'text',
		),
		'alumniportal_privacy_url'      => array(
			'label'   => esc_html__( 'Privacy Link URL', 'alumniportal' ),
			'default' => '',
			'type'    => 'url',
		),
	);

	foreach ( $text_settings as $setting_id => $setting ) {
		$sanitize_callback = 'url' === $setting['type'] ? 'esc_url_raw' : 'sanitize_text_field';

		// The copyright carries entities such as &copy;, which sanitize_text_field would keep
		// but wp_kses lets us also allow a link or a line break.
		if ( 'alumniportal_footer_copyright' === $setting_id ) {
			$sanitize_callback = 'alumniportal_sanitize_copyright';
		}

		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => $setting['default'],
				'sanitize_callback' => $sanitize_callback,
			)
		);

		$wp_customize->add_control(
			$setting_id,
			array(
				'label'       => $setting['label'],
				'description' => 'url' === $setting['type'] ? esc_html__( 'Leave empty to hide this link.', 'alumniportal' ) : '',
				'section'     => 'alumniportal_footer_options',
				'type'        => $setting['type'],
			)
		);
	}
}
add_action( 'customize_register', 'alumniportal_customize_register' );

/**
 * Sanitize the copyright line, allowing a link and basic emphasis.
 *
 * @param string $value Copyright content.
 * @return string
 */
function alumniportal_sanitize_copyright( $value ) {
	return wp_kses(
		$value,
		array(
			'a'      => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
			'span'   => array( 'class' => true ),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
		)
	);
}

/**
 * Where the logo links to.
 *
 * @return string
 */
function alumniportal_logo_url() {
	$url = get_theme_mod( 'alumniportal_logo_url', '' );

	return $url ? $url : home_url( '/' );
}

/**
 * Print a logo from the customizer, falling back to the built-in MSC mark.
 *
 * @param string $setting Setting id: alumniportal_header_logo or alumniportal_footer_logo.
 */
function alumniportal_logo( $setting ) {
	$logo_id = (int) get_theme_mod( $setting, 0 );

	if ( $logo_id && wp_get_attachment_image_url( $logo_id, 'full' ) ) {
		echo wp_get_attachment_image(
			$logo_id,
			'full',
			false,
			array(
				'class' => 'alumni-logo-img',
				'alt'   => esc_attr( get_bloginfo( 'name' ) ),
			)
		);
		return;
	}

	get_template_part( 'template-parts/logo' );
}
