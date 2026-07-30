<?php
/**
 * Alumni story submissions.
 *
 * Alumni write stories from their own dashboard. They hold edit_posts but not
 * publish_posts, so WordPress forces their submissions to "pending" — that is
 * the review queue. When an administrator publishes one it appears on the
 * landing page automatically.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reviewed post types need an author.
 *
 * Two reasons: "edit only your own" has nothing to key off without one, and the
 * admin list cannot show an Author column for a post type that does not support
 * authors. CPT UI registers these types, so we adjust the arguments on the way
 * through rather than redefining them — otherwise the two would fight.
 *
 * @param array  $args      Post type arguments.
 * @param string $post_type Post type slug.
 * @return array
 */
function alumniportal_story_post_type_args( $args, $post_type ) {
	if ( ! alumniportal_approval_labels( $post_type ) ) {
		return $args;
	}

	$supports = isset( $args['supports'] ) && is_array( $args['supports'] ) ? $args['supports'] : array();

	if ( ! in_array( 'author', $supports, true ) ) {
		$supports[] = 'author';
	}

	$args['supports'] = $supports;

	// Ownership is enforced through meta caps, which requires this to be on.
	$args['map_meta_cap'] = true;

	return $args;
}
add_filter( 'register_post_type_args', 'alumniportal_story_post_type_args', 10, 2 );

/**
 * Force alumni submissions to pending, whatever status was requested.
 *
 * Belt and braces. WordPress already downgrades publish to pending for anyone
 * without publish_posts, but a dashboard that passes post_status explicitly
 * could slip a story straight to publish, so we pin it here as well.
 *
 * @param array $data    Sanitised post data heading for the database.
 * @param array $postarr Raw post data.
 * @return array
 */
function alumniportal_force_story_pending( $data, $postarr ) {
	// Applies to every reviewed type (stories and events alike).
	if ( ! alumniportal_approval_labels( $data['post_type'] ) ) {
		return $data;
	}

	// Administrators publish and unpublish freely.
	if ( current_user_can( 'manage_options' ) ) {
		return $data;
	}

	if ( ! alumniportal_is_alumni() ) {
		return $data;
	}

	// Let them keep working on a draft; only block them reaching publish — or,
	// for stories, any of the reviewer-only stages that sit before it.
	$blocked = array( 'publish', 'future', 'private', 'in_review', 'shortlisted', 'approved' );

	if ( in_array( $data['post_status'], $blocked, true ) ) {
		$data['post_status'] = 'pending';
	}

	return $data;
}
add_filter( 'wp_insert_post_data', 'alumniportal_force_story_pending', 10, 2 );

/**
 * Tell the administrators a story is waiting for review.
 *
 * @param int     $post_id Post.
 * @param WP_Post $post    Post object.
 */
function alumniportal_notify_story_pending( $post_id, $post ) {
	$labels = function_exists( 'alumniportal_approval_labels' ) ? alumniportal_approval_labels( $post->post_type ) : null;
	if ( ! $labels || 'pending' !== $post->post_status ) {
		return;
	}
	$lower = $labels['lower']; // "story" or "event"

	// Only mail on the transition into pending, not on every later save.
	if ( get_post_meta( $post_id, '_alumniportal_pending_notified', true ) ) {
		return;
	}

	update_post_meta( $post_id, '_alumniportal_pending_notified', 1 );

	$author = get_userdata( $post->post_author );
	// Link to the review (View) screen with the Approve / Reject buttons, not the editor.
	$review_url = function_exists( 'alumniportal_approval_view_url' )
		? alumniportal_approval_view_url( $post_id )
		: get_edit_post_link( $post_id, '' );

	/* translators: %s: story or event. */
	$review_label = sprintf( __( 'Review the %s', 'alumniportal' ), $lower );
	$heading      = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( sprintf( /* translators: %s: story or event. */ __( 'A %s is waiting for review', 'alumniportal' ), $lower ) ) : '';
	$button       = function_exists( 'msc_alumni_email_button' )
		? msc_alumni_email_button( $review_url, $review_label )
		: '<p><a href="' . esc_url( $review_url ) . '">' . esc_html( $review_label ) . '</a></p>';

	$body = $heading . sprintf(
		'<p>A new alumni %1$s is waiting for review.</p>
		<p><strong>Title:</strong> %2$s<br>
		<strong>By:</strong> %3$s</p>
		%4$s',
		esc_html( $lower ),
		esc_html( $post->post_title ),
		esc_html( $author ? $author->display_name : __( 'Unknown', 'alumniportal' ) ),
		$button
	);

	alumniportal_mail(
		get_option( 'admin_email' ),
		/* translators: 1: site name, 2: story or event. */
		sprintf( __( '[%1$s] New alumni %2$s awaiting review', 'alumniportal' ), get_bloginfo( 'name' ), $lower ),
		$body
	);
}

/**
 * Tell the author their story went live.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Previous status.
 * @param WP_Post $post       Post.
 */
function alumniportal_story_status_changed( $new_status, $old_status, $post ) {
	$labels = function_exists( 'alumniportal_approval_labels' ) ? alumniportal_approval_labels( $post->post_type ) : null;
	if ( ! $labels || $new_status === $old_status ) {
		return;
	}

	if ( 'pending' === $new_status ) {
		alumniportal_notify_story_pending( $post->ID, $post );
		return;
	}

	// The middle of the story pipeline — In Review, Shortlisted, Approved — each
	// tell the author where their story has got to. Published and Rejected keep
	// their own emails below and in the approvals module.
	if ( function_exists( 'alumniportal_uses_story_stages' ) && alumniportal_uses_story_stages( $post->post_type ) ) {
		alumniportal_email_story_stage( $post, $new_status );
	}

	if ( 'publish' !== $new_status ) {
		return;
	}

	$author = get_userdata( $post->post_author );

	if ( ! $author || ! in_array( 'alumni', (array) $author->roles, true ) ) {
		return;
	}

	$lower    = $labels['lower']; // "story" or "event"
	$view_url = home_url( 'alumni_event' === $post->post_type ? '/#events' : '/#stories' );
	$heading  = function_exists( 'msc_alumni_email_heading' ) ? msc_alumni_email_heading( sprintf( /* translators: %s: story or event. */ __( 'Your %s is live!', 'alumniportal' ), $lower ) ) : '';
	$button   = function_exists( 'msc_alumni_email_button' )
		? msc_alumni_email_button( $view_url, __( 'View it on the site', 'alumniportal' ) )
		: '<p><a href="' . esc_url( $view_url ) . '">' . esc_html__( 'View it on the site', 'alumniportal' ) . '</a></p>';

	$body = $heading . sprintf(
		'<p>Hi %1$s,</p>
		<p>Good news — your %2$s <strong>%3$s</strong> has been <strong style="color:#00a32a;">approved</strong> and is now live on the MSC alumni site.</p>
		%4$s',
		esc_html( $author->first_name ? $author->first_name : $author->display_name ),
		esc_html( $lower ),
		esc_html( $post->post_title ),
		$button
	);

	/* translators: %s: story or event. */
	alumniportal_mail( $author->user_email, sprintf( __( 'Your alumni %s is live', 'alumniportal' ), $lower ), $body );
}
add_action( 'transition_post_status', 'alumniportal_story_status_changed', 10, 3 );

/**
 * Is this an alumni (and not also staff)?
 *
 * @param int|WP_User|null $user User, ID, or null for the current user.
 * @return bool
 */
function alumniportal_is_alumni( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	$user = is_numeric( $user ) ? get_userdata( $user ) : $user;

	if ( ! $user instanceof WP_User || ! $user->exists() ) {
		return false;
	}

	// An administrator who also holds the alumni role is still staff.
	if ( user_can( $user, 'manage_options' ) ) {
		return false;
	}

	return in_array( 'alumni', (array) $user->roles, true );
}

/**
 * On the Stories / Events admin lists, an alumni sees only their own posts.
 *
 * WordPress lists these by the edit_posts capability, which is enough to show
 * the screen but not to scope it to one author, so we pin the query to the
 * current user. Administrators (and anyone with edit_others_posts) see them all.
 *
 * @param WP_Query $query The query about to run.
 */
function alumniportal_scope_alumni_lists_to_own( $query ) {
	global $pagenow;

	if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() ) {
		return;
	}

	if ( ! in_array( $query->get( 'post_type' ), array_keys( alumniportal_approval_types() ), true ) ) {
		return;
	}

	if ( ! alumniportal_is_alumni() ) {
		return;
	}

	$query->set( 'author', get_current_user_id() );
}
add_action( 'pre_get_posts', 'alumniportal_scope_alumni_lists_to_own' );

/**
 * Give the alumni role the capabilities it needs to manage its own submissions.
 *
 * They can create and edit their own stories and events (including after an
 * administrator has published one), but never publish or touch anyone else's —
 * publishing stays with the review queue. Runs once, then a version flag skips it.
 */
function alumniportal_sync_alumni_caps() {
	if ( 'v1' === get_option( 'alumniportal_alumni_caps_version' ) ) {
		return;
	}

	$role = get_role( 'alumni' );

	if ( $role ) {
		$grant = array( 'read', 'upload_files', 'edit_posts', 'delete_posts', 'edit_published_posts', 'delete_published_posts' );
		foreach ( $grant as $cap ) {
			$role->add_cap( $cap );
		}

		// These stay off so approval is always required and nobody edits others' work.
		foreach ( array( 'publish_posts', 'edit_others_posts', 'delete_others_posts' ) as $cap ) {
			$role->remove_cap( $cap );
		}
	}

	update_option( 'alumniportal_alumni_caps_version', 'v1' );
}
add_action( 'admin_init', 'alumniportal_sync_alumni_caps' );
