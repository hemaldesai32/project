<?php
/**
 * File: story-workflow.php
 * Required from functions.php BEFORE approvals-content.php, which reads the
 * stage list defined here.
 *
 * The review pipeline for alumni stories:
 *
 *     Pending -> In Review -> Shortlisted -> Approved -> Published
 *                                                \
 *                                                 Rejected  (at any point)
 *
 * A story is only on the public site once it reaches Published. The four
 * stages before it are working states: the reviewer moves a story along as
 * they get to it, and approving is a sign-off, not the moment it goes live.
 *
 * Events are deliberately left alone — they keep the simpler
 * pending / published / rejected flow they already had.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post type this pipeline applies to.
 */
const ALUMNIPORTAL_STORY_POST_TYPE = 'alumni_story';

/**
 * Does this post type use the staged pipeline?
 *
 * @param string $post_type Post type.
 * @return bool
 */
function alumniportal_uses_story_stages( $post_type ) {
	return ALUMNIPORTAL_STORY_POST_TYPE === $post_type;
}

/**
 * Every stage, in the order a story travels through them.
 *
 * 'pending' and 'publish' are core statuses; the three in the middle and
 * 'rejected' are registered by the theme.
 *
 * @return array Status slug => label.
 */
function alumniportal_story_stages() {
	return array(
		'pending'     => __( 'Pending', 'alumniportal' ),
		'in_review'   => __( 'In Review', 'alumniportal' ),
		'shortlisted' => __( 'Shortlisted', 'alumniportal' ),
		'approved'    => __( 'Approved', 'alumniportal' ),
		'publish'     => __( 'Published', 'alumniportal' ),
		'rejected'    => __( 'Rejected', 'alumniportal' ),
	);
}

/**
 * The colour each stage is drawn in on the list screen.
 *
 * @return array Status slug => hex colour.
 */
function alumniportal_story_stage_colors() {
	return array(
		'pending'     => '#b26b00',
		'in_review'   => '#2271b1',
		'shortlisted' => '#7048e8',
		'approved'    => '#1a7f37',
		'publish'     => '#0f5132',
		'rejected'    => '#b32d2e',
	);
}

/**
 * Is this a stage a story can be moved to?
 *
 * @param string $stage Status slug.
 * @return bool
 */
function alumniportal_is_story_stage( $stage ) {
	return array_key_exists( $stage, alumniportal_story_stages() );
}

/**
 * What the author is told at each stage.
 *
 * Only the three middle stages live here. Published and Rejected already have
 * their own emails (see alumniportal_story_status_changed() and
 * alumniportal_email_submission_rejected()), and Pending is the confirmation
 * the author gets on submitting.
 *
 * @return array Stage slug => subject / heading / paragraphs.
 */
function alumniportal_story_stage_emails() {
	return array(
		'in_review'   => array(
			'subject' => __( 'Your alumni story is being reviewed', 'alumniportal' ),
			'heading' => __( 'Your story is being reviewed', 'alumniportal' ),
			'lines'   => array(
				__( 'Good news — your story <strong>%s</strong> has been picked up by our team and is now being reviewed.', 'alumniportal' ),
				__( 'There is nothing you need to do. We will email you again as it moves along.', 'alumniportal' ),
			),
		),
		'shortlisted' => array(
			'subject' => __( 'Your alumni story has been shortlisted', 'alumniportal' ),
			'heading' => __( 'Your story has been shortlisted', 'alumniportal' ),
			'lines'   => array(
				__( 'Your story <strong>%s</strong> has been <strong style="color:#7048e8;">shortlisted</strong> — our team liked it and it is now in line for publishing.', 'alumniportal' ),
				__( 'We will let you know once it has been approved.', 'alumniportal' ),
			),
		),
		'approved'    => array(
			'subject' => __( 'Your alumni story has been approved', 'alumniportal' ),
			'heading' => __( 'Your story has been approved', 'alumniportal' ),
			'lines'   => array(
				__( 'Your story <strong>%s</strong> has been <strong style="color:#1a7f37;">approved</strong>. Thank you for sharing it with the MSC Alumni Network.', 'alumniportal' ),
				__( 'It will go live on the site shortly — we will email you the moment it is published.', 'alumniportal' ),
			),
		),
	);
}

/**
 * Tell a story's author it has moved to a new stage.
 *
 * Built the same way as every other email the theme sends: an inner body of
 * heading, paragraphs and a button, handed to alumniportal_mail(), which drops
 * it into the shared navy-header / footer shell. Never pass an already-wrapped
 * template here — it would print the header bar and footer twice.
 *
 * Nothing is sent when the author is staff; an administrator does not need an
 * email about a story they just moved themselves.
 *
 * @param WP_Post $post  Story.
 * @param string  $stage Stage it moved to.
 */
function alumniportal_email_story_stage( $post, $stage ) {
	$emails = alumniportal_story_stage_emails();

	if ( ! isset( $emails[ $stage ] ) || ! $post instanceof WP_Post ) {
		return;
	}

	$author = get_userdata( $post->post_author );

	if ( ! $author || ! in_array( 'alumni', (array) $author->roles, true ) ) {
		return;
	}

	$email      = $emails[ $stage ];
	$first_name = $author->first_name ? $author->first_name : $author->display_name;

	$stories_url = function_exists( 'alumniportal_dashboard_page_url' )
		? alumniportal_dashboard_page_url( array( 'section' => 'stories' ) )
		: home_url( '/alumni-dashboard/' );

	$heading = function_exists( 'msc_alumni_email_heading' )
		? msc_alumni_email_heading( $email['heading'] )
		: '';

	$body = $heading . '<p>' . sprintf(
		/* translators: %s: author's first name. */
		esc_html__( 'Hi %s,', 'alumniportal' ),
		esc_html( $first_name )
	) . '</p>';

	// The first line carries the story title; the rest are plain paragraphs.
	foreach ( $email['lines'] as $index => $line ) {
		$body .= '<p>' . ( 0 === $index ? sprintf( $line, esc_html( $post->post_title ) ) : $line ) . '</p>';
	}

	$body .= function_exists( 'msc_alumni_email_button' )
		? msc_alumni_email_button( $stories_url, __( 'View your stories', 'alumniportal' ) )
		: '<p><a href="' . esc_url( $stories_url ) . '">' . esc_html__( 'View your stories', 'alumniportal' ) . '</a></p>';

	$body .= '<p style="margin-top:24px;">' . esc_html__( 'Warm regards,', 'alumniportal' )
		. '<br><strong>' . esc_html__( 'The MSC Alumni Team', 'alumniportal' ) . '</strong></p>';

	alumniportal_mail( $author->user_email, $email['subject'], $body );
}

/**
 * Register the three middle stages.
 *
 * None of them are public — a story is only readable on the site once it is
 * Published — but all three show in the admin list and its status filters, so
 * a story can never drop out of sight mid-review.
 */
function alumniportal_register_story_stages() {
	$stages = array(
		'in_review'   => array(
			'label'  => _x( 'In Review', 'post status', 'alumniportal' ),
			/* translators: %s: number of items in review. */
			'plural' => _n_noop( 'In Review <span class="count">(%s)</span>', 'In Review <span class="count">(%s)</span>', 'alumniportal' ),
		),
		'shortlisted' => array(
			'label'  => _x( 'Shortlisted', 'post status', 'alumniportal' ),
			/* translators: %s: number of shortlisted items. */
			'plural' => _n_noop( 'Shortlisted <span class="count">(%s)</span>', 'Shortlisted <span class="count">(%s)</span>', 'alumniportal' ),
		),
		'approved'    => array(
			'label'  => _x( 'Approved', 'post status', 'alumniportal' ),
			/* translators: %s: number of approved items. */
			'plural' => _n_noop( 'Approved <span class="count">(%s)</span>', 'Approved <span class="count">(%s)</span>', 'alumniportal' ),
		),
	);

	foreach ( $stages as $slug => $stage ) {
		register_post_status(
			$slug,
			array(
				'label'                     => $stage['label'],
				'public'                    => false,
				'internal'                  => false,
				'protected'                 => true,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => $stage['plural'],
			)
		);
	}
}
add_action( 'init', 'alumniportal_register_story_stages' );
