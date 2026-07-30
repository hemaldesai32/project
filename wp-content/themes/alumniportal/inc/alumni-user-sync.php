<?php
/**
 * File: alumni-user-sync.php
 * Required from functions.php.
 *
 * Keeps wp_msc_alumni_profiles in step with the WordPress user list.
 *
 * The front-end registration form and the admin "Add New Alumni" screen both
 * write their own profile row, so those two paths were always covered. An
 * account created straight from Users -> Add New (or given the alumni role
 * afterwards, or created by an importer / WP-CLI) never touched that table, so
 * the alumni existed as a login but was invisible on the Alumni Registrations
 * screen. This file closes that gap: whenever an account ends up with the
 * alumni role, a matching profile row is created if one is missing.
 *
 * Why the work is deferred to 'shutdown' instead of running inside
 * 'user_register': the theme's own flows call wp_insert_user() FIRST and insert
 * their fully populated row a few lines later. Acting immediately would write a
 * bare row and leave the request holding two rows for one user. Running at the
 * end of the request lets those richer inserts win, and only fills in a row
 * when nothing else did.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bumping this re-runs the one-time backfill on the next admin page load.
 */
define( 'MSC_ALUMNI_USER_SYNC_VERSION', '1.0' );

/**
 * Name of the profiles table.
 *
 * @return string
 */
function msc_alumni_profiles_table() {
	global $wpdb;

	return $wpdb->prefix . 'msc_alumni_profiles';
}

/**
 * Does this account already have a registration row?
 *
 * @param int $user_id User ID.
 * @return bool
 */
function msc_alumni_user_has_profile_row( $user_id ) {
	global $wpdb;

	$table = msc_alumni_profiles_table();

	return (bool) $wpdb->get_var(
		$wpdb->prepare( "SELECT id FROM {$table} WHERE user_id = %d LIMIT 1", (int) $user_id )
	);
}

/**
 * Does this account carry the alumni role?
 *
 * Checked against the live role list rather than a stored flag, so an admin
 * adding or removing the role in Users -> Edit is always what counts.
 *
 * @param int|WP_User $user User or ID.
 * @return bool
 */
function msc_alumni_user_is_alumni( $user ) {
	$user = is_numeric( $user ) ? get_userdata( $user ) : $user;

	return ( $user instanceof WP_User ) && in_array( 'alumni', (array) $user->roles, true );
}

/**
 * Create the registration row for an account that has none.
 *
 * Only the fields a bare WordPress account can supply are filled — name, email
 * and the date the account was created. Everything else keeps the column
 * default, and the admin can complete it from Alumni Registrations -> Edit.
 *
 * @param int $user_id User ID.
 * @return bool True when a row was inserted.
 */
function msc_alumni_create_profile_row_for_user( $user_id ) {
	global $wpdb;

	$user = get_userdata( $user_id );

	if ( ! $user instanceof WP_User || ! msc_alumni_user_is_alumni( $user ) ) {
		return false;
	}

	if ( msc_alumni_user_has_profile_row( $user->ID ) ) {
		return false;
	}

	$first_name = (string) get_user_meta( $user->ID, 'first_name', true );
	$last_name  = (string) get_user_meta( $user->ID, 'last_name', true );

	// Users -> Add New leaves both name fields optional, so fall back to the
	// display name (which WordPress always fills) and split it once — otherwise
	// the list would show a nameless row with nothing to click.
	if ( '' === trim( $first_name . $last_name ) ) {
		$parts      = preg_split( '/\s+/', trim( (string) $user->display_name ), 2 );
		$first_name = isset( $parts[0] ) ? $parts[0] : $user->user_login;
		$last_name  = isset( $parts[1] ) ? $parts[1] : '';
	}

	// Respect a status the account already carries (an approval that ran before
	// the row existed, say); anything else starts pending, matching both the
	// registration form and the admin Add New Alumni screen.
	$status = get_user_meta( $user->ID, 'approval_status', true );
	if ( ! in_array( $status, array( 'pending', 'approved', 'rejected' ), true ) ) {
		$status = 'pending';
		update_user_meta( $user->ID, 'approval_status', $status );
	}

	// user_registered is stored in GMT; registered_date holds site-local time
	// everywhere else in this table, so convert rather than copy.
	$registered_date = $user->user_registered
		? get_date_from_gmt( $user->user_registered )
		: current_time( 'mysql' );

	$inserted = $wpdb->insert(
		msc_alumni_profiles_table(),
		array(
			'user_id'         => $user->ID,
			'first_name'      => $first_name,
			'last_name'       => $last_name,
			'email'           => $user->user_email,
			'approval_status' => $status,
			'registered_date' => $registered_date,
		),
		array( '%d', '%s', '%s', '%s', '%s', '%s' )
	);

	return false !== $inserted;
}

/**
 * Note an account to check once the request is done.
 *
 * Registered against every hook that can hand an account the alumni role:
 * creation (user_register), a role change in Users -> Edit or a bulk role
 * change (set_user_role), and an added secondary role (add_user_role).
 *
 * @param int $user_id User ID.
 */
function msc_alumni_queue_profile_sync( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return;
	}

	if ( ! isset( $GLOBALS['msc_alumni_pending_profile_sync'] ) ) {
		$GLOBALS['msc_alumni_pending_profile_sync'] = array();
	}

	$GLOBALS['msc_alumni_pending_profile_sync'][ $user_id ] = $user_id;
}
add_action( 'user_register', 'msc_alumni_queue_profile_sync', 10, 1 );
add_action( 'set_user_role', 'msc_alumni_queue_profile_sync', 10, 1 );
add_action( 'add_user_role', 'msc_alumni_queue_profile_sync', 10, 1 );

/**
 * Fill in rows for anything queued during this request.
 *
 * 'shutdown' still fires after wp_redirect() + exit(), because WordPress runs
 * the hook from a PHP shutdown function — so the admin's redirect back to the
 * user list does not skip this.
 */
function msc_alumni_run_queued_profile_sync() {
	if ( empty( $GLOBALS['msc_alumni_pending_profile_sync'] ) ) {
		return;
	}

	$user_ids = $GLOBALS['msc_alumni_pending_profile_sync'];

	// Cleared first so a second pass can never double-insert.
	$GLOBALS['msc_alumni_pending_profile_sync'] = array();

	foreach ( $user_ids as $user_id ) {
		msc_alumni_create_profile_row_for_user( $user_id );
	}
}
add_action( 'shutdown', 'msc_alumni_run_queued_profile_sync' );

/**
 * One-time backfill for alumni accounts created before this sync existed.
 *
 * Runs at priority 20 so msc_alumni_maybe_upgrade_db() (priority 10) has
 * already guaranteed the table is there.
 */
function msc_alumni_maybe_backfill_profiles() {
	if ( get_option( 'msc_alumni_user_sync_version' ) === MSC_ALUMNI_USER_SYNC_VERSION ) {
		return;
	}

	$user_ids = get_users(
		array(
			'role'   => 'alumni',
			'fields' => 'ID',
		)
	);

	$created = 0;
	foreach ( $user_ids as $user_id ) {
		if ( msc_alumni_create_profile_row_for_user( $user_id ) ) {
			$created++;
		}
	}

	update_option( 'msc_alumni_user_sync_version', MSC_ALUMNI_USER_SYNC_VERSION );

	// Held in an option rather than the 30-second flash transient, because the
	// backfill fires on whichever admin page happens to load first and the
	// admin may not reach Alumni Registrations (the only screen that renders
	// flash notices) before it would have expired.
	if ( $created ) {
		update_option( 'msc_alumni_user_sync_backfilled', $created );
	}
}
add_action( 'admin_init', 'msc_alumni_maybe_backfill_profiles', 20 );

/**
 * Tell the admin what the backfill picked up, once.
 */
function msc_alumni_show_backfill_notice() {
	$created = (int) get_option( 'msc_alumni_user_sync_backfilled' );

	if ( ! $created || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	delete_option( 'msc_alumni_user_sync_backfilled' );

	printf(
		'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %d: number of accounts added. */
				_n(
					'%d alumni account was missing from Alumni Registrations and has been added.',
					'%d alumni accounts were missing from Alumni Registrations and have been added.',
					$created,
					'alumniportal'
				),
				$created
			)
		)
	);
}
add_action( 'admin_notices', 'msc_alumni_show_backfill_notice' );

/**
 * ============================================================
 * REVERSE DIRECTION: keep the profile row gone when the WP account goes
 * ============================================================
 *
 * The sync above only ever ran one way — a WordPress account appearing
 * with the alumni role got a matching row created. Nothing watched the
 * opposite case: deleting the account from Users (native screen, bulk
 * action, WP-CLI, another plugin, etc.) left its row sitting in
 * wp_msc_alumni_profiles forever, pointing at a user_id that no longer
 * existed.
 *
 * Hooked on 'deleted_user' rather than 'delete_user' so this only runs
 * once WordPress has confirmed the account is actually gone — not merely
 * requested for deletion (which could still fail).
 *
 * This is safe to run even when the row was already removed by the
 * Alumni Registrations "Delete" action (which deletes the profile row
 * itself, then calls wp_delete_user()) — deleting a row that no longer
 * matches anything is simply a no-op, not an error.
 */
add_action( 'deleted_user', 'msc_alumni_delete_profile_row_on_user_delete', 10, 1 );
function msc_alumni_delete_profile_row_on_user_delete( $user_id ) {
	global $wpdb;

	$wpdb->delete(
		msc_alumni_profiles_table(),
		array( 'user_id' => (int) $user_id ),
		array( '%d' )
	);
}