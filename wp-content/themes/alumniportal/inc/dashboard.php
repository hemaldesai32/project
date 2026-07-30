<?php
/**
 * Alumni member dashboard (front-end, post-login).
 *
 * Access control, data helpers and form handlers for the /alumni-dashboard/ page.
 * The markup lives in page-alumni-dashboard.php. Phase 1 covers the CRITICAL/HIGH
 * features: greeting, edit profile, careers, referral form, change password, logout.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL of the alumni dashboard page.
 *
 * @param array $args Optional query args (e.g. section, msg).
 * @return string
 */
function alumniportal_dashboard_page_url( $args = array() ) {
	$page = get_page_by_path( 'alumni-dashboard' );
	$url  = $page ? get_permalink( $page ) : home_url( '/alumni-dashboard/' );

	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * The current user's profile row from wp_msc_alumni_profiles.
 *
 * @return object|null
 */
function alumniportal_current_profile() {
	if ( ! is_user_logged_in() ) {
		return null;
	}

	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	return $wpdb->get_row(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT 1", get_current_user_id() )
	);
}

/**
 * Only signed-in alumni may see the dashboard.
 *
 * Guests are sent to the login page; a logged-in non-alumni (an administrator
 * previewing) is left alone.
 */
function alumniportal_dashboard_guard() {
	if ( ! is_page( 'alumni-dashboard' ) ) {
		return;
	}

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( alumniportal_login_page_url( array( 'redirect_to' => 'dashboard' ) ) );
		exit;
	}
}
add_action( 'template_redirect', 'alumniportal_dashboard_guard', 5 );

/**
 * Store referrals as a private post type so the admin can review them.
 */
function alumniportal_register_referral_cpt() {
	register_post_type(
		'alumni_referral',
		array(
			'labels'          => array(
				'name'          => __( 'Referrals', 'alumniportal' ),
				'singular_name' => __( 'Referral', 'alumniportal' ),
				// The referral edit screen is read-only, so it reads as a View —
				// this relabels the "Edit Post" heading to "View Referral".
				'edit_item'     => __( 'View Referral', 'alumniportal' ),
				'view_item'     => __( 'View Referral', 'alumniportal' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-groups',
			'menu_position'   => 27,
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
			'supports'        => array( 'title' ),
		)
	);
}
add_action( 'init', 'alumniportal_register_referral_cpt' );

/**
 * Admin list columns for the Referrals screen -- show the submitted data
 * directly instead of just the auto-generated post title.
 */
function alumniportal_referral_columns( $columns ) {
	unset( $columns['date'] );
	$columns['candidate_name']   = __( 'Candidate', 'alumniportal' );
	$columns['candidate_email']  = __( 'Email', 'alumniportal' );
	$columns['candidate_role']   = __( 'Role', 'alumniportal' );
	$columns['candidate_link']   = __( 'LinkedIn', 'alumniportal' );
	$columns['candidate_resume'] = __( 'Resume', 'alumniportal' );
	$columns['referred_by']      = __( 'Referred by', 'alumniportal' );
	$columns['date']             = __( 'Date', 'alumniportal' );
	return $columns;
}
add_filter( 'manage_alumni_referral_posts_columns', 'alumniportal_referral_columns' );

function alumniportal_referral_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'candidate_name':
			$name = get_post_meta( $post_id, 'candidate_name', true );
			echo '<strong><a href="' . esc_url( alumniportal_referral_view_url( $post_id ) ) . '">' . esc_html( $name ) . '</a></strong>';
			break;

		case 'candidate_email':
			$email = get_post_meta( $post_id, 'candidate_email', true );
			echo $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '—';
			break;

		case 'candidate_role':
			echo esc_html( get_post_meta( $post_id, 'candidate_role', true ) ?: '—' );
			break;

		case 'candidate_link':
			$link = get_post_meta( $post_id, 'candidate_link', true );
			echo $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'View profile', 'alumniportal' ) . '</a>' : '—';
			break;

		case 'candidate_resume':
			$resume_id  = (int) get_post_meta( $post_id, 'candidate_resume_id', true );
			$resume_url = $resume_id ? wp_get_attachment_url( $resume_id ) : '';
			echo $resume_url ? '<a href="' . esc_url( $resume_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'View resume', 'alumniportal' ) . '</a>' : '—';
			break;

		case 'referred_by':
			$referrer_id = (int) get_post_meta( $post_id, 'referred_by', true );
			$referrer    = $referrer_id ? get_userdata( $referrer_id ) : false;
			echo $referrer ? esc_html( $referrer->display_name ) : '—';
			break;
	}
}
add_action( 'manage_alumni_referral_posts_custom_column', 'alumniportal_referral_column_content', 10, 2 );

/**
 * Full referral detail on the single edit screen -- the post title alone
 * ("Name (referred by X)") doesn't show the rest of what was submitted.
 */
function alumniportal_referral_meta_box() {
	add_meta_box(
		'alumniportal_referral_details',
		__( 'Referral Details', 'alumniportal' ),
		'alumniportal_referral_meta_box_render',
		'alumni_referral',
		'normal',
		'high'
	);

	// Read-only screen: drop the Publish/Update box so there is no way to save,
	// and the redundant slug/author boxes. The referral is only ever viewed here.
	remove_meta_box( 'submitdiv', 'alumni_referral', 'side' );
	remove_meta_box( 'slugdiv', 'alumni_referral', 'normal' );
}
add_action( 'add_meta_boxes', 'alumniportal_referral_meta_box' );

/**
 * Make the Referrals screens view-only for the admin.
 *
 * Referrals are created by alumni from the front-end form; the admin only reviews
 * them. This removes the Edit / Quick Edit row actions on the list, and on the
 * detail screen locks the auto-generated title so nothing can be changed (the
 * Publish/Update box is already removed in alumniportal_referral_meta_box()).
 *
 * @param array   $actions Row action links.
 * @param WP_Post $post    Current row's post.
 * @return array
 */
function alumniportal_referral_row_actions( $actions, $post ) {
	if ( 'alumni_referral' === $post->post_type ) {
		unset( $actions['edit'], $actions['inline hide-if-no-js'] );
	}

	return $actions;
}
add_filter( 'post_row_actions', 'alumniportal_referral_row_actions', 10, 2 );

/**
 * Lock the title field on the Referral detail screen so it reads as a pure view.
 */
function alumniportal_referral_lock_title() {
	$screen = get_current_screen();

	if ( ! $screen || 'alumni_referral' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}

	echo '<style>#titlediv #title{background:#f6f7f7;cursor:default;}</style>';
	echo '<script>document.addEventListener("DOMContentLoaded",function(){var t=document.getElementById("title");if(t){t.readOnly=true;}});</script>';
}
add_action( 'admin_head', 'alumniportal_referral_lock_title' );

/**
 * Force the Referral detail screen to a single, full-width column.
 *
 * With the Publish box removed there are no side meta boxes, so the default
 * two-column layout would leave the right half empty; one column makes the
 * Referral Details span the full width.
 *
 * @return int
 */
function alumniportal_referral_one_column() {
	return 1;
}
add_filter( 'get_user_option_screen_layout_alumni_referral', 'alumniportal_referral_one_column' );

/**
 * URL of the read-only "View Referral" admin page for a referral.
 *
 * @param int $post_id Referral post ID.
 * @return string
 */
function alumniportal_referral_view_url( $post_id ) {
	return add_query_arg(
		array(
			'page'     => 'alumni-referral-view',
			'referral' => (int) $post_id,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * Register the hidden "View Referral" page — no menu item, reached from the list.
 *
 * A private CPT has only an edit screen (post.php?action=edit); this gives the
 * referral a genuine view URL (admin.php?page=alumni-referral-view&referral=ID)
 * with no "edit" in it, matching the read-only nature of the screen.
 */
function alumniportal_referral_view_page() {
	add_submenu_page(
		'', // Hidden: not shown under any menu.
		__( 'View Referral', 'alumniportal' ),
		__( 'View Referral', 'alumniportal' ),
		'edit_posts',
		'alumni-referral-view',
		'alumniportal_referral_view_render'
	);
}
add_action( 'admin_menu', 'alumniportal_referral_view_page' );

/**
 * Render the read-only View Referral page.
 */
function alumniportal_referral_view_render() {
	$post_id = isset( $_GET['referral'] ) ? (int) $_GET['referral'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$post    = $post_id ? get_post( $post_id ) : null;

	echo '<div class="wrap">';

	if ( ! $post || 'alumni_referral' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
		echo '<h1>' . esc_html__( 'Referral not found', 'alumniportal' ) . '</h1></div>';
		return;
	}

	$back = add_query_arg( array( 'post_type' => 'alumni_referral' ), admin_url( 'edit.php' ) );

	echo '<h1>' . esc_html( get_the_title( $post ) ) . '</h1>';
	echo '<p><a href="' . esc_url( $back ) . '">&larr; ' . esc_html__( 'Back to Referrals', 'alumniportal' ) . '</a></p>';
	echo '<div class="postbox" style="max-width:920px;margin-top:12px;"><div class="inside">';
	alumniportal_referral_meta_box_render( $post );
	echo '</div></div></div>';
}

/**
 * Send the default post.php edit screen for a referral to the View page, so every
 * route — the list link, a bookmarked edit URL — lands on the clean view URL.
 * Only the "edit" action is diverted; trash/delete and other actions pass through.
 */
function alumniportal_referral_redirect_edit_to_view() {
	$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;                              // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( 'edit' === $action && $post_id && 'alumni_referral' === get_post_type( $post_id ) ) {
		wp_safe_redirect( alumniportal_referral_view_url( $post_id ) );
		exit;
	}
}
add_action( 'load-post.php', 'alumniportal_referral_redirect_edit_to_view' );

function alumniportal_referral_meta_box_render( $post ) {
	$name        = get_post_meta( $post->ID, 'candidate_name', true );
	$email       = get_post_meta( $post->ID, 'candidate_email', true );
	$role        = get_post_meta( $post->ID, 'candidate_role', true );
	$link        = get_post_meta( $post->ID, 'candidate_link', true );
	$notes       = get_post_meta( $post->ID, 'candidate_notes', true );
	$resume_id   = (int) get_post_meta( $post->ID, 'candidate_resume_id', true );
	$resume_url  = $resume_id ? wp_get_attachment_url( $resume_id ) : '';
	$referrer_id = (int) get_post_meta( $post->ID, 'referred_by', true );
	$referrer    = $referrer_id ? get_userdata( $referrer_id ) : false;

	// Read-only view: referrals are submitted by alumni and the admin only views
	// them, so no inputs and no nonce are printed (without the nonce the save
	// handler below always bails, so nothing can overwrite the record).
	$dash = '<span style="color:#a7aaad;">&mdash;</span>';
	?>
	<table class="form-table">
		<tr><th style="width:200px;"><?php esc_html_e( 'Candidate name', 'alumniportal' ); ?></th>
			<td><?php echo $name ? esc_html( $name ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
		<tr><th><?php esc_html_e( 'Candidate email', 'alumniportal' ); ?></th>
			<td><?php echo $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
		<tr><th><?php esc_html_e( 'Role / position', 'alumniportal' ); ?></th>
			<td><?php echo $role ? esc_html( $role ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
		<tr><th><?php esc_html_e( 'LinkedIn / profile link', 'alumniportal' ); ?></th>
			<td><?php echo $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $link ) . '</a>' : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
		<tr><th><?php esc_html_e( 'Resume', 'alumniportal' ); ?></th>
			<td><?php echo $resume_url ? '<a href="' . esc_url( $resume_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'View resume', 'alumniportal' ) . '</a>' : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
		<tr><th><?php esc_html_e( 'Why they were referred', 'alumniportal' ); ?></th>
			<td><?php echo $notes ? nl2br( esc_html( $notes ) ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
		<tr><th><?php esc_html_e( 'Referred by', 'alumniportal' ); ?></th>
			<td><?php echo $referrer ? esc_html( $referrer->display_name . ' (' . $referrer->user_email . ')' ) : $dash; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
	</table>
	<?php
}

/**
 * Persist edits made in the Referral Details meta box when an admin updates
 * the post from wp-admin. Mirrors the validation/upload used when the alumni
 * originally submits the referral, minus the "required" checks — an admin
 * editing an existing record shouldn't get blocked by a field being blank.
 *
 * @param int $post_id Post ID.
 */
function alumniportal_save_referral_meta( $post_id ) {
	if ( ! isset( $_POST['alumniportal_referral_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['alumniportal_referral_meta_nonce'] ) ), 'alumniportal_save_referral_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( 'alumni_referral' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, 'candidate_name', sanitize_text_field( wp_unslash( $_POST['candidate_name'] ?? '' ) ) );
	update_post_meta( $post_id, 'candidate_email', sanitize_email( wp_unslash( $_POST['candidate_email'] ?? '' ) ) );
	update_post_meta( $post_id, 'candidate_role', sanitize_text_field( wp_unslash( $_POST['candidate_role'] ?? '' ) ) );
	update_post_meta( $post_id, 'candidate_link', esc_url_raw( wp_unslash( $_POST['candidate_link'] ?? '' ) ) );
	update_post_meta( $post_id, 'candidate_notes', sanitize_textarea_field( wp_unslash( $_POST['candidate_notes'] ?? '' ) ) );

	// Only replace the resume if a new file was actually chosen.
	$resume_id = alumniportal_dashboard_upload( 'candidate_resume' );
	if ( $resume_id ) {
		update_post_meta( $post_id, 'candidate_resume_id', $resume_id );
	}

	// Keep the post title in sync with an edited candidate name.
	$name        = sanitize_text_field( wp_unslash( $_POST['candidate_name'] ?? '' ) );
	$referrer_id = (int) get_post_meta( $post_id, 'referred_by', true );
	$referrer    = $referrer_id ? get_userdata( $referrer_id ) : false;
	if ( $name && $referrer ) {
		remove_action( 'save_post_alumni_referral', 'alumniportal_save_referral_meta' );
		wp_update_post(
			array(
				'ID'         => $post_id,
				/* translators: 1: candidate name, 2: referrer name. */
				'post_title' => sprintf( __( '%1$s (referred by %2$s)', 'alumniportal' ), $name, $referrer->display_name ),
			)
		);
		add_action( 'save_post_alumni_referral', 'alumniportal_save_referral_meta' );
	}
}
add_action( 'save_post_alumni_referral', 'alumniportal_save_referral_meta' );

/* -------------------------------------------------------------------------
 * Form handling — all three dashboard forms, before any output.
 * ---------------------------------------------------------------------- */

/**
 * Route the dashboard's POST requests.
 */
function alumniportal_dashboard_handle_forms() {
	if ( ! is_page( 'alumni-dashboard' ) || ! is_user_logged_in() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}

	if ( isset( $_POST['ap_profile_nonce'] ) ) {
		alumniportal_dashboard_save_profile();
	} elseif ( isset( $_POST['ap_referral_nonce'] ) ) {
		alumniportal_dashboard_save_referral();
	} elseif ( isset( $_POST['ap_password_nonce'] ) ) {
		alumniportal_dashboard_change_password();
	} elseif ( isset( $_POST['ap_story_nonce'] ) ) {
		alumniportal_dashboard_save_story();
	} elseif ( isset( $_POST['ap_event_nonce'] ) ) {
		alumniportal_dashboard_save_event();
	}
}

/**
 * The current alumni's own submissions of a reviewed post type.
 *
 * @param string $post_type alumni_story | alumni_event.
 * @return WP_Post[]
 */
function alumniportal_dashboard_my_posts( $post_type ) {
	$statuses = array( 'pending', 'publish', 'rejected', 'draft' );

	// Stories pass through extra review stages; without them listed here an
	// author's story would disappear from this table the moment a reviewer
	// picked it up, and reappear only once it was published.
	if ( function_exists( 'alumniportal_uses_story_stages' ) && alumniportal_uses_story_stages( $post_type ) ) {
		$statuses = array_unique( array_merge( $statuses, array_keys( alumniportal_story_stages() ) ) );
	}

	return get_posts(
		array(
			'post_type'      => $post_type,
			'author'         => get_current_user_id(),
			'post_status'    => $statuses,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

/**
 * Upload a form file and return the attachment ID, or 0.
 *
 * @param string $field File input name.
 * @return int
 */
function alumniportal_dashboard_upload( $field ) {
	if ( empty( $_FILES[ $field ]['name'] ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$attachment_id = media_handle_upload( $field, 0 );

	return is_wp_error( $attachment_id ) ? 0 : (int) $attachment_id;
}

/**
 * Submit a story. Created as pending; the admin approves it in the existing
 * Alumni Stories review flow, which then publishes it to the landing page.
 */
function alumniportal_dashboard_save_story() {
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ap_story_nonce'] ) ), 'ap_story' ) ) {
		alumniportal_dashboard_redirect( 'stories', 'nonce' );
	}

	$title    = sanitize_text_field( wp_unslash( $_POST['story_name'] ?? '' ) );
	$meta     = sanitize_text_field( wp_unslash( $_POST['story_meta'] ?? '' ) );
	$text     = sanitize_textarea_field( wp_unslash( $_POST['story_text'] ?? '' ) );
	$link_url = esc_url_raw( wp_unslash( $_POST['story_link'] ?? '' ) );

	if ( ! $title ) {
		alumniportal_dashboard_redirect( 'stories', 'invalid' );
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'alumni_story',
			'post_status'  => 'pending',
			'post_title'   => $title,
			'post_content' => $text,
			'post_author'  => get_current_user_id(),
		)
	);

	// Save the ACF fields the landing page actually reads (story_text + story_link),
	// not just post_content.
	if ( $post_id && ! is_wp_error( $post_id ) && function_exists( 'update_field' ) ) {
		if ( $meta ) {
			update_field( 'story_meta', $meta, $post_id );
		}
		if ( $text ) {
			update_field( 'story_text', $text, $post_id );
		}
		if ( $link_url ) {
			update_field( 'story_link', array( 'title' => __( 'Read story', 'alumniportal' ), 'url' => $link_url, 'target' => '' ), $post_id );
		}
		$photo = alumniportal_dashboard_upload( 'story_photo' );
		if ( $photo ) {
			update_field( 'story_photo', $photo, $post_id );
		}
	}

	alumniportal_dashboard_redirect( 'stories', 'submitted' );
}

/**
 * Submit an event. Created as pending; approved in the existing review flow.
 */
function alumniportal_dashboard_save_event() {
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ap_event_nonce'] ) ), 'ap_event' ) ) {
		alumniportal_dashboard_redirect( 'events', 'nonce' );
	}

	$title = sanitize_text_field( wp_unslash( $_POST['event_title'] ?? '' ) );

	if ( ! $title ) {
		alumniportal_dashboard_redirect( 'events', 'invalid' );
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'alumni_event',
			'post_status' => 'pending',
			'post_title'  => $title,
			'post_author' => get_current_user_id(),
		)
	);

	if ( $post_id && ! is_wp_error( $post_id ) && function_exists( 'update_field' ) ) {
		$fields = array(
			'event_text'     => sanitize_textarea_field( wp_unslash( $_POST['event_text'] ?? '' ) ),
			'event_date'     => sanitize_text_field( wp_unslash( $_POST['event_date'] ?? '' ) ),
			'event_time'     => sanitize_text_field( wp_unslash( $_POST['event_time'] ?? '' ) ),
			'event_location' => sanitize_text_field( wp_unslash( $_POST['event_location'] ?? '' ) ),
			'event_badge'    => sanitize_text_field( wp_unslash( $_POST['event_badge'] ?? '' ) ),
		);
		foreach ( $fields as $key => $value ) {
			if ( '' !== $value ) {
				update_field( $key, $value, $post_id );
			}
		}
		$image = alumniportal_dashboard_upload( 'event_image' );
		if ( $image ) {
			update_field( 'event_image', $image, $post_id );
		}
	}

	alumniportal_dashboard_redirect( 'events', 'submitted' );
}
add_action( 'template_redirect', 'alumniportal_dashboard_handle_forms', 6 );

/**
 * The Edit Profile form's field errors + previously typed value, if the last
 * submission failed validation. Read-once — clears itself after fetching, so
 * it doesn't linger and reappear on a later page load.
 *
 * @return array { errors: array<field,message>, old: array<field,value> }
 */
function alumniportal_dashboard_profile_flash() {
	if ( ! is_user_logged_in() ) {
		return array(
			'errors' => array(),
			'old'    => array(),
		);
	}

	$key   = 'alumniportal_profile_errors_' . get_current_user_id();
	$flash = get_transient( $key );

	if ( ! $flash ) {
		return array(
			'errors' => array(),
			'old'    => array(),
		);
	}

	delete_transient( $key );

	return array(
		'errors' => isset( $flash['errors'] ) && is_array( $flash['errors'] ) ? $flash['errors'] : array(),
		'old'    => isset( $flash['old'] ) && is_array( $flash['old'] ) ? $flash['old'] : array(),
	);
}

/**
 * Save the "Edit profile" form to wp_msc_alumni_profiles.
 */
function alumniportal_dashboard_save_profile() {
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ap_profile_nonce'] ) ), 'ap_profile' ) ) {
		alumniportal_dashboard_redirect( 'profile', 'nonce' );
	}

	global $wpdb;
	$table   = $wpdb->prefix . 'msc_alumni_profiles';
	$user_id = get_current_user_id();

	// Server-side validation (backstop for the client-side checks).
	// Only LinkedIn is required and validated here — email isn't part of this
	// form (it's shown read-only), so LinkedIn is the one field this form owns
	// that needs to stay mandatory. Every other field is free-form.
	$field_errors = array();
	$linkedin_raw = trim( wp_unslash( $_POST['linkedin'] ?? '' ) );

	if ( '' === $linkedin_raw ) {
		$field_errors['linkedin'] = __( 'LinkedIn profile is required.', 'alumniportal' );
	} elseif ( ! preg_match( '#^https?://\S+\.\S+#i', $linkedin_raw ) ) {
		$field_errors['linkedin'] = __( 'Please enter a valid URL starting with http:// or https://.', 'alumniportal' );
	}

	if ( $field_errors ) {
		// Stashed for one request only, so the profile page can show the
		// message under the right field (and keep what they typed) after
		// the redirect — a plain query flag can't carry per-field detail.
		set_transient(
			'alumniportal_profile_errors_' . $user_id,
			array(
				'errors' => $field_errors,
				'old'    => array( 'linkedin' => $linkedin_raw ),
			),
			MINUTE_IN_SECONDS
		);
		alumniportal_dashboard_redirect( 'profile', 'invalid' );
	}

	// Employee ID, Business unit, Office location, Designation at MSC, Year joined,
	// Year left and Reporting manager are set at registration and are no longer
	// shown/editable on the dashboard, so they're intentionally excluded here —
	// otherwise every profile save would overwrite the existing values with ''.
	$text_fields = array(
		'first_name', 'last_name', 'gender', 'mobile', 'country', 'city',
		'current_org', 'current_designation', 'industry',
	);

	$data    = array();
	$formats = array();
	foreach ( $text_fields as $field ) {
		$data[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ?? '' ) );
		$formats[]      = '%s';
	}

	$data['linkedin']         = esc_url_raw( wp_unslash( $_POST['linkedin'] ?? '' ) );
	$formats[]                = '%s';
	$data['years_experience'] = sanitize_text_field( wp_unslash( $_POST['years_experience'] ?? '' ) );
	$formats[]                = '%s';
	$data['bio']              = sanitize_textarea_field( wp_unslash( $_POST['bio'] ?? '' ) );
	$formats[]                = '%s';
	$data['updated_date']     = current_time( 'mysql' );
	$formats[]                = '%s';

	// Profile photo, chosen from the WordPress media library (wp.media). We store
	// the selected attachment's ID rather than re-uploading a file, so picking the
	// same image again reuses it instead of creating a duplicate in the library.
	// '0' means the user cleared their photo. A non-numeric/absent value leaves the
	// existing photo untouched (the field simply isn't added to $data).
	if ( isset( $_POST['profile_photo_id'] ) ) {
		$photo_id = (int) $_POST['profile_photo_id'];

		if ( 0 === $photo_id ) {
			$data['profile_photo_id'] = 0;
			$formats[]                = '%d';
		} elseif ( $photo_id > 0 && 'attachment' === get_post_type( $photo_id ) && wp_attachment_is_image( $photo_id ) ) {
			$data['profile_photo_id'] = $photo_id;
			$formats[]                = '%d';
		}
	}

	// Keep the WordPress display name in step with the profile name.
	wp_update_user(
		array(
			'ID'           => $user_id,
			'first_name'   => $data['first_name'],
			'last_name'    => $data['last_name'],
			'display_name' => trim( $data['first_name'] . ' ' . $data['last_name'] ),
		)
	);

	$wpdb->update( $table, $data, array( 'user_id' => $user_id ), $formats, array( '%d' ) );

	alumniportal_dashboard_redirect( 'profile', 'saved' );
}

/**
 * Save the "Refer someone" form and email the admin.
 */
function alumniportal_dashboard_save_referral() {
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ap_referral_nonce'] ) ), 'ap_referral' ) ) {
		alumniportal_dashboard_redirect( 'refer', 'nonce' );
	}

	$name  = sanitize_text_field( wp_unslash( $_POST['candidate_name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['candidate_email'] ?? '' ) );
	$role  = sanitize_text_field( wp_unslash( $_POST['candidate_role'] ?? '' ) );
	$link  = esc_url_raw( wp_unslash( $_POST['candidate_link'] ?? '' ) );
	$notes = sanitize_textarea_field( wp_unslash( $_POST['candidate_notes'] ?? '' ) );

	if ( ! $name || ! $email || ! is_email( $email )
		|| ! preg_match( '/^[\p{L}\s\'\-]+$/u', $name )
		|| ( ! empty( $_POST['candidate_link'] ) && ! preg_match( '#^https?://\S+\.\S+#i', trim( wp_unslash( $_POST['candidate_link'] ) ) ) ) ) {
		alumniportal_dashboard_redirect( 'refer', 'invalid' );
	}

	$referrer = wp_get_current_user();

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'alumni_referral',
			'post_status' => 'publish',
			/* translators: 1: candidate name, 2: referrer name. */
			'post_title'  => sprintf( __( '%1$s (referred by %2$s)', 'alumniportal' ), $name, $referrer->display_name ),
		)
	);

	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, 'candidate_name', $name );
		update_post_meta( $post_id, 'candidate_email', $email );
		update_post_meta( $post_id, 'candidate_role', $role );
		update_post_meta( $post_id, 'candidate_link', $link );
		update_post_meta( $post_id, 'candidate_notes', $notes );
		update_post_meta( $post_id, 'referred_by', $referrer->ID );

		$resume_id = alumniportal_dashboard_upload( 'candidate_resume' );
		if ( $resume_id ) {
			update_post_meta( $post_id, 'candidate_resume_id', $resume_id );
		}
	}

	$heading = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( 'New referral submitted' ) : '';
	$resume_link = ! empty( $resume_id ) ? wp_get_attachment_url( $resume_id ) : '';
	$body    = $heading . sprintf(
		'<p><strong>%1$s</strong> referred a candidate to the MSC Alumni Network.</p>
		<p><strong>Candidate:</strong> %2$s<br>
		<strong>Email:</strong> %3$s<br>
		<strong>Role:</strong> %4$s<br>
		<strong>Profile:</strong> %5$s<br>
		<strong>Resume:</strong> %6$s</p>
		<p><strong>Notes:</strong><br>%7$s</p>',
		esc_html( $referrer->display_name ),
		esc_html( $name ),
		esc_html( $email ),
		esc_html( $role ? $role : '—' ),
		$link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $link ) . '</a>' : '—',
		$resume_link ? '<a href="' . esc_url( $resume_link ) . '">' . esc_html__( 'View resume', 'alumniportal' ) . '</a>' : '—',
		nl2br( esc_html( $notes ? $notes : '—' ) )
	);

	if ( function_exists( 'alumniportal_mail' ) ) {
		alumniportal_mail( get_option( 'admin_email' ), 'New referral: ' . $name, $body );
	} else {
		wp_mail( get_option( 'admin_email' ), 'New referral: ' . $name, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	alumniportal_dashboard_redirect( 'refer', 'sent' );
}

/**
 * Change the current user's password.
 */
function alumniportal_dashboard_change_password() {
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ap_password_nonce'] ) ), 'ap_password' ) ) {
		alumniportal_dashboard_redirect( 'password', 'nonce' );
	}

	$user    = wp_get_current_user();
	$current = (string) wp_unslash( $_POST['current_password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$new     = (string) wp_unslash( $_POST['new_password'] ?? '' );     // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$confirm = (string) wp_unslash( $_POST['confirm_password'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
		alumniportal_dashboard_redirect( 'password', 'wrong_current' );
	}
	if ( strlen( $new ) < 8 ) {
		alumniportal_dashboard_redirect( 'password', 'too_short' );
	}
	if ( $new !== $confirm ) {
		alumniportal_dashboard_redirect( 'password', 'mismatch' );
	}

	wp_set_password( $new, $user->ID );

	// wp_set_password destroys the session, so sign the user straight back in.
	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true );

	alumniportal_dashboard_redirect( 'password', 'changed' );
}

/**
 * Redirect back to a dashboard section with a status flag (PRG pattern).
 *
 * @param string $section Section slug.
 * @param string $msg     Status key.
 */
function alumniportal_dashboard_redirect( $section, $msg ) {
	wp_safe_redirect( alumniportal_dashboard_page_url( array( 'section' => $section, 'msg' => $msg ) ) );
	exit;
}