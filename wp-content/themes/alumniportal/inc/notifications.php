<?php
/**
 * Broadcast notifications to the alumni base.
 *
 *   New event published  -> announcement to every approved alumni (newsletter).
 *   New career published  -> notification to every approved alumni.
 *
 * Both fire on the transition into "publish" and are guarded by a per-post flag
 * so a later re-save never re-sends. Recipients are the approved alumni only.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email addresses of every approved alumni.
 *
 * @return string[]
 */
function alumniportal_approved_alumni_emails() {
	$emails = array();

	$users = get_users(
		array(
			'role'   => 'alumni',
			'fields' => array( 'ID', 'user_email' ),
		)
	);

	foreach ( $users as $user ) {
		$status = function_exists( 'alumniportal_approval_status' )
			? alumniportal_approval_status( $user->ID )
			: get_user_meta( $user->ID, 'approval_status', true );

		if ( 'approved' === $status && is_email( $user->user_email ) ) {
			$emails[] = $user->user_email;
		}
	}

	return array_values( array_unique( $emails ) );
}

/**
 * Announce a newly published event or career to the alumni base.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Previous status.
 * @param WP_Post $post       Post.
 */
function alumniportal_broadcast_on_publish( $new_status, $old_status, $post ) {
	if ( 'publish' !== $new_status || 'publish' === $old_status ) {
		return;
	}

	if ( ! in_array( $post->post_type, array( 'alumni_event', 'alumni_career' ), true ) ) {
		return;
	}

	// Send exactly once per post, however many times it is later re-saved.
	if ( get_post_meta( $post->ID, '_alumniportal_broadcast_sent', true ) ) {
		return;
	}

	$recipients = alumniportal_approved_alumni_emails();

	// Mark as sent even with no recipients, so it does not retry on every save.
	update_post_meta( $post->ID, '_alumniportal_broadcast_sent', 1 );

	if ( ! $recipients ) {
		return;
	}

	$is_event = ( 'alumni_event' === $post->post_type );

	$subject = $is_event
		? sprintf( 'New alumni event: %s', $post->post_title )
		: sprintf( 'New opportunity: %s', $post->post_title );

	$intro = $is_event
		? 'A new event has been added to the MSC Alumni Network.'
		: 'A new career opportunity has been posted on the MSC Alumni Network.';

	$url = home_url( $is_event ? '/#events' : '/#careers' );

	$heading = function_exists( 'msc_alumni_email_heading' )
		? msc_alumni_email_heading( $is_event ? 'New event' : 'New opportunity' )
		: '';
	$button = function_exists( 'msc_alumni_email_button' )
		? msc_alumni_email_button( $url, $is_event ? 'View event' : 'View opportunity' )
		: '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'View', 'alumniportal' ) . '</a></p>';

	$body = $heading . sprintf(
		'<p>%1$s</p><p><strong>%2$s</strong></p>%3$s',
		esc_html( $intro ),
		esc_html( $post->post_title ),
		$button
	);

	foreach ( $recipients as $to ) {
		if ( function_exists( 'alumniportal_mail' ) ) {
			alumniportal_mail( $to, $subject, $body );
		} else {
			wp_mail( $to, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
		}
	}
}
add_action( 'transition_post_status', 'alumniportal_broadcast_on_publish', 10, 3 );

/**
 * ==========================================================================
 * NOTIFICATION BELL — announcements list, with per-item read/unread state.
 * ==========================================================================
 * No email here; this only powers the dropdown in header-dashboard.php.
 * "Read" is tracked as a single "last seen" timestamp per user: anything
 * published after that timestamp is unread. Opening the dropdown bumps the
 * timestamp to now (see the AJAX handler below).
 */

/**
 * Recent announcements for the bell dropdown, each flagged read/unread.
 *
 * @param int $limit How many to fetch.
 * @return array[] Each item: array( 'post' => WP_Post, 'unread' => bool ).
 */
function alumniportal_get_bell_notifications( $limit = 10 ) {
	if ( ! is_user_logged_in() ) {
		return array();
	}

	$posts = get_posts( array(
		'post_type'      => 'alumni_announcement',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );

	$last_seen = (int) get_user_meta( get_current_user_id(), 'alumniportal_last_seen_announcement_time', true );

	$items = array();
	foreach ( $posts as $post ) {
		$items[] = array(
			'post'   => $post,
			'unread' => strtotime( $post->post_date ) > $last_seen,
		);
	}

	return $items;
}

/**
 * How many of the current user's announcements are still unread — drives the
 * little count badge on the bell icon itself.
 *
 * @return int
 */
function alumniportal_get_unread_announcement_count() {
	$count = 0;
	foreach ( alumniportal_get_bell_notifications( 20 ) as $item ) {
		if ( $item['unread'] ) {
			$count++;
		}
	}
	return $count;
}

/**
 * AJAX: bump the "last seen" timestamp to now, marking every announcement as read.
 * Fired the moment the bell dropdown is opened (see the inline JS in header-dashboard.php).
 */
add_action( 'wp_ajax_alumniportal_mark_announcements_read', 'alumniportal_handle_mark_announcements_read' );
function alumniportal_handle_mark_announcements_read() {
	if ( ! is_user_logged_in() || ! check_ajax_referer( 'alumniportal_bell', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Invalid request.' ), 403 );
	}

	update_user_meta( get_current_user_id(), 'alumniportal_last_seen_announcement_time', time() );
	wp_send_json_success();
}