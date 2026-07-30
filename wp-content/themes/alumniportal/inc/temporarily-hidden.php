<?php
/**
 * File: temporarily-hidden.php
 * Required from functions.php.
 *
 * Ways in that are switched off for now. Nothing is deleted — the post types,
 * the submission handlers, the admin screens and the dashboard sections all
 * stay exactly as they were, so turning one back on is a one-line change.
 *
 * Two separate lists, because the two are not the same decision:
 *
 *   - alumniportal_hidden_dashboard_sections() — off the alumni dashboard menu.
 *     Careers and Events are here: the overview boxes on the dashboard still
 *     show them, there is just no menu item leading to a full section yet.
 *   - alumniportal_hidden_admin_menus() — off the wp-admin sidebar. Careers is
 *     NOT here: an administrator still needs it to publish the openings those
 *     dashboard boxes display.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sections kept off the alumni dashboard menu.
 *
 * @return string[]
 */
function alumniportal_hidden_dashboard_sections() {
	return array( 'careers', 'events', 'refer' );
}

/**
 * Features kept off the wp-admin sidebar.
 *
 * @return string[]
 */
function alumniportal_hidden_admin_menus() {
	return array( 'refer' );
}

/**
 * Is this section off the alumni dashboard menu?
 *
 * @param string $key Dashboard section key.
 * @return bool
 */
function alumniportal_section_hidden( $key ) {
	return in_array( $key, alumniportal_hidden_dashboard_sections(), true );
}

/**
 * Drop the parked sections from the alumni dashboard menu.
 *
 * @param array $nav Section key => label.
 * @return array
 */
function alumniportal_hide_dashboard_nav( $nav ) {
	foreach ( alumniportal_hidden_dashboard_sections() as $key ) {
		unset( $nav[ $key ] );
	}

	return $nav;
}
add_filter( 'alumniportal_dashboard_nav', 'alumniportal_hide_dashboard_nav' );

/**
 * Take the matching admin menus out of wp-admin.
 *
 * remove_menu_page() rather than show_in_menu => false, because Careers is
 * registered by the Custom Post Type UI plugin — this leaves that plugin's
 * saved config untouched, so nothing has to be re-entered later.
 */
function alumniportal_hide_admin_menus() {
	$menus = array(
		'careers' => 'edit.php?post_type=alumni_career',
		'refer'   => 'edit.php?post_type=alumni_referral',
		'events'  => 'edit.php?post_type=alumni_event',
	);

	foreach ( alumniportal_hidden_admin_menus() as $key ) {
		if ( isset( $menus[ $key ] ) ) {
			remove_menu_page( $menus[ $key ] );
		}
	}
}
add_action( 'admin_menu', 'alumniportal_hide_admin_menus', 999 );
