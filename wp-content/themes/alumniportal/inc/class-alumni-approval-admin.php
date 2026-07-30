<?php
/**
 * File: class-alumni-approval-admin.php  (DB-TABLE VERSION)
 * Required from functions.php.
 *
 * Reads/writes alumni data from the custom wp_msc_alumni_profiles table
 * instead of scattered usermeta rows. The WordPress user (wp_users) is
 * still used purely for login/auth.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Self-load the list table class from the same folder, so this file works
// regardless of the order functions.php requires things in.
if ( ! class_exists( 'MSC_Alumni_List_Table' ) ) {
	$msc_list_table_path = __DIR__ . '/class-msc-alumni-list-table.php';
	if ( file_exists( $msc_list_table_path ) ) {
		require_once $msc_list_table_path;
	}
}

// ============================================================
// 1. ADMIN MENU
// ============================================================

add_action( 'admin_menu', 'msc_alumni_approval_menu' );
function msc_alumni_approval_menu() {
	$hook = add_menu_page(
		'Alumni Registrations',
		'Alumni Registrations',
		'manage_options',
		'msc-alumni-approvals',
		'msc_alumni_approval_page',
		'dashicons-groups',
		26
	);
	add_action( 'load-' . $hook, 'msc_alumni_enqueue_notice_assets' );
}

function msc_alumni_enqueue_notice_assets() {
	add_action( 'admin_enqueue_scripts', function () {
		wp_enqueue_style( 'msc-admin-notices', get_stylesheet_directory_uri() . '/css/msc-admin-notices.css', array(), '1.0.0' );
		wp_add_inline_style(
			'msc-admin-notices',
			'.wp-list-table{table-layout:fixed;width:100%;min-width:0}.wp-list-table .check-column{width:38px}.wp-list-table .column-photo{width:64px;text-align:center!important;vertical-align:middle}.wp-list-table .column-name{width:14%}.wp-list-table .column-email{width:20%;white-space:normal;overflow-wrap:anywhere;word-break:break-word;line-height:1.45}.wp-list-table .column-mobile{width:12%;white-space:normal;overflow-wrap:anywhere}.wp-list-table .column-location{width:15%;white-space:normal;overflow-wrap:anywhere}.wp-list-table .column-registered{width:13%;white-space:normal;overflow-wrap:anywhere}.wp-list-table .column-status{width:8%}.wp-list-table .column-actions{width:275px;white-space:nowrap}.wp-list-table tbody tr{height:auto!important}.wp-list-table tbody td,.wp-list-table tbody th.check-column{padding-top:10px!important;padding-bottom:10px!important;vertical-align:middle}.wp-list-table .column-photo img,.wp-list-table .column-photo .dashicons{margin-left:auto!important;margin-right:auto!important}.msc-alumni-avatar{display:block;width:38px;height:38px;border-radius:50%;object-fit:cover}.msc-alumni-avatar-placeholder{display:flex!important;align-items:center;justify-content:center;width:38px;height:38px;border-radius:50%;background:#f0f0f1;color:#a7aaad;font-size:22px;line-height:38px}.msc-alumni-actions{display:flex;flex-wrap:nowrap;align-items:center;gap:6px}.msc-alumni-actions .button{display:inline-flex;align-items:center;justify-content:center;height:32px;margin:0!important;line-height:30px!important;padding:0 12px!important;text-align:center;border-radius:3px;white-space:nowrap}.msc-alumni-actions .button-primary{font-weight:600}'
		);
		wp_enqueue_script( 'msc-admin-notices', get_stylesheet_directory_uri() . '/js/msc-admin-notices.js', array(), '1.0.0', true );

		// SweetAlert2 -- replaces plain browser confirm() popups with styled modals.
		wp_enqueue_script( 'sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', array(), null, true );
		wp_enqueue_script( 'msc-admin-confirm', get_stylesheet_directory_uri() . '/js/msc-admin-confirm.js', array( 'sweetalert2' ), '1.0.0', true );

		// WordPress media-library picker for the Add/Edit Alumni profile photo,
		// so an existing image can be reused instead of uploading a duplicate.
		wp_enqueue_media();
		wp_enqueue_script( 'msc-admin-photo-picker', get_stylesheet_directory_uri() . '/js/msc-admin-photo-picker.js', array( 'jquery', 'media-editor' ), '1.0.1', true );
	} );
}

/**
 * Stores a one-time notice (survives exactly one page load) so we can
 * redirect to a clean URL -- admin.php?page=msc-alumni-approvals with no
 * extra query args -- instead of tacking &msc_action_done=... onto it.
 */
function msc_set_flash_notice( $type, $message ) {
	set_transient( 'msc_alumni_notice_' . get_current_user_id(), array( 'type' => $type, 'message' => $message ), 30 );
}

function msc_maybe_show_flash_notice() {
	$key    = 'msc_alumni_notice_' . get_current_user_id();
	$notice = get_transient( $key );
	if ( $notice ) {
		delete_transient( $key );
		msc_render_notice( $notice['type'], $notice['message'] );
	}
}

/**
 * Renders a SweetAlert2 popup instead of an inline page notice.
 * $type is 'success' or 'error'. $message can be a string or an array
 * of strings (rendered as an HTML list for validation errors).
 */
function msc_render_notice( $type, $message ) {

	if ( is_array( $message ) ) {
		$html  = '<ul style="text-align:left;margin:0;padding-left:18px;">';
		foreach ( $message as $line ) {
			$html .= '<li>' . esc_js( $line ) . '</li>';
		}
		$html .= '</ul>';
		$title = 'Please fix the following';
	} else {
		$html  = esc_js( $message );
		$title = ( $type === 'success' ) ? 'Success!' : 'Something went wrong';
	}

	$icon = ( $type === 'success' ) ? 'success' : 'error';

	// Success messages auto-close after 3s; errors stay open until the
	// admin clicks OK, since they need time to actually read what went wrong.
	$auto_close = ( $type === 'success' )
		? "timer: 3000, showConfirmButton: false,"
		: "confirmButtonColor: '#284181', confirmButtonText: 'OK',";

	$script = "
	document.addEventListener('DOMContentLoaded', function () {
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				icon: '{$icon}',
				title: '" . esc_js( $title ) . "',
				html: '{$html}',
				{$auto_close}
			});
		}
	});
	";

	wp_add_inline_script( 'sweetalert2', $script );
}

/**
 * Sends the password setup/reset email for an approved alumni profile.
 */
function msc_alumni_send_password_setup_email( $row ) {
	if ( ! $row || empty( $row->user_id ) ) {
		return new WP_Error( 'missing_user', 'No linked user account was found -- reset password email not sent.' );
	}

	$user = get_userdata( $row->user_id );
	if ( ! ( $user instanceof WP_User ) ) {
		return new WP_Error( 'invalid_user', 'No linked user account was found -- reset password email not sent.' );
	}

	$key = get_password_reset_key( $user );
	if ( is_wp_error( $key ) ) {
		return $key;
	}

	$login     = rawurlencode( $user->user_login );
	$reset_url = network_site_url( "wp-login.php?action=rp&key={$key}&login={$login}", 'login' );

	$sent = msc_alumni_send_html_email(
		$row->email,
		'Your MSC Alumni account has been approved',
		msc_alumni_get_approval_email_html( $row->first_name, $reset_url )
	);

	if ( ! $sent ) {
		return new WP_Error( 'mail_failed', 'Welcome mail could not be sent.' );
	}

	return true;
}

// ============================================================
// 2. MAIN LIST PAGE (with status tabs + full columns)
// ============================================================

function msc_alumni_approval_page() {

	if ( ! class_exists( 'MSC_Alumni_List_Table' ) ) {
		echo '<div class="wrap"><h1>Alumni Registrations</h1>';
		echo '<div class="notice notice-error"><p><strong>Setup issue:</strong> the file <code>class-msc-alumni-list-table.php</code> could not be found. Make sure it is in the same folder as <code>class-alumni-approval-admin.php</code>, or update the path in the require_once at the top of that file.</p></div>';
		echo '</div>';
		return;
	}

	if ( isset( $_GET['view_user'] ) ) {
		msc_alumni_detail_view( absint( $_GET['view_user'] ) );
		return;
	}

	if ( isset( $_GET['action'] ) && in_array( $_GET['action'], array( 'add', 'edit' ), true ) ) {
		$edit_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;
		msc_alumni_add_edit_form( $edit_id );
		return;
	}

	// Bulk actions are processed early on admin_init
	// (see the hook near msc_alumni_maybe_process_bulk_action), so the redirect
	// happens before any output. Nothing to do here.

	msc_maybe_show_flash_notice();

	$base_url = admin_url( 'admin.php?page=msc-alumni-approvals' );

	$list_table = new MSC_Alumni_List_Table();
	$list_table->prepare_items();

	echo '<div class="wrap">';
	echo '<h1 class="wp-heading-inline">Alumni Registrations</h1>';
	echo '<a href="' . esc_url( add_query_arg( 'action', 'add', $base_url ) ) . '" class="page-title-action">Add New Alumni</a>';
	// Lets other files (like class-alumni-export-excel.php) inject their own
	// header buttons -- e.g. the "Export to Excel" link -- without editing this file.
	do_action( 'msc_alumni_list_page_header_actions' );
	echo '<hr class="wp-header-end">';

	echo '<form method="get">';
	echo '<input type="hidden" name="page" value="msc-alumni-approvals">';
	if ( isset( $_GET['status'] ) ) {
		echo '<input type="hidden" name="status" value="' . esc_attr( $_GET['status'] ) . '">';
	}
	$list_table->views();
	$list_table->search_box( 'Search Alumni', 'msc-alumni-search' );
	$list_table->display();
	echo '</form>';

	echo '</div>';
}

/**
 * Handles bulk actions submitted from the list table's own <form> (top or
 * bottom "Apply" button next to the Bulk actions dropdown).
 */
add_action( 'admin_init', 'msc_alumni_maybe_process_bulk_action' );
function msc_alumni_maybe_process_bulk_action() {
	if ( empty( $_REQUEST['profile_ids'] ) || ! is_array( $_REQUEST['profile_ids'] ) ) {
		return;
	}

	// WP_List_Table's bulk action dropdown appears as either action or action2
	// (top vs bottom dropdown) -- check both.
	$action = '';
	if ( ! empty( $_REQUEST['action'] ) && $_REQUEST['action'] !== '-1' ) {
		$action = sanitize_text_field( $_REQUEST['action'] );
	} elseif ( ! empty( $_REQUEST['action2'] ) && $_REQUEST['action2'] !== '-1' ) {
		$action = sanitize_text_field( $_REQUEST['action2'] );
	}

	if ( ! $action || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	check_admin_referer( 'bulk-alumni' );

	global $wpdb;
	$table       = $wpdb->prefix . 'msc_alumni_profiles';
	$profile_ids = array_map( 'absint', $_REQUEST['profile_ids'] );

	foreach ( $profile_ids as $profile_id ) {

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
		if ( ! $row ) {
			continue;
		}

		if ( $action === 'bulk_approve' && 'approved' !== ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
			$wpdb->update( $table, array( 'approval_status' => 'approved', 'updated_date' => current_time( 'mysql' ) ), array( 'id' => $profile_id ) );
			$user = $row->user_id ? get_userdata( $row->user_id ) : false;
			if ( $user instanceof WP_User ) {
				update_user_meta( $user->ID, 'approval_status', 'approved' );
				$key = get_password_reset_key( $user );
				if ( ! is_wp_error( $key ) ) {
					$login     = rawurlencode( $user->user_login );
					$reset_url = network_site_url( "wp-login.php?action=rp&key={$key}&login={$login}", 'login' );
					msc_alumni_send_html_email( $row->email, 'Your MSC Alumni account has been approved', msc_alumni_get_approval_email_html( $row->first_name, $reset_url ) );
				}
			}
		} elseif ( $action === 'bulk_reject' && 'rejected' !== ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
			$wpdb->update( $table, array( 'approval_status' => 'rejected', 'updated_date' => current_time( 'mysql' ) ), array( 'id' => $profile_id ) );
			if ( $row->user_id ) {
				update_user_meta( $row->user_id, 'approval_status', 'rejected' );
			}
			msc_alumni_send_html_email( $row->email, 'Update on your MSC Alumni registration', msc_alumni_get_rejection_email_html( $row->first_name ) );
		} elseif ( $action === 'bulk_delete' ) {
			$wpdb->delete( $table, array( 'id' => $profile_id ), array( '%d' ) );
			if ( $row->user_id ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
				wp_delete_user( $row->user_id );
			}
		}
	}

	msc_set_flash_notice( 'success', 'Bulk action completed.' );

	// The bulk action runs on the main admin page, where another plugin may have
	// already started output (breaking a normal header redirect). Fall back to a
	// JavaScript redirect in that case so the action still completes cleanly.
	$redirect_to = admin_url( 'admin.php?page=msc-alumni-approvals' );
	if ( headers_sent() ) {
		echo '<script>window.location.href=' . wp_json_encode( $redirect_to ) . ';</script>';
	} else {
		wp_safe_redirect( $redirect_to );
	}
	exit;
}

// ============================================================
// 3. FULL DETAIL VIEW -- every single field for one alumni
// ============================================================

function msc_alumni_detail_view( $profile_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );

	if ( ! $row ) {
		echo '<div class="wrap"><p>Registration not found.</p></div>';
		return;
	}

	$back_url  = admin_url( 'admin.php?page=msc-alumni-approvals' );
	$edit_url  = add_query_arg( array( 'action' => 'edit', 'profile_id' => $row->id ), $back_url );
	$status    = $row->approval_status ? $row->approval_status : 'pending';
	$photo_url = $row->profile_photo_id ? alumniportal_avatar_url( $row->profile_photo_id, 'medium' ) : '';

	$approve_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=msc_approve_alumni&profile_id=' . $row->id ),
		'msc_alumni_action_' . $row->id
	);
	$reject_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=msc_reject_alumni&profile_id=' . $row->id ),
		'msc_alumni_action_' . $row->id
	);
	$resend_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=msc_resend_alumni_password_email&profile_id=' . $row->id ),
		'msc_alumni_resend_' . $row->id
	);

	$sections = array(
		'Personal Information' => array(
			'First name' => $row->first_name,
			'Last name'  => $row->last_name,
			'Gender'     => $row->gender,
		),
		'Contact Information' => array(
			'Email'    => $row->email,
			'Mobile'   => $row->mobile,
			'Country'  => $row->country,
			'City'     => $row->city,
			'LinkedIn' => $row->linkedin,
		),
		'Current Professional Information' => array(
			'Current organization' => $row->current_org,
			'Current designation'  => $row->current_designation,
			'Industry'             => $row->industry,
			'Years of experience'  => $row->years_experience,
			'Bio'                  => $row->bio,
		),
	);


	echo '<div class="wrap">';
	echo '<a href="' . esc_url( $back_url ) . '" class="button">&larr; Back to all registrations</a> ';
	echo '<a href="' . esc_url( $edit_url ) . '" class="button">Edit this profile</a>';
	echo '<h1 style="margin-top:16px;">' . esc_html( $row->first_name . ' ' . $row->last_name ) . '</h1>';

	$status_colors = array(
		'pending'   => '#dba617',
		'in_review' => '#2271b1',
		'approved'  => '#00a32a',
		'rejected'  => '#d63638',
	);
	$status_labels = array(
		'pending'   => 'Pending',
		'in_review' => 'In Review',
		'approved'  => 'Approved',
		'rejected'  => 'Rejected',
	);
	$status_color = isset( $status_colors[ $status ] ) ? $status_colors[ $status ] : '#666';
	$status_label = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : ucfirst( $status );

	$in_review_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=msc_mark_in_review_alumni&profile_id=' . $row->id ),
		'msc_alumni_action_' . $row->id
	);

	echo '<p><strong>Status:</strong> <span style="font-weight:900;color:' . esc_attr( $status_color ) . ';">' . esc_html( $status_label ) . '</span>';
	if ( $status === 'pending' ) {
		echo ' &nbsp; <a href="' . esc_url( $in_review_url ) . '" class="button msc-confirm-action" data-msc-title="Mark as In Review?" data-msc-text="The applicant will get an email letting them know their registration is being reviewed." data-msc-icon="question" data-msc-confirm-text="Yes, mark it">Mark In Review</a>';
		echo ' <a href="' . esc_url( $approve_url ) . '" class="button button-primary msc-confirm-action" data-msc-title="Approve this alumni?" data-msc-text="They will receive an email to set their password and log in." data-msc-icon="question" data-msc-confirm-text="Yes, approve">Approve</a>';
		echo ' <a href="' . esc_url( $reject_url ) . '" class="button msc-confirm-action" data-msc-title="Reject this registration?" data-msc-text="A rejection email will be sent to the applicant." data-msc-icon="warning" data-msc-confirm-text="Yes, reject">Reject</a>';
	} elseif ( $status === 'in_review' ) {
		echo ' &nbsp; <a href="' . esc_url( $approve_url ) . '" class="button button-primary msc-confirm-action" data-msc-title="Approve this alumni?" data-msc-text="They will receive an email to set their password and log in." data-msc-icon="question" data-msc-confirm-text="Yes, approve">Approve</a>';
		echo ' <a href="' . esc_url( $reject_url ) . '" class="button msc-confirm-action" data-msc-title="Reject this registration?" data-msc-text="A rejection email will be sent to the applicant." data-msc-icon="warning" data-msc-confirm-text="Yes, reject">Reject</a>';
	} elseif ( $status === 'approved' ) {
		echo ' &nbsp; <a href="' . esc_url( $resend_url ) . '" class="button button-primary msc-confirm-action" data-msc-title="Resend welcome mail?" data-msc-text="The welcome mail with set password link will be sent to this alumni." data-msc-icon="question" data-msc-confirm-text="Yes, resend">Resend Mail</a>';
	} elseif ( $status === 'rejected' ) {
		echo ' &nbsp; <a href="' . esc_url( $in_review_url ) . '" class="button msc-confirm-action" data-msc-title="Mark as In Review?" data-msc-text="The applicant will get an email letting them know their registration is being reviewed." data-msc-icon="question" data-msc-confirm-text="Yes, mark it">Mark In Review</a>';
		echo ' <a href="' . esc_url( $approve_url ) . '" class="button button-primary msc-confirm-action" data-msc-title="Approve this alumni?" data-msc-text="They will receive an email to set their password and log in." data-msc-icon="question" data-msc-confirm-text="Yes, approve">Approve</a>';
	}
	echo '</p>';

	if ( $photo_url ) {
		echo '<img src="' . esc_url( $photo_url ) . '" style="width:100px;height:100px;border-radius:50%;object-fit:cover;margin-bottom:20px;">';
	} else {
		echo '<span class="dashicons dashicons-admin-users" style="width:100px;height:100px;font-size:100px;color:#c3c4c7;display:block;margin-bottom:20px;"></span>';
	}

	foreach ( $sections as $section_title => $fields ) {
		echo '<h2 style="margin-top:30px;">' . esc_html( $section_title ) . '</h2>';
		echo '<table class="wp-list-table widefat fixed striped" style="max-width:700px;">';
		foreach ( $fields as $label => $value ) {
			echo '<tr><td style="width:220px;font-weight:600;">' . esc_html( $label ) . '</td><td>' . esc_html( $value ? $value : '—' ) . '</td></tr>';
		}
		echo '</table>';
	}

	echo '</div>';
}

// ============================================================
// 4. APPROVE ACTION
// ============================================================

add_action( 'admin_post_msc_approve_alumni', 'msc_handle_approve_alumni' );
function msc_handle_approve_alumni() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$profile_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_alumni_action_' . $profile_id )
		|| ! $profile_id ) {
		wp_die( 'Security check failed.' );
	}

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
	if ( ! $row ) {
		wp_die( 'Registration not found.' );
	}

	if ( 'approved' === ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
		msc_set_flash_notice( 'error', 'This alumni is already approved.' );
		wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
		exit;
	}

	$wpdb->update(
		$table,
		array( 'approval_status' => 'approved', 'updated_date' => current_time( 'mysql' ) ),
		array( 'id' => $profile_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	$notice = array( 'success', 'Alumni approved and activation email sent.' );

	if ( $row->user_id ) {
		update_user_meta( $row->user_id, 'approval_status', 'approved' );
	}

	$email_result = msc_alumni_send_password_setup_email( $row );
	if ( is_wp_error( $email_result ) ) {
		$notice = array( 'error', 'Alumni approved, but ' . $email_result->get_error_message() );
	}

	msc_set_flash_notice( $notice[0], $notice[1] );
	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}

// ============================================================
// 5. RESEND PASSWORD SETUP EMAIL ACTION
// ============================================================

add_action( 'admin_post_msc_resend_alumni_password_email', 'msc_handle_resend_alumni_password_email' );
function msc_handle_resend_alumni_password_email() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$profile_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_alumni_resend_' . $profile_id )
		|| ! $profile_id ) {
		wp_die( 'Security check failed.' );
	}

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
	if ( ! $row ) {
		wp_die( 'Registration not found.' );
	}

	if ( 'approved' !== ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
		msc_set_flash_notice( 'error', 'Welcome mail can be resent only after alumni is approved.' );
	} else {
		$email_result = msc_alumni_send_password_setup_email( $row );
		if ( is_wp_error( $email_result ) ) {
			msc_set_flash_notice( 'error', $email_result->get_error_message() );
		} else {
			msc_set_flash_notice( 'success', 'Welcome mail resent successfully.' );
		}
	}

	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}

// ============================================================
// 6. REJECT ACTION
// ============================================================

/**
 * Move a registration back to "Pending" -- lets an admin undo an In
 * Review / Approved / Rejected status from the dropdown. Silent, no email,
 * since it's an internal status only.
 */
add_action( 'admin_post_msc_mark_pending_alumni', 'msc_handle_mark_pending_alumni' );
function msc_handle_mark_pending_alumni() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$profile_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_alumni_action_' . $profile_id )
		|| ! $profile_id ) {
		wp_die( 'Security check failed.' );
	}

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
	if ( ! $row ) {
		wp_die( 'Registration not found.' );
	}

	if ( 'pending' === ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
		msc_set_flash_notice( 'error', 'This alumni is already Pending.' );
		wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
		exit;
	}

	$wpdb->update(
		$table,
		array( 'approval_status' => 'pending', 'updated_date' => current_time( 'mysql' ) ),
		array( 'id' => $profile_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	if ( $row->user_id ) {
		update_user_meta( $row->user_id, 'approval_status', 'pending' );
	}

	msc_set_flash_notice( 'success', 'Alumni marked as Pending.' );
	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}

/**
 * Mark a pending registration as "In Review" -- flags that someone's looking
 * at it, before approving/rejecting. An email is sent to the applicant to
 * let them know their registration is being reviewed.
 */
add_action( 'admin_post_msc_mark_in_review_alumni', 'msc_handle_mark_in_review_alumni' );
function msc_handle_mark_in_review_alumni() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$profile_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_alumni_action_' . $profile_id )
		|| ! $profile_id ) {
		wp_die( 'Security check failed.' );
	}

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
	if ( ! $row ) {
		wp_die( 'Registration not found.' );
	}

	if ( 'in_review' === ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
		msc_set_flash_notice( 'error', 'This alumni is already marked as In Review.' );
		wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
		exit;
	}

	$wpdb->update(
		$table,
		array( 'approval_status' => 'in_review', 'updated_date' => current_time( 'mysql' ) ),
		array( 'id' => $profile_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	if ( $row->user_id ) {
		update_user_meta( $row->user_id, 'approval_status', 'in_review' );
	}

	$sent = msc_alumni_send_html_email(
		$row->email,
		'Your MSC Alumni registration is in review',
		msc_alumni_get_in_review_email_html( $row->first_name )
	);

	if ( $sent ) {
		msc_set_flash_notice( 'success', 'Alumni marked as In Review and notified by email.' );
	} else {
		msc_set_flash_notice( 'success', 'Alumni marked as In Review, but the notification email could not be sent.' );
	}
	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}

add_action( 'admin_post_msc_reject_alumni', 'msc_handle_reject_alumni' );
function msc_handle_reject_alumni() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$profile_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_alumni_action_' . $profile_id )
		|| ! $profile_id ) {
		wp_die( 'Security check failed.' );
	}

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
	if ( ! $row ) {
		wp_die( 'Registration not found.' );
	}

	if ( 'rejected' === ( $row->approval_status ? $row->approval_status : 'pending' ) ) {
		msc_set_flash_notice( 'error', 'This alumni is already rejected.' );
		wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
		exit;
	}

	$wpdb->update(
		$table,
		array( 'approval_status' => 'rejected', 'updated_date' => current_time( 'mysql' ) ),
		array( 'id' => $profile_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	if ( $row->user_id ) {
		update_user_meta( $row->user_id, 'approval_status', 'rejected' );
	}

	$email_html = msc_alumni_get_rejection_email_html( $row->first_name );
	msc_alumni_send_html_email(
		$row->email,
		'Update on your MSC Alumni registration',
		$email_html
	);

	msc_set_flash_notice( 'success', 'Alumni registration rejected.' );
	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}

// ============================================================
// 7. ADD / EDIT FORM
// ============================================================

function msc_alumni_add_edit_form( $profile_id = 0 ) {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$row = null;
	if ( $profile_id ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );
		if ( ! $row ) {
			echo '<div class="wrap"><p>Profile not found.</p></div>';
			return;
		}
	}

	$is_edit  = (bool) $row;
	$back_url = admin_url( 'admin.php?page=msc-alumni-approvals' );

	// Helper to safely echo an existing value (for repopulating on edit).
	$f = function( $key ) use ( $row ) {
		echo $row ? esc_attr( $row->$key ) : '';
	};
	$selected = function( $key, $option_value ) use ( $row ) {
		if ( $row && $row->$key === $option_value ) {
			echo ' selected';
		}
	};

	echo '<div class="wrap">';
	echo '<h1>' . ( $is_edit ? 'Edit Alumni Profile' : 'Add New Alumni' ) . '</h1>';
	echo '<a href="' . esc_url( $back_url ) . '" class="button" style="margin-bottom:16px;">&larr; Back to all registrations</a>';

	if ( isset( $_GET['msc_form_errors'] ) ) {
		$errors = explode( '|', wp_unslash( $_GET['msc_form_errors'] ) );
		msc_render_notice( 'error', $errors );
	}
	?>

	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:800px;">
		<input type="hidden" name="action" value="msc_save_alumni_profile">
		<input type="hidden" name="profile_id" value="<?php echo esc_attr( $profile_id ); ?>">
		<?php wp_nonce_field( 'msc_save_alumni_profile_action', 'msc_save_alumni_nonce' ); ?>

		<table class="form-table">
			<tr><th><label>First name</label></th>
				<td><input type="text" name="first_name" class="regular-text" value="<?php $f('first_name'); ?>"></td></tr>
			<tr><th><label>Last name</label></th>
				<td><input type="text" name="last_name" class="regular-text" value="<?php $f('last_name'); ?>"></td></tr>
			<tr><th><label>Gender</label></th>
				<td>
					<select name="gender">
						<option value="">Prefer not to say</option>
						<option value="female" <?php $selected('gender', 'female'); ?>>Female</option>
						<option value="male" <?php $selected('gender', 'male'); ?>>Male</option>
						<option value="other" <?php $selected('gender', 'other'); ?>>Other</option>
					</select>
				</td></tr>
			<tr><th><label>Email *</label></th>
				<td><input type="email" name="email" class="regular-text" required value="<?php $f('email'); ?>"
					<?php echo $is_edit ? 'readonly style="background:#f0f0f1;"' : ''; ?>>
					<?php if ( $is_edit ) : ?><p class="description">Email can't be changed here (it's tied to the login account).</p><?php endif; ?>
				</td></tr>
			<tr><th><label>Mobile</label></th>
				<td><input type="text" name="mobile" class="regular-text" value="<?php $f('mobile'); ?>"></td></tr>
			<tr><th><label>Country</label></th>
				<td><input type="text" name="country" class="regular-text" value="<?php $f('country'); ?>"></td></tr>
			<tr><th><label>City</label></th>
				<td><input type="text" name="city" class="regular-text" value="<?php $f('city'); ?>"></td></tr>
			<tr><th><label>LinkedIn *</label></th>
				<td><input type="url" name="linkedin" class="regular-text" required value="<?php $f('linkedin'); ?>"></td></tr>
			<tr><th><label>Current organization</label></th>
				<td><input type="text" name="current_org" class="regular-text" value="<?php $f('current_org'); ?>"></td></tr>
			<tr><th><label>Current designation</label></th>
				<td><input type="text" name="current_designation" class="regular-text" value="<?php $f('current_designation'); ?>"></td></tr>
			<tr><th><label>Industry</label></th>
				<td><input type="text" name="industry" class="regular-text" value="<?php $f('industry'); ?>"></td></tr>
			<tr><th><label>Years of experience</label></th>
				<td><input type="text" name="years_experience" placeholder="e.g. 4 Yr 10 Months" value="<?php $f('years_experience'); ?>"></td></tr>
			<tr><th><label>Bio</label></th>
				<td><textarea name="bio" rows="4" class="large-text"><?php echo $row ? esc_textarea( $row->bio ) : ''; ?></textarea></td></tr>
			<tr><th><label>Profile photo</label></th>
				<td>
					<?php
					$photo_id          = ( $row && $row->profile_photo_id ) ? (int) $row->profile_photo_id : 0;
					$photo_preview_url = $photo_id ? alumniportal_avatar_url( $photo_id, 'thumbnail' ) : '';
					?>
					<div class="msc-photo-picker">
						<img class="msc-photo-preview" src="<?php echo esc_url( $photo_preview_url ); ?>" alt="" style="width:60px;height:60px;border-radius:50%;object-fit:cover;margin-bottom:8px;<?php echo $photo_preview_url ? 'display:block;' : 'display:none;'; ?>">
						<p style="margin:0;">
							<button type="button" class="button msc-photo-select"><?php echo $photo_id ? 'Change image' : 'Select image'; ?></button>
							<button type="button" class="button-link msc-photo-remove" style="color:#b32d2e;margin-left:8px;<?php echo $photo_id ? '' : 'display:none;'; ?>">Remove</button>
						</p>
						<input type="hidden" name="profile_photo_id" class="msc-photo-input" value="<?php echo esc_attr( $photo_id ); ?>">
					</div>
				</td></tr>
		</table>


		<?php submit_button( $is_edit ? 'Update Profile' : 'Create Alumni' ); ?>
	</form>

	<?php
	echo '</div>';
}

// ============================================================
// 8. SAVE HANDLER (handles both Add and Edit)
// ============================================================

add_action( 'admin_post_msc_save_alumni_profile', 'msc_handle_save_alumni_profile' );
function msc_handle_save_alumni_profile() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	if ( ! current_user_can( 'manage_options' )
		|| ! isset( $_POST['msc_save_alumni_nonce'] )
		|| ! wp_verify_nonce( $_POST['msc_save_alumni_nonce'], 'msc_save_alumni_profile_action' ) ) {
		wp_die( 'Security check failed.' );
	}

	$profile_id = isset( $_POST['profile_id'] ) ? absint( $_POST['profile_id'] ) : 0;

	// ---- Validation (same rules as the front-end registration form) ----
	$errors = array();
	// Only Email and LinkedIn are required/validated now.
	$required = array(
		'email' => 'Email', 'linkedin' => 'LinkedIn',
	);
	foreach ( $required as $field => $label ) {
		if ( empty( $_POST[ $field ] ) ) {
			$errors[] = $label . ' is required.';
		}
	}
	$email = sanitize_email( $_POST['email'] ?? '' );
	if ( $email && ! is_email( $email ) ) {
		$errors[] = 'Please enter a valid email address.';
	}
	if ( ! empty( $_POST['linkedin'] ) && ! preg_match( '#^https?://\S+\.\S+#i', trim( $_POST['linkedin'] ) ) ) {
		$errors[] = 'Please enter a valid LinkedIn URL starting with http:// or https://.';
	}

	// First / Last name: letters only (any language), spaces, hyphens, and
	// apostrophes -- and at least 3 letters long.
	$name_pattern = '/^[\p{L}\s\'\-]+$/u';
	if ( ! empty( $_POST['first_name'] ) ) {
		if ( ! preg_match( $name_pattern, $_POST['first_name'] ) ) {
			$errors[] = 'First name can only contain letters.';
		} elseif ( mb_strlen( trim( $_POST['first_name'] ) ) < 3 ) {
			$errors[] = 'First name must be at least 3 letters long.';
		}
	}
	if ( ! empty( $_POST['last_name'] ) ) {
		if ( ! preg_match( $name_pattern, $_POST['last_name'] ) ) {
			$errors[] = 'Last name can only contain letters.';
		} elseif ( mb_strlen( trim( $_POST['last_name'] ) ) < 3 ) {
			$errors[] = 'Last name must be at least 3 letters long.';
		}
	}

	// These fields shouldn't contain special characters -- only letters,
	// numbers, spaces, and a few common symbols (& - , . /) are allowed.
	$text_pattern = '/^[\p{L}\p{N}\s\&\-\,\.\/]+$/u';
	$text_fields  = array(
		'current_org'         => 'Current organization',
		'current_designation' => 'Current designation',
		'industry'            => 'Industry',
	);
	foreach ( $text_fields as $field => $label ) {
		if ( ! empty( $_POST[ $field ] ) && ! preg_match( $text_pattern, $_POST[ $field ] ) ) {
			$errors[] = $label . ' cannot contain special characters.';
		}
	}

	// Years of experience: free text is fine (e.g. "4 Yr 10 Months"), but
	// no special characters -- only letters, numbers, and spaces.
	if ( ! empty( $_POST['years_experience'] ) && ! preg_match( '/^[\p{L}\p{N}\s]+$/u', $_POST['years_experience'] ) ) {
		$errors[] = 'Years of experience cannot contain special characters.';
	}

	// Profile photo -- validate type and size server-side (never trust the client).
	if ( ! empty( $_FILES['profile_photo']['name'] ) ) {
		$allowed_types = array( 'image/jpeg', 'image/png' );
		$file_type     = wp_check_filetype( $_FILES['profile_photo']['name'] );

		if ( ! in_array( $_FILES['profile_photo']['type'], $allowed_types, true ) || empty( $file_type['ext'] ) ) {
			$errors[] = 'Profile photo must be a JPG, JPEG, or PNG file.';
		} elseif ( $_FILES['profile_photo']['size'] > 2 * 1024 * 1024 ) {
			$errors[] = 'Profile photo must be smaller than 2MB.';
		}
	}

	$redirect_back = $profile_id
		? add_query_arg( array( 'page' => 'msc-alumni-approvals', 'action' => 'edit', 'profile_id' => $profile_id ), admin_url( 'admin.php' ) )
		: add_query_arg( array( 'page' => 'msc-alumni-approvals', 'action' => 'add' ), admin_url( 'admin.php' ) );

	if ( ! empty( $errors ) ) {
		wp_redirect( add_query_arg( 'msc_form_errors', rawurlencode( implode( '|', $errors ) ), $redirect_back ) );
		exit;
	}

	$data = array(
		'first_name'           => sanitize_text_field( $_POST['first_name'] ?? '' ),
		'last_name'            => sanitize_text_field( $_POST['last_name'] ?? '' ),
		'gender'               => sanitize_text_field( $_POST['gender'] ?? '' ),
		'mobile'               => sanitize_text_field( $_POST['mobile'] ?? '' ),
		'country'              => sanitize_text_field( $_POST['country'] ?? '' ),
		'city'                 => sanitize_text_field( $_POST['city'] ?? '' ),
		'linkedin'             => esc_url_raw( $_POST['linkedin'] ?? '' ),
		// Employee ID, Business unit, Office location, Designation at MSC,
		// Year joined, Year left and Reporting manager are no longer on this
		// form (hidden), so they're intentionally left out of $data here --
		// otherwise editing a profile would wipe those values to empty.
		'current_org'          => sanitize_text_field( $_POST['current_org'] ?? '' ),
		'current_designation'  => sanitize_text_field( $_POST['current_designation'] ?? '' ),
		'industry'             => sanitize_text_field( $_POST['industry'] ?? '' ),
		'years_experience'     => sanitize_text_field( $_POST['years_experience'] ?? '' ),
		'bio'                  => sanitize_textarea_field( $_POST['bio'] ?? '' ),
	);

	// approval_status is deliberately NOT edited here -- editing a profile must
	// never silently change its status. That is what the Approve / Reject buttons
	// on the list page are for; new profiles are set to 'pending' below.

	// Profile photo, chosen from the WordPress media library (wp.media). We store
	// the selected attachment ID rather than re-uploading, so reusing the same
	// image never creates a duplicate. '0' clears the photo; an absent/invalid
	// value leaves the existing one untouched.
	if ( isset( $_POST['profile_photo_id'] ) ) {
		$photo_id = (int) $_POST['profile_photo_id'];

		if ( 0 === $photo_id ) {
			$data['profile_photo_id'] = 0;
		} elseif ( $photo_id > 0 && wp_attachment_is_image( $photo_id ) ) {
			$data['profile_photo_id'] = $photo_id;
		}
	}

	if ( $profile_id ) {
		// ---- EDIT: update the existing row (email/user_id untouched) ----
		$data['updated_date'] = current_time( 'mysql' );
		$wpdb->update( $table, $data, array( 'id' => $profile_id ) );

	} else {
		// ---- ADD: also need a WordPress login account, since none exists yet ----
		if ( email_exists( $email ) ) {
			wp_redirect( add_query_arg( 'msc_form_errors', rawurlencode( 'An account with this email already exists.' ), $redirect_back ) );
			exit;
		}

		$username = sanitize_user( current( explode( '@', $email ) ) );
		if ( username_exists( $username ) ) {
			$username .= '_' . wp_generate_password( 4, false );
		}

		// First/last name are optional now -- fall back to the username so the
		// account doesn't end up with a blank display name.
		$full_name = trim( $data['first_name'] . ' ' . $data['last_name'] );

		$user_id = wp_insert_user( array(
			'user_login'   => $username,
			'user_email'   => $email,
			'user_pass'    => wp_generate_password( 20, true ),
			'first_name'   => $data['first_name'],
			'last_name'    => $data['last_name'],
			'display_name' => $full_name ? $full_name : $username,
			'role'         => 'alumni',
		) );

		if ( is_wp_error( $user_id ) ) {
			wp_redirect( add_query_arg( 'msc_form_errors', rawurlencode( $user_id->get_error_message() ), $redirect_back ) );
			exit;
		}

		$data['user_id']         = $user_id;
		$data['email']           = $email;
		$data['registered_date'] = current_time( 'mysql' );
		$data['approval_status'] = 'pending';

		update_user_meta( $user_id, 'approval_status', 'pending' );

		$wpdb->insert( $table, $data );
	}

	$result_message = $profile_id ? 'Alumni profile updated successfully.' : 'New alumni profile created successfully.';
	msc_set_flash_notice( 'success', $result_message );
	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}

// ============================================================
// 9. DELETE HANDLER
// ============================================================

/**
 * Permanently delete a registration (row + login account). Reached directly
 * from the "Delete" row action -- there is no Trash/soft-delete step.
 */
add_action( 'admin_post_msc_delete_alumni', 'msc_handle_delete_alumni' );
function msc_handle_delete_alumni() {
	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	$profile_id = isset( $_GET['profile_id'] ) ? absint( $_GET['profile_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_alumni_delete_' . $profile_id )
		|| ! $profile_id ) {
		wp_die( 'Security check failed.' );
	}

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $profile_id ) );

	if ( $row ) {
		// Delete the profile row.
		$wpdb->delete( $table, array( 'id' => $profile_id ), array( '%d' ) );

		// Also delete the linked WordPress login account.
		if ( $row->user_id ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $row->user_id );
		}
	}

	msc_set_flash_notice( 'success', 'Alumni profile deleted.' );
	wp_redirect( admin_url( 'admin.php?page=msc-alumni-approvals' ) );
	exit;
}