<?php
/**
 * File: class-alumni-registration-settings.php
 * Add this file's require_once to functions.php, anywhere ACF is already
 * active by the time it runs (hooked to acf/init below, so order relative
 * to other includes doesn't matter much).
 *
 * Registers the "Alumni Registration Settings" field group entirely in code
 * (an ACF "local field group") — nothing to build by hand in Custom Fields
 * admin UI. It appears as a meta box on the Register page only, with a tab
 * per section (Personal / Contact / Professional Info Fields), and for every
 * field on the public form: a Show toggle, a Required toggle, and an
 * editable Label.
 *
 * register.php reads these values via msc_field_visible() / msc_field_required()
 * / msc_field_label() to decide what to render — see that file's Additional
 * Information section and the per-field wraps throughout.
 *
 * Requires ACF (or ACF PRO) active — the true_false fields render as the
 * toggle switches shown in the reference design when ACF PRO's UI style is on.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every field on the registration form that the admin can toggle, grouped by
 * the tab it belongs to. Key => default label. This single source of truth
 * drives both the ACF field group registration below and the front-end
 * helper functions in register.php.
 */
function msc_registration_field_map() {
	return array(
		'personal' => array(
			'profile_photo' => 'Profile photo',
			'first_name'    => 'First name',
			'last_name'     => 'Last name',
			'gender'        => 'Gender (Optional)',
		),
		'contact'  => array(
			'email'    => 'Email Address',
			'country'  => 'Country',
			'city'     => 'City',
			'mobile'   => 'Mobile Number',
			'linkedin' => 'LinkedIn Profile',
		),
		'professional' => array(
			'current_org'         => 'Current Organization',
			'current_designation' => 'Current Designation',
			'industry'            => 'Industry',
			'years_experience'    => 'Years of Experience',
			'bio'                 => 'Professional Bio',
		),
	);
}

/**
 * Hides the default WordPress Content Editor on the Register page only.
 * The "Content Editor" checkbox under Screen Options (top-right) only
 * remembers a per-user preference — it doesn't actually remove the editor
 * for everyone, so a fresh admin account (or a different browser/profile)
 * sees it again. This removes it at the source, only while editing this
 * one page, so it's gone for every user, permanently.
 */
add_action( 'admin_init', 'msc_hide_editor_on_registration_settings_page' );
function msc_hide_editor_on_registration_settings_page() {
	global $pagenow;

	if ( 'post.php' !== $pagenow || empty( $_GET['post'] ) ) {
		return;
	}

	if ( (int) $_GET['post'] === msc_registration_settings_page_id_for_admin() ) {
		remove_post_type_support( 'page', 'editor' );
	}
}

/**
 * Same page-lookup as msc_registration_settings_page_id() below, but usable
 * from admin_init (before the query for is_page()/get_queried_object_id()
 * would be available).
 */
function msc_registration_settings_page_id_for_admin() {
	$register_page = get_page_by_path( 'register' );
	return $register_page ? $register_page->ID : 192;
}

/**
 * Registers the field group on ACF init, using the map above to generate
 * three Show/Required/Label rows per field, per tab.
 */
add_action( 'acf/init', 'msc_register_registration_settings_field_group' );
function msc_register_registration_settings_field_group() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$tabs = array(
		'personal'     => 'Personal Info Fields',
		'contact'      => 'Contact Info Fields',
		'professional' => 'Professional Info Fields',
	);

	$field_map = msc_registration_field_map();
	$fields    = array();

	foreach ( $tabs as $tab_key => $tab_label ) {
		$fields[] = array(
			'key'   => 'field_tab_' . $tab_key,
			'label' => $tab_label,
			'name'  => '',
			'type'  => 'tab',
		);

		foreach ( $field_map[ $tab_key ] as $field_key => $default_label ) {
			$fields[] = array(
				'key'           => 'field_show_' . $field_key,
				'label'         => 'Show ' . $default_label . '?',
				'name'          => 'show_' . $field_key,
				'type'          => 'true_false',
				'ui'            => 1,
				'ui_on_text'    => 'Yes',
				'ui_off_text'   => 'No',
				'default_value' => 1,
				'wrapper'       => array( 'width' => '25' ),
			);
			$fields[] = array(
				'key'           => 'field_require_' . $field_key,
				'label'         => 'Required?',
				'name'          => 'require_' . $field_key,
				'type'          => 'true_false',
				'ui'            => 1,
				'ui_on_text'    => 'Yes',
				'ui_off_text'   => 'No',
				'default_value' => 0,
				'wrapper'       => array( 'width' => '25' ),
			);
			$fields[] = array(
				'key'           => 'field_label_' . $field_key,
				'label'         => $default_label . ' Label',
				'name'          => 'label_' . $field_key,
				'type'          => 'text',
				'default_value' => $default_label,
				'placeholder'   => $default_label,
				'wrapper'       => array( 'width' => '50' ),
			);
		}
	}

	// Match the Register page by slug, falling back to the ID seen during
	// development (192) if a page at that slug isn't found for some reason —
	// keeps this working across environments without hardcoding an ID.
	$register_page    = get_page_by_path( 'register' );
	$register_page_id = $register_page ? $register_page->ID : 192;

	acf_add_local_field_group( array(
		'key'      => 'group_alumni_registration_settings',
		'title'    => 'Alumni Registration Settings',
		'fields'   => $fields,
		'location' => array(
			array(
				array(
					'param'    => 'page',
					'operator' => '==',
					'value'    => $register_page_id,
				),
			),
		),
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'position'              => 'normal',
	) );
}

// ============================================================
// FRONT-END HELPERS — used throughout register.php
// ============================================================

/**
 * Should this field be shown on the registration form?
 * Defaults to true (visible) if ACF isn't active or nothing's been saved yet,
 * so the form works normally before an admin ever touches this settings screen.
 *
 * @param string $field_key e.g. 'first_name'.
 * @return bool
 */
function msc_field_visible( $field_key ) {
	if ( ! function_exists( 'get_field' ) ) {
		return true;
	}
	$value = get_field( 'show_' . $field_key, msc_registration_settings_page_id() );
	return null === $value ? true : (bool) $value;
}

/**
 * Should this field be required?
 * Defaults to false (optional) so nothing suddenly becomes mandatory before
 * an admin explicitly turns it on.
 *
 * @param string $field_key e.g. 'first_name'.
 * @return bool
 */
function msc_field_required( $field_key ) {
	if ( ! msc_field_visible( $field_key ) ) {
		return false; // a hidden field can never be required
	}
	if ( ! function_exists( 'get_field' ) ) {
		return false;
	}
	$value = get_field( 'require_' . $field_key, msc_registration_settings_page_id() );
	return (bool) $value;
}

/**
 * The label to display for this field — the admin's custom text if they've
 * set one, otherwise the built-in default.
 *
 * @param string $field_key     e.g. 'first_name'.
 * @param string $default_label Fallback text.
 * @return string
 */
function msc_field_label( $field_key, $default_label ) {
	if ( function_exists( 'get_field' ) ) {
		$value = get_field( 'label_' . $field_key, msc_registration_settings_page_id() );
		if ( ! empty( $value ) ) {
			return $value;
		}
	}
	return $default_label;
}

/**
 * Should this whole section (Personal / Contact / Professional) render at
 * all? True if at least one field in it is visible — so turning every
 * field in a section off also removes that section's heading, instead of
 * leaving an empty "Current Professional Information" block behind.
 *
 * @param string $tab_key 'personal' | 'contact' | 'professional'.
 * @return bool
 */
function msc_registration_section_visible( $tab_key ) {
	$field_map = msc_registration_field_map();
	if ( empty( $field_map[ $tab_key ] ) ) {
		return false;
	}
	foreach ( array_keys( $field_map[ $tab_key ] ) as $field_key ) {
		if ( msc_field_visible( $field_key ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The Register page's post ID, cached for the request.
 *
 * @return int
 */
function msc_registration_settings_page_id() {
	static $page_id = null;
	if ( null === $page_id ) {
		if ( is_page() ) {
			$page_id = get_queried_object_id();
		} else {
			$register_page = get_page_by_path( 'register' );
			$page_id       = $register_page ? $register_page->ID : 0;
		}
	}
	return $page_id;
}