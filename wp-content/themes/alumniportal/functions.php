<?php
/**
 * Alumni Portal theme functions.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ALUMNIPORTAL_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/alumni-auth.php';
require_once get_template_directory() . '/inc/alumni-user-sync.php';
require_once get_template_directory() . '/inc/notifications.php';
require_once get_template_directory() . '/inc/dashboard.php';
require_once get_template_directory() . '/inc/stories.php';
require_once get_template_directory() . '/inc/story-workflow.php';
require_once get_template_directory() . '/inc/approvals-content.php';
require_once get_template_directory() . '/inc/class-alumni-approval-admin.php';
require_once get_template_directory() . '/inc/class-msc-alumni-list-table.php';
require_once get_template_directory() . '/inc/class-alumni-export-excel.php';
require_once get_template_directory() . '/inc/msc-alumni-email-templates.php';
// Careers + Refer Someone are parked for now — see the file for how to restore.
require_once get_template_directory() . '/inc/temporarily-hidden.php';
require_once get_stylesheet_directory() . '/inc/class-alumni-custom-fields.php';
require_once get_stylesheet_directory() . '/inc/class-alumni-registration-settings.php';
require_once get_template_directory() . '/inc/class-bulk-email-admin.php';
require_once get_template_directory() . '/inc/msc-bulk-email-db-setup.php';


/**
 * Theme supports and menus.
 */
function alumniportal_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

	// The policy links (Terms / Privacy) are customizer settings, not a menu.
	register_nav_menus(
		array(
			'primary' => __( 'Header Menu', 'alumniportal' ),
			'footer'  => __( 'Footer Menu', 'alumniportal' ),
		)
	);
}
add_action( 'after_setup_theme', 'alumniportal_setup' );

/**
 * Preload the primary font weights so Source Sans Pro is available before paint.
 */
function alumniportal_preload_source_sans_pro_fonts() {
	$font_base = get_template_directory_uri() . '/css/fonts/fonts/';
	$fonts     = array(
		'SourceSansPro-Regular.woff2',
		'SourceSansPro-Semibold.woff2',
		'SourceSansPro-Bold.woff2',
	);

	foreach ( $fonts as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( $font_base . $font )
		);
	}
}
add_action( 'wp_head', 'alumniportal_preload_source_sans_pro_fonts', 1 );

/**
 * Styles and scripts, enqueued in the order the original markup expected.
 */
function alumniportal_assets() {
	$uri = get_template_directory_uri();
	$dir = get_template_directory();

	// Third-party CSS. rawgit (the original host for AOS) is offline, so fall back to jsDelivr
	// unless a local copy has been dropped into the theme.
	wp_enqueue_style( 'font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css', array(), '4.7.0' );

	if ( file_exists( $dir . '/css/aos.css' ) ) {
		wp_enqueue_style( 'aos', $uri . '/css/aos.css', array(), filemtime( $dir . '/css/aos.css' ) );
	} else {
		wp_enqueue_style( 'aos', 'https://cdn.jsdelivr.net/npm/aos@2.1.1/dist/aos.css', array(), '2.1.1' );
	}

	// Theme CSS. Version by file mtime so browser caches bust on every edit.
	$stylesheets = array(
		'alumniportal-bootstrap'      => 'css/bootstrap.min.css',
		'alumniportal-owl-carousel'   => 'css/owl.carousel.min.css',
		'alumniportal-variables'      => 'css/variables.css',
		'alumniportal-fonts'          => 'css/fonts.css',
		'alumniportal-main'           => 'css/alumiportal-css.css',
		'alumniportal-media'          => 'css/alumniportal-media.css',
	);
	foreach ( $stylesheets as $handle => $path ) {
		if ( file_exists( $dir . '/' . $path ) ) {
			wp_enqueue_style( $handle, $uri . '/' . $path, array(), filemtime( $dir . '/' . $path ) );
		}
	}

	// Title colour and post-content styling for pages with no hero behind them.
	if ( alumniportal_is_inner_page() && file_exists( $dir . '/css/alumni-inner-page.css' ) ) {
		wp_enqueue_style( 'alumniportal-inner-page', $uri . '/css/alumni-inner-page.css', array( 'alumniportal-main' ), filemtime( $dir . '/css/alumni-inner-page.css' ) );
	}

	// Messages on the auth screens, loaded only where they can appear.
	if ( alumniportal_is_auth_page() && file_exists( $dir . '/css/alumni-auth-notice.css' ) ) {
		wp_enqueue_style( 'alumniportal-auth-notice', $uri . '/css/alumni-auth-notice.css', array(), filemtime( $dir . '/css/alumni-auth-notice.css' ) );
	}

	// Show / hide password toggle, only on the auth screens.
	if ( alumniportal_is_auth_page() && file_exists( $dir . '/js/alumni-auth-toggle.js' ) ) {
		wp_enqueue_script( 'alumniportal-auth-toggle', $uri . '/js/alumni-auth-toggle.js', array(), filemtime( $dir . '/js/alumni-auth-toggle.js' ), true );
	}

	// Inline (non-native) validation for the sign-in form.
	if ( alumniportal_is_auth_page() && file_exists( $dir . '/js/alumni-login-validate.js' ) ) {
		wp_enqueue_script( 'alumniportal-login-validate', $uri . '/js/alumni-login-validate.js', array(), filemtime( $dir . '/js/alumni-login-validate.js' ), true );
	}

	// The same for both forgot-password steps, on that page only.
	if ( is_page( 'forgot-password' ) && file_exists( $dir . '/js/alumni-forgot-validate.js' ) ) {
		wp_enqueue_script( 'alumniportal-forgot-validate', $uri . '/js/alumni-forgot-validate.js', array(), filemtime( $dir . '/js/alumni-forgot-validate.js' ), true );
	}

	// Alumni dashboard styles, only on that page.
	if ( is_page( 'alumni-dashboard' ) && file_exists( $dir . '/css/alumni-dashboard.css' ) ) {
		wp_enqueue_style( 'alumniportal-dashboard', $uri . '/css/alumni-dashboard.css', array(), filemtime( $dir . '/css/alumni-dashboard.css' ) );
	}
	if ( is_page( 'alumni-dashboard' ) && file_exists( $dir . '/js/alumni-dashboard.js' ) ) {
		// wp_enqueue_media() loads the WordPress media-library modal used by the
		// Edit Profile photo picker; the dashboard script depends on media-editor
		// so wp.media is guaranteed to be ready before it runs.
		wp_enqueue_media();
		wp_enqueue_script( 'alumniportal-dashboard', $uri . '/js/alumni-dashboard.js', array( 'jquery', 'media-editor' ), filemtime( $dir . '/js/alumni-dashboard.js' ), true );
	}

	// Country / dial-code / city population for the registration form, that page only.
	if ( is_page( 'register' ) && file_exists( $dir . '/js/country-city-mobile.js' ) ) {
		wp_enqueue_script( 'alumniportal-country-city', $uri . '/js/country-city-mobile.js', array(), filemtime( $dir . '/js/country-city-mobile.js' ), true );
	}

	// The theme header stylesheet, so WordPress tooling can find the theme.
	wp_enqueue_style( 'alumniportal-style', get_stylesheet_uri(), array(), ALUMNIPORTAL_VERSION );

	// JS.
	wp_enqueue_script( 'jquery' );

	// msc-custom.js no longer calls owl carousel, mCustomScrollbar or counterUp,
	// so those plugins are not loaded. Add one back here if a page starts using it.
	$scripts = array(
		'alumniportal-bootstrap'     => 'js/bootstrap.min.js',
		'alumniportal-smooth-scroll' => 'js/alumni-smooth-scroll.js',
		'alumniportal-custom'        => 'js/msc-custom.js',
		
		
	);
	foreach ( $scripts as $handle => $path ) {
		if ( file_exists( $dir . '/' . $path ) ) {
			wp_enqueue_script( $handle, $uri . '/' . $path, array( 'jquery' ), filemtime( $dir . '/' . $path ), true );
		}
	}

	// WordPress ships jQuery in noConflict mode, so the global $ does not exist.
	// msc-custom.js was written for a plain HTML page and calls $() directly, so
	// alias it back rather than rewriting the file.
	if ( wp_script_is( 'alumniportal-custom', 'enqueued' ) ) {
		wp_add_inline_script( 'alumniportal-custom', 'window.$ = window.jQuery;', 'before' );
	}

	if ( file_exists( $dir . '/js/aos.js' ) ) {
		wp_enqueue_script( 'aos', $uri . '/js/aos.js', array(), filemtime( $dir . '/js/aos.js' ), true );
	} else {
		wp_enqueue_script( 'aos', 'https://cdn.jsdelivr.net/npm/aos@2.1.1/dist/aos.js', array(), '2.1.1', true );
	}
	wp_add_inline_script( 'aos', 'AOS.init({ duration: 1000, once: true });' );
}
add_action( 'wp_enqueue_scripts', 'alumniportal_assets' );

/**
 * Is this one of the auth screens (login, forgot password)?
 *
 * These templates are standalone — they print their own <head> and carry no site
 * header or footer — so they need no extra body class beyond the one they set.
 *
 * @return bool
 */
function alumniportal_is_auth_page() {
	return is_page( array( 'alumni-login', 'forgot-password' ) );
}

/**
 * Is this a page that uses header.php but has no hero banner behind it?
 *
 * .title-box is styled for the front page's dark hero, so its heading is white.
 * Templates that open straight into white content — announcements, single
 * posts, plain pages, 404 — need that recoloured, and need the_content()
 * styled, which nothing does by default.
 *
 * The front page and the registration templates draw their own banner, so they
 * are excluded; the login, forgot-password and dashboard screens never load
 * header.php at all.
 *
 * @return bool
 */
function alumniportal_is_inner_page() {
	if ( is_front_page() || is_admin() ) {
		return false;
	}

	$banner_templates = array(
		'register.php',
		'register-validate.php',
		'register-old.php',
		'page-alumni-dashboard.php',
	);

	return ! is_page_template( $banner_templates );
}

/**
 * Flag those pages so the stylesheet can reach them.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function alumniportal_inner_page_body_class( $classes ) {
	if ( alumniportal_is_inner_page() ) {
		$classes[] = 'alumniportal-no-hero';
	}

	return $classes;
}
add_filter( 'body_class', 'alumniportal_inner_page_body_class' );

/**
 * Path helper for images that still live in the theme rather than the media library.
 *
 * @param string $file File name inside images/.
 * @return string
 */
function alumniportal_image( $file ) {
	return get_template_directory_uri() . '/images/' . ltrim( $file, '/' );
}

/**
 * URL of an alumni's profile-photo attachment at a given size.
 *
 * Used by the admin Alumni Registrations list/detail screens and anywhere a stored
 * profile_photo_id needs rendering. Returns '' when the id is empty, the attachment
 * is gone, or it isn't an image, so callers can fall back to their own placeholder.
 *
 * @param int    $attachment_id Profile photo attachment ID.
 * @param string $size          Registered image size (e.g. 'thumbnail', 'medium'). Default 'thumbnail'.
 * @return string Image URL, or '' when there is none.
 */
function alumniportal_avatar_url( $attachment_id, $size = 'thumbnail' ) {
	$attachment_id = (int) $attachment_id;

	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		return '';
	}

	$url = wp_get_attachment_image_url( $attachment_id, $size );

	return $url ? $url : '';
}

/**
 * The profile-photo attachment an alumni has saved, if any.
 *
 * Cached per request because the Users list asks once per row.
 *
 * @param int $user_id User ID.
 * @return int Attachment ID, or 0.
 */
function alumniportal_user_photo_id( $user_id ) {
	static $cache = array();

	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return 0;
	}

	if ( isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}

	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$cache[ $user_id ] = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT profile_photo_id FROM {$table} WHERE user_id = %d AND profile_photo_id > 0 ORDER BY id DESC LIMIT 1",
			$user_id
		)
	);

	return $cache[ $user_id ];
}

/**
 * Which user an avatar is being asked for.
 *
 * get_avatar() accepts an ID, a WP_User, a WP_Post, a WP_Comment or an email,
 * so each shape has to be unpicked before the photo can be looked up.
 *
 * @param mixed $id_or_email Whatever was handed to get_avatar().
 * @return int User ID, or 0 when it does not resolve to one.
 */
function alumniportal_avatar_user_id( $id_or_email ) {
	if ( is_numeric( $id_or_email ) ) {
		return (int) $id_or_email;
	}

	if ( $id_or_email instanceof WP_User ) {
		return (int) $id_or_email->ID;
	}

	if ( $id_or_email instanceof WP_Post ) {
		return (int) $id_or_email->post_author;
	}

	if ( $id_or_email instanceof WP_Comment ) {
		if ( ! empty( $id_or_email->user_id ) ) {
			return (int) $id_or_email->user_id;
		}
		$id_or_email = ! empty( $id_or_email->comment_author_email ) ? $id_or_email->comment_author_email : '';
	}

	if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );

		return $user ? (int) $user->ID : 0;
	}

	return 0;
}

/**
 * Show an alumni's own profile photo wherever WordPress draws their avatar.
 *
 * Covers the Users list, the admin bar, author boxes and comments in one go,
 * rather than each screen reaching into the profiles table itself. Accounts
 * with no photo fall through untouched, so Gravatar / the default placeholder
 * still applies to them and to everyone who is not an alumni.
 *
 * @param array $args        Avatar arguments.
 * @param mixed $id_or_email Whatever was handed to get_avatar().
 * @return array
 */
function alumniportal_profile_photo_avatar( $args, $id_or_email ) {
	// A caller that explicitly asked for the default avatar means it.
	if ( ! empty( $args['force_default'] ) ) {
		return $args;
	}

	$photo_id = alumniportal_user_photo_id( alumniportal_avatar_user_id( $id_or_email ) );

	if ( ! $photo_id ) {
		return $args;
	}

	$size = isset( $args['size'] ) ? (int) $args['size'] : 96;
	$url  = alumniportal_avatar_url( $photo_id, $size > 150 ? 'medium' : 'thumbnail' );

	if ( ! $url ) {
		return $args;
	}

	// Setting 'url' short-circuits get_avatar_data(), so nothing downstream
	// goes looking for a Gravatar.
	$args['url']           = $url;
	$args['found_avatar']  = true;

	return $args;
}
add_filter( 'pre_get_avatar_data', 'alumniportal_profile_photo_avatar', 10, 2 );

/**
 * Print an SVG icon that came from an editor-supplied field.
 *
 * wp_kses strips anything that is not part of an SVG, so a pasted <script> cannot
 * survive, but every attribute the design icons actually use is allowed through.
 *
 * @param string $svg Raw SVG markup.
 */
function alumniportal_svg( $svg ) {
	if ( ! $svg ) {
		return;
	}

	$common = array(
		'fill'             => true,
		'stroke'           => true,
		'stroke-width'     => true,
		'stroke-linecap'   => true,
		'stroke-linejoin'  => true,
		'clip-path'        => true,
		'clip-rule'        => true,
		'fill-rule'        => true,
		'transform'        => true,
		'opacity'          => true,
		'class'            => true,
		'id'               => true,
	);

	echo wp_kses(
		$svg,
		array(
			'svg'      => array_merge( $common, array( 'xmlns' => true, 'width' => true, 'height' => true, 'viewbox' => true ) ),
			'g'        => $common,
			'path'     => array_merge( $common, array( 'd' => true ) ),
			'circle'   => array_merge( $common, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
			'rect'     => array_merge( $common, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ) ),
			'line'     => array_merge( $common, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
			'polyline' => array_merge( $common, array( 'points' => true ) ),
			'polygon'  => array_merge( $common, array( 'points' => true ) ),
			'defs'     => array(),
			'clippath' => array( 'id' => true ),
		)
	);
}

/**
 * Print a heading, turning the editor's line breaks into <br>.
 *
 * @param string $text Heading text.
 */
function alumniportal_heading( $text ) {
	echo nl2br( esc_html( $text ) );
}

add_action( 'init', function () {
    if ( ! get_role( 'alumni' ) ) {
        add_role( 'alumni', 'Alumni', array( 'read' => true ) );
    }
} );


/**
 * File: msc-alumni-db-setup.php
 * Add this to functions.php (or require_once it from functions.php).
 *
 * Creates a dedicated table wp_msc_alumni_profiles to store all
 * registration data in proper columns instead of scattered usermeta rows.
 * The WordPress user account (wp_users) is still used for login —
 * this table just holds the rich profile data, linked via user_id.
 */

define( 'MSC_ALUMNI_DB_VERSION', '1.2' );

/**
 * Creates/updates the table. Safe to run multiple times — dbDelta()
 * only applies the differences between what exists and what's defined here.
 */
function msc_alumni_create_table() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'msc_alumni_profiles';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		first_name varchar(100) NOT NULL DEFAULT '',
		last_name varchar(100) NOT NULL DEFAULT '',
		gender varchar(20) NOT NULL DEFAULT '',
		email varchar(150) NOT NULL DEFAULT '',
		mobile varchar(30) NOT NULL DEFAULT '',
		country varchar(100) NOT NULL DEFAULT '',
		city varchar(100) NOT NULL DEFAULT '',
		linkedin varchar(255) NOT NULL DEFAULT '',
		employee_id varchar(50) NOT NULL DEFAULT '',
		business_unit varchar(150) NOT NULL DEFAULT '',
		office_location varchar(100) NOT NULL DEFAULT '',
		designation_msc varchar(150) NOT NULL DEFAULT '',
		year_joined varchar(10) NOT NULL DEFAULT '',
		year_left varchar(30) NOT NULL DEFAULT '',
		reporting_manager varchar(150) NOT NULL DEFAULT '',
		current_org varchar(150) NOT NULL DEFAULT '',
		current_designation varchar(150) NOT NULL DEFAULT '',
		industry varchar(100) NOT NULL DEFAULT '',
		years_experience varchar(50) NOT NULL DEFAULT '',
		bio text,
		profile_photo_id bigint(20) unsigned DEFAULT NULL,
		approval_status varchar(20) NOT NULL DEFAULT 'pending',
		trashed tinyint(1) NOT NULL DEFAULT 0,
		registered_date datetime NOT NULL,
		updated_date datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id),
		KEY approval_status (approval_status),
		KEY trashed (trashed)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	update_option( 'msc_alumni_db_version', MSC_ALUMNI_DB_VERSION );
}

// Runs once when the theme is first activated.
add_action( 'after_switch_theme', 'msc_alumni_create_table' );

/**
 * Safety net: if you're adding this code to an ALREADY-ACTIVE theme
 * (so after_switch_theme won't fire again), this checks the stored
 * version on every admin page load and creates the table if it's missing
 * or out of date. Harmless to leave in permanently.
 */
add_action( 'admin_init', 'msc_alumni_maybe_upgrade_db' );
function msc_alumni_maybe_upgrade_db() {
	if ( get_option( 'msc_alumni_db_version' ) !== MSC_ALUMNI_DB_VERSION ) {
		msc_alumni_create_table();
	}
}


/**
 * File: msc-hide-admin-bar-alumni.php
 * Add to functions.php.
 *
 * Hides the WordPress admin toolbar ("Howdy, [Name]" black bar) for anyone
 * with the 'alumni' role. Admins/editors still see it as normal.
 */

add_action( 'after_setup_theme', 'msc_hide_admin_bar_for_alumni' );
function msc_hide_admin_bar_for_alumni() {
	if ( ! is_admin() && current_user_can( 'alumni' ) && ! current_user_can( 'manage_options' ) ) {
		show_admin_bar( false );
	}
}
