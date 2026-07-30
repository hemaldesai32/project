<?php
/**
 * Template Name: Alumni Dashboard
 *
 * Front-end member area for signed-in alumni. Access control and all form
 * processing live in inc/dashboard.php; this file is presentation only.
 *
 * Phase 1 (CRITICAL/HIGH): greeting, edit profile, careers, referral, change
 * password, logout. MEDIUM features (directory, submit story, announcements)
 * come later. The markup is intentionally plain — a custom design drops in here.
 *
 * @package AlumniPortal
 */

// Loads header-dashboard.php (logo + notification + logout only, no nav
// menu) instead of the main site header.php — see that file for details.

// Dashicons is only auto-loaded in wp-admin; this page uses a couple of its
// icons (dashicons-format-image, dashicons-admin-users) as placeholders when
// a story/career has no featured photo, so pull it in here manually — must
// happen before get_header()/wp_head() below or it won't be printed.
wp_enqueue_style( 'dashicons' );

get_header( 'dashboard' );

$ad_user    = wp_get_current_user();
$ad_profile = function_exists( 'alumniportal_current_profile' ) ? alumniportal_current_profile() : null;
$ad_section = isset( $_GET['section'] ) ? sanitize_key( $_GET['section'] ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ad_msg     = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : '';                 // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ad_name = $ad_profile ? trim( $ad_profile->first_name . ' ' . $ad_profile->last_name ) : $ad_user->display_name;

$ad_avatar_url        = alumniportal_image( 'profile-img.png' );
$ad_avatar_is_default = true;
if ( $ad_profile && ! empty( $ad_profile->profile_photo_id ) ) {
	$ad_uploaded_avatar = wp_get_attachment_image_url( (int) $ad_profile->profile_photo_id, 'thumbnail' );
	$ad_uploaded_file   = get_attached_file( (int) $ad_profile->profile_photo_id );

	if ( $ad_uploaded_avatar && ( ! $ad_uploaded_file || file_exists( $ad_uploaded_file ) ) ) {
		$ad_avatar_url        = $ad_uploaded_avatar;
		$ad_avatar_is_default = false;
	}
}

// Reads a profile column safely.
$ap = function ( $field ) use ( $ad_profile ) {
	return $ad_profile && isset( $ad_profile->$field ) ? esc_attr( $ad_profile->$field ) : '';
};

// Resolves an ACF image field to a URL, whatever its "Return Format" is set
// to (Array, Image ID, or URL) — so this works regardless of the field's
// current config.
$ad_acf_image_url = function ( $field, $post_id ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	$value = get_field( $field, $post_id );
	if ( empty( $value ) ) {
		return '';
	}
	if ( is_array( $value ) ) {
		return isset( $value['url'] ) ? $value['url'] : '';
	}
	if ( is_numeric( $value ) ) {
		$url = wp_get_attachment_image_url( (int) $value, 'medium' );
		return $url ? $url : '';
	}
	return $value; // already a URL string
};

$ad_nav = array(
	'overview' => __( 'Dashboard', 'alumniportal' ),
	'profile'  => __( 'Edit Profile', 'alumniportal' ),
	'stories'  => __( 'My Stories', 'alumniportal' ),
	'events'   => __( 'My Events', 'alumniportal' ),
	'careers'  => __( 'Careers', 'alumniportal' ),
	'refer'    => __( 'Refer Someone', 'alumniportal' ),
	'password' => __( 'Change Password', 'alumniportal' ),
);

// inc/temporarily-hidden.php drops the parked sections (Careers, Refer Someone)
// from this list. The section markup further down is left in place, so nothing
// has to be rewritten when they come back.
$ad_nav = apply_filters( 'alumniportal_dashboard_nav', $ad_nav );

// A section that is off the menu is unreachable by its own URL too, not just
// missing a link.
if ( 'overview' !== $ad_section && function_exists( 'alumniportal_section_hidden' ) && alumniportal_section_hidden( $ad_section ) ) {
	$ad_section = 'overview';
}

// Status label + colour for a submitted story/event.
//
// Stories run the longer pipeline (see inc/story-workflow.php), so the author
// sees where theirs actually sits rather than a flat "pending" until the day it
// appears. Events still have the three simple outcomes.
$ad_status = function ( $status, $post_type = '' ) {
	if ( 'alumni_story' === $post_type ) {
		switch ( $status ) {
			case 'publish':
				return array( 'ok', __( 'Published · live', 'alumniportal' ) );
			case 'approved':
				return array( 'ok', __( 'Approved · publishing soon', 'alumniportal' ) );
			case 'shortlisted':
				return array( 'pending', __( 'Shortlisted', 'alumniportal' ) );
			case 'in_review':
				return array( 'pending', __( 'In review', 'alumniportal' ) );
			case 'rejected':
				return array( 'err', __( 'Rejected', 'alumniportal' ) );
			default:
				return array( 'pending', __( 'Pending review', 'alumniportal' ) );
		}
	}

	switch ( $status ) {
		case 'publish':
			return array( 'ok', __( 'Approved · live', 'alumniportal' ) );
		case 'rejected':
			return array( 'err', __( 'Rejected', 'alumniportal' ) );
		default:
			return array( 'pending', __( 'Pending review', 'alumniportal' ) );
	}
};

// Flash messages keyed by ?msg=.
$ad_notices = array(
	'saved'         => array( 'ok', __( 'Your profile has been updated.', 'alumniportal' ) ),
	'sent'          => array( 'ok', __( 'Thank you — your referral has been submitted.', 'alumniportal' ) ),
	'changed'       => array( 'ok', __( 'Your password has been changed.', 'alumniportal' ) ),
	'invalid'       => array( 'err', __( 'Please complete the required fields.', 'alumniportal' ) ),
	'submitted'     => array( 'ok', __( 'Received! Your submission is pending review by an administrator.', 'alumniportal' ) ),
	'wrong_current' => array( 'err', __( 'Your current password is incorrect.', 'alumniportal' ) ),
	'too_short'     => array( 'err', __( 'The new password must be at least 8 characters.', 'alumniportal' ) ),
	'mismatch'      => array( 'err', __( 'The new passwords do not match.', 'alumniportal' ) ),
	'nonce'         => array( 'err', __( 'Your session expired. Please try again.', 'alumniportal' ) ),
);
$ad_notice = isset( $ad_notices[ $ad_msg ] ) ? $ad_notices[ $ad_msg ] : null;

// Field-level errors for the Edit Profile form, if the last save failed
// validation (currently only LinkedIn can produce one — see dashboard.php).
$ad_profile_flash  = function_exists( 'alumniportal_dashboard_profile_flash' ) ? alumniportal_dashboard_profile_flash() : array( 'errors' => array(), 'old' => array() );
$ad_field_errors   = $ad_profile_flash['errors'];
$ad_old            = $ad_profile_flash['old'];

// Echoes an inline error message right under a profile field, if one exists for it.
$fe = function ( $key ) use ( $ad_field_errors ) {
	if ( ! empty( $ad_field_errors[ $key ] ) ) {
		echo '<p class="ad-field-error">' . esc_html( $ad_field_errors[ $key ] ) . '</p>';
	}
};
?>

<section class="alumni-dashboard common-section">
	<div class="custom-container">
		<div class="ad-layout">

			<!-- Sidebar -->
			<aside class="ad-sidebar">
				<div class="ad-user">
					<img class="ad-avatar<?php echo $ad_avatar_is_default ? ' ad-avatar-default' : ''; ?>" src="<?php echo esc_url( $ad_avatar_url ); ?>" alt="">
					<div>
						<strong><?php echo esc_html( $ad_name ); ?></strong>
						<?php if ( $ad_profile && $ad_profile->current_org ) : ?>
							<span><?php echo esc_html( $ad_profile->current_org ); ?></span>
						<?php endif; ?>
					</div>
				</div>

				<nav class="ad-nav">
					<ul>
						<?php foreach ( $ad_nav as $key => $label ) : ?>
							<li>
								<a href="<?php echo esc_url( alumniportal_dashboard_page_url( array( 'section' => $key ) ) ); ?>" class="<?php echo $ad_section === $key ? 'is-active' : ''; ?>">
									<?php echo esc_html( $label ); ?>
								</a>
							</li>
						<?php endforeach; ?>
						<li class="ad-logout">
							<a href="<?php echo esc_url( wp_logout_url() ); ?>"><?php esc_html_e( 'Logout', 'alumniportal' ); ?></a>
						</li>
					</ul>
				</nav>
			</aside>

			<!-- Content -->
			<div class="ad-content">

				<?php if ( $ad_notice ) : ?>
					<div class="ad-alert ad-alert-<?php echo esc_attr( $ad_notice[0] ); ?>"><?php echo esc_html( $ad_notice[1] ); ?></div>
				<?php endif; ?>

				<?php if ( 'overview' === $ad_section ) : ?>

					<?php
					// Latest published announcement (Super Admin creates these
					// from wp-admin > Announcements, just like a normal Post).
					$ad_announcement_posts = get_posts( array(
						'post_type'      => 'alumni_announcement',
						'post_status'    => 'publish',
						'posts_per_page' => 1,
					) );
					$ad_announcement = $ad_announcement_posts ? $ad_announcement_posts[0] : null;
					?>

					<?php if ( $ad_announcement ) : ?>
						<div class="ad-announcement">
							<h2 class="ad-announcement-heading"><?php echo esc_html( get_the_title( $ad_announcement ) ); ?></h2>
							<p class="ad-announcement-text"><?php echo esc_html( wp_trim_words( $ad_announcement->post_content, 28 ) ); ?></p>
							<a href="<?php echo esc_url( get_permalink( $ad_announcement ) ); ?>" class="ad-announcement-readmore"><?php esc_html_e( 'Read more', 'alumniportal' ); ?></a>
						</div>
					<?php endif; ?>

					<div class="ad-overview-grid">

						<!-- Box 1: Latest Story -->
						<div class="ad-overview-box">
							<?php
							$ad_latest_story_posts = get_posts( array( 'post_type' => 'alumni_story', 'post_status' => 'publish', 'posts_per_page' => 1 ) );
							$ad_latest_story = $ad_latest_story_posts ? $ad_latest_story_posts[0] : null;
							?>
							<?php if ( $ad_latest_story ) : ?>
								<?php
								$ad_story_img = $ad_acf_image_url( 'story_photo', $ad_latest_story->ID );
								if ( ! $ad_story_img && has_post_thumbnail( $ad_latest_story ) ) {
									$ad_story_img = get_the_post_thumbnail_url( $ad_latest_story, 'medium' );
								}
								?>
								<?php if ( $ad_story_img ) : ?>
									<img src="<?php echo esc_url( $ad_story_img ); ?>" alt="" class="ad-overview-image">
								<?php else : ?>
									<div class="ad-overview-image ad-overview-image-empty"><span class="dashicons dashicons-format-image"></span></div>
								<?php endif; ?>
								<h3 class="ad-overview-heading"><?php echo esc_html( get_the_title( $ad_latest_story ) ); ?></h3>
							<?php else : ?>
								<div class="ad-overview-image ad-overview-image-empty"><span class="dashicons dashicons-format-image"></span></div>
								<h3 class="ad-overview-heading ad-overview-heading-muted"><?php esc_html_e( 'No stories yet', 'alumniportal' ); ?></h3>
							<?php endif; ?>
							<a href="<?php echo esc_url( alumniportal_dashboard_page_url( array( 'section' => 'stories' ) ) ); ?>" class="ad-overview-link"><?php esc_html_e( 'Submit new story', 'alumniportal' ); ?></a>
						</div>

						<!-- Box 2: Latest Career -->
						<div class="ad-overview-box">
							<?php
							$ad_latest_career_posts = get_posts( array( 'post_type' => 'alumni_career', 'post_status' => 'publish', 'posts_per_page' => 1 ) );
							$ad_latest_career = $ad_latest_career_posts ? $ad_latest_career_posts[0] : null;
							?>
							<?php if ( $ad_latest_career ) : ?>
								<?php if ( has_post_thumbnail( $ad_latest_career ) ) : ?>
									<img src="<?php echo esc_url( get_the_post_thumbnail_url( $ad_latest_career, 'medium' ) ); ?>" alt="" class="ad-overview-image">
								<?php else : ?>
									<img src="<?php echo esc_url( home_url( '/wp-content/uploads/2026/07/msc-journey-left-img.png' ) ); ?>" alt="" class="ad-overview-image">
								<?php endif; ?>
								<h3 class="ad-overview-heading"><?php echo esc_html( get_the_title( $ad_latest_career ) ); ?></h3>
							<?php else : ?>
								<img src="<?php echo esc_url( home_url( '/wp-content/uploads/2026/07/msc-journey-left-img.png' ) ); ?>" alt="" class="ad-overview-image">
								<h3 class="ad-overview-heading ad-overview-heading-muted"><?php esc_html_e( 'No openings yet', 'alumniportal' ); ?></h3>
							<?php endif; ?>
							<?php // Inert for now: the Careers section is off the menu, so this button
								// has nowhere to go yet. Swap the href back to
								// alumniportal_dashboard_page_url( array( 'section' => 'careers' ) )
								// when the section is switched back on. ?>
							<a href="javascript:void(0);" class="ad-overview-link"><?php esc_html_e( 'Read more', 'alumniportal' ); ?></a>
						</div>

						<!-- Box 3: Latest Event -->
						<div class="ad-overview-box">
							<?php
							$ad_latest_event_posts = get_posts( array( 'post_type' => 'alumni_event', 'post_status' => 'publish', 'posts_per_page' => 1 ) );
							$ad_latest_event = $ad_latest_event_posts ? $ad_latest_event_posts[0] : null;
							?>
							<?php if ( $ad_latest_event ) : ?>
								<?php
								$ad_event_img = $ad_acf_image_url( 'event_image', $ad_latest_event->ID );
								if ( ! $ad_event_img && has_post_thumbnail( $ad_latest_event ) ) {
									$ad_event_img = get_the_post_thumbnail_url( $ad_latest_event, 'medium' );
								}
								if ( ! $ad_event_img ) {
									$ad_event_img = home_url( '/wp-content/uploads/2026/07/msc-journey-left-img.png' );
								}
								?>
								<img src="<?php echo esc_url( $ad_event_img ); ?>" alt="" class="ad-overview-image">
								<h3 class="ad-overview-heading"><?php echo esc_html( get_the_title( $ad_latest_event ) ); ?></h3>
							<?php else : ?>
								<img src="<?php echo esc_url( home_url( '/wp-content/uploads/2026/07/msc-journey-left-img.png' ) ); ?>" alt="" class="ad-overview-image">
								<h3 class="ad-overview-heading ad-overview-heading-muted"><?php esc_html_e( 'No upcoming events', 'alumniportal' ); ?></h3>
							<?php endif; ?>
							<?php // Inert for now, same as the Careers button above: there is no event
								// registration to point at yet. Give this an href when one exists. ?>
							<a href="javascript:void(0);" class="ad-overview-link"><?php esc_html_e( 'Register now', 'alumniportal' ); ?></a>
						</div>

					</div>

				<?php elseif ( 'profile' === $ad_section ) : ?>

					<div style="display:flex;flex-direction:column;gap:2px;margin-bottom:22px;">
						<h1 style="margin:0;font-size:22px;font-weight:700;color:#12376b;"><?php esc_html_e( 'Edit Profile', 'alumniportal' ); ?></h1>
						<span style="font-size:13.5px;color:#667085;"><?php esc_html_e( 'Keep your details current so alumni can find and reach you.', 'alumniportal' ); ?></span>
					</div>

					<form class="ad-form" method="post" enctype="multipart/form-data" novalidate style="display:flex;flex-direction:column;gap:24px;">
						<?php wp_nonce_field( 'ap_profile', 'ap_profile_nonce' ); ?>

						<?php
						// Profile photo is chosen from the WordPress media library
						// (wp.media) rather than a raw file input, so selecting the
						// same picture again reuses its existing attachment instead
						// of uploading a duplicate every time. JS lives in
						// js/alumni-dashboard.js; the save handler reads profile_photo_id.
						// Class names (ad-photo-select / ad-photo-remove / ad-photo-input
						// / ad-photo-preview / ad-photo-img) are left exactly as before so
						// that existing JS keeps working -- only the visual styling here
						// is new. The "no photo yet" placeholder behaviour (image left
						// hidden, same as it always has been) is unchanged too.
						$ad_photo_id  = ( $ad_profile && ! empty( $ad_profile->profile_photo_id ) ) ? (int) $ad_profile->profile_photo_id : 0;
						$ad_photo_src = $ad_photo_id ? wp_get_attachment_image_url( $ad_photo_id, 'thumbnail' ) : '';
						?>
						<section style="background:#ffffff;border:1px solid #e7ebf1;border-radius:16px;padding:24px 28px;display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
							<span class="ad-photo-preview" style="width:82px;height:82px;border-radius:50%;overflow:hidden;flex:none;background:#eef1f6;display:flex;align-items:center;justify-content:center;">
								<img class="ad-photo-img<?php echo $ad_avatar_is_default && ! $ad_photo_src ? ' ad-avatar-default' : ''; ?>" style="width:100%;height:100%;object-fit:cover;display:block;" src="<?php echo esc_url( $ad_photo_src ? $ad_photo_src : $ad_avatar_url ); ?>" alt="">
							</span>
							<div style="display:flex;flex-direction:column;gap:4px;min-width:0;">
								<span style="font-size:17px;font-weight:700;color:#12376b;"><?php echo esc_html( $ad_name ); ?></span>
								<span style="font-size:13.5px;color:#667085;"><?php esc_html_e( 'Profile photo · JPG or PNG, square, at least 400×400px.', 'alumniportal' ); ?></span>
							</div>
							<div style="flex:1;"></div>
							<div style="display:flex;align-items:center;gap:10px;">
								<button type="button" class="ad-photo-select" style="border:none;background:#ef8022;color:#ffffff;font-family:inherit;font-weight:700;font-size:14px;padding:11px 22px;border-radius:10px;cursor:pointer;"><?php echo $ad_photo_id ? esc_html__( 'Change image', 'alumniportal' ) : esc_html__( 'Select image', 'alumniportal' ); ?></button>
								<button type="button" class="ad-photo-remove" style="border:1px solid #e7ebf1;background:#ffffff;color:#475467;font-family:inherit;font-weight:600;font-size:14px;padding:11px 20px;border-radius:10px;cursor:pointer;"<?php echo $ad_photo_id ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'alumniportal' ); ?></button>
							</div>
							<input type="hidden" name="profile_photo_id" class="ad-photo-input" value="<?php echo esc_attr( $ad_photo_id ); ?>">
						</section>

						<section style="background:#ffffff;border:1px solid #e7ebf1;border-radius:16px;padding:28px;display:flex;flex-direction:column;gap:22px;">
							<div style="display:flex;flex-direction:column;gap:4px;">
								<h2 style="margin:0;font-size:18px;font-weight:700;color:#12376b;"><?php esc_html_e( 'Personal details', 'alumniportal' ); ?></h2>
								<span style="font-size:13.5px;color:#667085;"><?php esc_html_e( 'Your name and contact information.', 'alumniportal' ); ?></span>
							</div>
							<div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:20px 24px;">
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'First name', 'alumniportal' ); ?></span>
									<input type="text" name="first_name" value="<?php echo $ap( 'first_name' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Last name', 'alumniportal' ); ?></span>
									<input type="text" name="last_name" value="<?php echo $ap( 'last_name' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Gender', 'alumniportal' ); ?></span>
									<select name="gender" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background-color:#ffffff;border:1px solid #dfe4ec;border-radius:10px;cursor:pointer;">
										<?php
										$ad_g = $ad_profile ? $ad_profile->gender : '';
										foreach ( array( '' => __( 'Prefer not to say', 'alumniportal' ), 'female' => 'Female', 'male' => 'Male', 'other' => 'Other' ) as $gv => $gl ) {
											printf( '<option value="%s"%s>%s</option>', esc_attr( $gv ), selected( $ad_g, $gv, false ), esc_html( $gl ) );
										}
										?>
									</select>
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Email', 'alumniportal' ); ?>
										<span style="font-size:11.5px;font-weight:600;color:#667085;background:#f4f6f9;border-radius:20px;padding:2px 9px;"><?php esc_html_e( 'Read only', 'alumniportal' ); ?></span>
									</span>
									<input type="email" value="<?php echo esc_attr( $ad_user->user_email ); ?>" disabled style="height:46px;padding:0 14px;font-size:15px;color:#667085;background:#f4f6f9;border:1px solid #e7ebf1;border-radius:10px;cursor:not-allowed;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Mobile', 'alumniportal' ); ?></span>
									<input type="text" name="mobile" value="<?php echo $ap( 'mobile' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="display:flex;align-items:center;gap:5px;font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'LinkedIn', 'alumniportal' ); ?><span style="color:#d92d20;">*</span></span>
									<input type="url" name="linkedin" value="<?php echo esc_attr( isset( $ad_old['linkedin'] ) ? $ad_old['linkedin'] : $ap( 'linkedin' ) ); ?>" required style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
									<?php $fe( 'linkedin' ); ?>
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Country', 'alumniportal' ); ?></span>
									<input type="text" name="country" value="<?php echo $ap( 'country' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'City', 'alumniportal' ); ?></span>
									<input type="text" name="city" value="<?php echo $ap( 'city' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
							</div>
						</section>

						<section style="background:#ffffff;border:1px solid #e7ebf1;border-radius:16px;padding:28px;display:flex;flex-direction:column;gap:22px;">
							<div style="display:flex;flex-direction:column;gap:4px;">
								<h2 style="margin:0;font-size:18px;font-weight:700;color:#12376b;"><?php esc_html_e( 'Professional details', 'alumniportal' ); ?></h2>
								<span style="font-size:13.5px;color:#667085;"><?php esc_html_e( 'Where you work today and what you focus on.', 'alumniportal' ); ?></span>
							</div>
							<div style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:20px 24px;">
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Current organization', 'alumniportal' ); ?></span>
									<input type="text" name="current_org" value="<?php echo $ap( 'current_org' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Current designation', 'alumniportal' ); ?></span>
									<input type="text" name="current_designation" value="<?php echo $ap( 'current_designation' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Industry', 'alumniportal' ); ?></span>
									<input type="text" name="industry" value="<?php echo $ap( 'industry' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
								<label style="display:flex;flex-direction:column;gap:7px;">
									<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Years of experience', 'alumniportal' ); ?></span>
									<input type="number" name="years_experience" min="0" max="60" value="<?php echo $ap( 'years_experience' ); ?>" style="height:46px;padding:0 14px;font-size:15px;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;">
								</label>
							</div>
						</section>

						<section style="background:#ffffff;border:1px solid #e7ebf1;border-radius:16px;padding:28px;display:flex;flex-direction:column;gap:22px;">
							<div style="display:flex;flex-direction:column;gap:4px;">
								<h2 style="margin:0;font-size:18px;font-weight:700;color:#12376b;"><?php esc_html_e( 'About you', 'alumniportal' ); ?></h2>
								<span style="font-size:13.5px;color:#667085;"><?php esc_html_e( 'This is what other alumni see on your profile card.', 'alumniportal' ); ?></span>
							</div>
							<label style="display:flex;flex-direction:column;gap:7px;">
								<span style="font-size:13.5px;font-weight:600;color:#344054;"><?php esc_html_e( 'Bio', 'alumniportal' ); ?></span>
								<textarea name="bio" rows="5" style="padding:13px 14px;font-size:15px;line-height:1.65;color:#1d2939;background:#ffffff;border:1px solid #dfe4ec;border-radius:10px;resize:vertical;"><?php echo $ad_profile ? esc_textarea( $ad_profile->bio ) : ''; ?></textarea>
							</label>
						</section>

						<div style="display:flex;align-items:center;gap:14px;padding-bottom:4px;">
							<button type="submit" style="border:none;background:#ef8022;color:#ffffff;font-family:inherit;font-weight:700;font-size:14.5px;padding:13px 28px;border-radius:10px;cursor:pointer;"><?php esc_html_e( 'Save changes', 'alumniportal' ); ?></button>
							<a href="<?php echo esc_url( alumniportal_dashboard_page_url( array( 'section' => 'overview' ) ) ); ?>" style="border:1px solid #dfe4ec;background:#ffffff;color:#475467;font-family:inherit;font-weight:600;font-size:14.5px;padding:13px 24px;border-radius:10px;cursor:pointer;display:inline-block;text-decoration:none;"><?php esc_html_e( 'Cancel', 'alumniportal' ); ?></a>
							<?php if ( $ad_profile && ! empty( $ad_profile->updated_date ) ) : ?>
								<span style="flex:1;"></span>
								<span style="font-size:13px;color:#98a2b3;"><?php echo esc_html( sprintf( __( 'Last updated %s', 'alumniportal' ), date_i18n( 'j F Y', strtotime( $ad_profile->updated_date ) ) ) ); ?></span>
							<?php endif; ?>
						</div>
					</form>

				<?php elseif ( 'stories' === $ad_section ) : ?>

					<h1 class="ad-heading"><?php esc_html_e( 'My Stories', 'alumniportal' ); ?></h1>
					<p class="ad-lead"><?php esc_html_e( 'Share your journey. Submissions are reviewed by an administrator before they appear on the site.', 'alumniportal' ); ?></p>

					<?php $ad_my_stories = alumniportal_dashboard_my_posts( 'alumni_story' ); ?>
					<?php if ( $ad_my_stories ) : ?>
						<table class="ad-table">
							<thead><tr><th><?php esc_html_e( 'Title', 'alumniportal' ); ?></th><th><?php esc_html_e( 'Status', 'alumniportal' ); ?></th><th><?php esc_html_e( 'Submitted', 'alumniportal' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $ad_my_stories as $ad_item ) : $ad_st = $ad_status( $ad_item->post_status, 'alumni_story' ); ?>
									<tr>
										<td><?php echo esc_html( $ad_item->post_title ); ?></td>
										<td><span class="ad-badge ad-badge-<?php echo esc_attr( $ad_st[0] ); ?>"><?php echo esc_html( $ad_st[1] ); ?></span></td>
										<td><?php echo esc_html( get_the_date( 'M j, Y', $ad_item ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>

					<h3 class="ad-subheading"><?php esc_html_e( 'Add a new story', 'alumniportal' ); ?></h3>
					<form class="ad-form" method="post" enctype="multipart/form-data" novalidate>
						<?php wp_nonce_field( 'ap_story', 'ap_story_nonce' ); ?>
						<div class="ad-grid">
							<label><span><?php esc_html_e( 'Name / title', 'alumniportal' ); ?> *</span><input type="text" name="story_name" required></label>
							<label><span><?php esc_html_e( 'Role / designation', 'alumniportal' ); ?></span><input type="text" name="story_meta"></label>
							<label><span><?php esc_html_e( 'Read-story link (URL)', 'alumniportal' ); ?></span><input type="url" name="story_link" placeholder="https://..."></label>
							<label><span><?php esc_html_e( 'Photo', 'alumniportal' ); ?></span><input type="file" name="story_photo" accept="image/*"></label>
						</div>
						<label class="ad-full"><span><?php esc_html_e( 'Your story', 'alumniportal' ); ?></span><textarea name="story_text" rows="5"></textarea></label>
						<button type="submit" class="common-btn"><?php esc_html_e( 'Submit story', 'alumniportal' ); ?></button>
					</form>

				<?php elseif ( 'events' === $ad_section ) : ?>

					<h1 class="ad-heading"><?php esc_html_e( 'My Events', 'alumniportal' ); ?></h1>
					<p class="ad-lead"><?php esc_html_e( 'Propose an event. Submissions are reviewed by an administrator before they appear on the site.', 'alumniportal' ); ?></p>

					<?php $ad_my_events = alumniportal_dashboard_my_posts( 'alumni_event' ); ?>
					<?php if ( $ad_my_events ) : ?>
						<table class="ad-table">
							<thead><tr><th><?php esc_html_e( 'Title', 'alumniportal' ); ?></th><th><?php esc_html_e( 'Status', 'alumniportal' ); ?></th><th><?php esc_html_e( 'Submitted', 'alumniportal' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $ad_my_events as $ad_item ) : $ad_st = $ad_status( $ad_item->post_status ); ?>
									<tr>
										<td><?php echo esc_html( $ad_item->post_title ); ?></td>
										<td><span class="ad-badge ad-badge-<?php echo esc_attr( $ad_st[0] ); ?>"><?php echo esc_html( $ad_st[1] ); ?></span></td>
										<td><?php echo esc_html( get_the_date( 'M j, Y', $ad_item ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>

					<h3 class="ad-subheading"><?php esc_html_e( 'Add a new event', 'alumniportal' ); ?></h3>
					<form class="ad-form" method="post" enctype="multipart/form-data" novalidate>
						<?php wp_nonce_field( 'ap_event', 'ap_event_nonce' ); ?>
						<div class="ad-grid">
							<label><span><?php esc_html_e( 'Event title', 'alumniportal' ); ?> *</span><input type="text" name="event_title" required></label>
							<label><span><?php esc_html_e( 'Date', 'alumniportal' ); ?></span><input type="text" name="event_date" placeholder="e.g. 15 Aug 2026"></label>
							<label><span><?php esc_html_e( 'Time', 'alumniportal' ); ?></span><input type="text" name="event_time" placeholder="e.g. 4:00 PM IST"></label>
							<label><span><?php esc_html_e( 'Location', 'alumniportal' ); ?></span><input type="text" name="event_location"></label>
							<label><span><?php esc_html_e( 'Badge (optional)', 'alumniportal' ); ?></span><input type="text" name="event_badge" placeholder="e.g. Webinar"></label>
							<label><span><?php esc_html_e( 'Image', 'alumniportal' ); ?></span><input type="file" name="event_image" accept="image/*"></label>
						</div>
						<label class="ad-full"><span><?php esc_html_e( 'Description', 'alumniportal' ); ?></span><textarea name="event_text" rows="4"></textarea></label>
						<button type="submit" class="common-btn"><?php esc_html_e( 'Submit event', 'alumniportal' ); ?></button>
					</form>

				<?php elseif ( 'careers' === $ad_section ) : ?>

					<h1 class="ad-heading"><?php esc_html_e( 'Career Opportunities', 'alumniportal' ); ?></h1>
					<?php
					$ad_careers = get_posts( array( 'post_type' => 'alumni_career', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
					if ( $ad_careers ) :
						?>
						<div class="ad-careers">
							<?php foreach ( $ad_careers as $ad_job ) : ?>
								<div class="ad-job">
									<?php if ( has_post_thumbnail( $ad_job ) ) : ?>
										<img src="<?php echo esc_url( get_the_post_thumbnail_url( $ad_job, 'medium' ) ); ?>" alt="" class="ad-job-image" style="width:100%;max-width:100%;height:160px;object-fit:cover;border-radius:8px;margin-bottom:12px;">
									<?php else : ?>
										<img src="<?php echo esc_url( home_url( '/wp-content/uploads/2026/07/msc-journey-left-img.png' ) ); ?>" alt="" class="ad-job-image" style="width:100%;max-width:100%;height:160px;object-fit:cover;border-radius:8px;margin-bottom:12px;">
									<?php endif; ?>
									<h3><?php echo esc_html( get_the_title( $ad_job ) ); ?></h3>
									<div class="ad-job-body"><?php echo wp_kses_post( wpautop( get_post_field( 'post_content', $ad_job ) ) ); ?></div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p><?php esc_html_e( 'No open opportunities right now. Please check back soon.', 'alumniportal' ); ?></p>
					<?php endif; ?>

				<?php elseif ( 'refer' === $ad_section ) : ?>

					<h1 class="ad-heading"><?php esc_html_e( 'Refer Someone', 'alumniportal' ); ?></h1>
					<p class="ad-lead"><?php esc_html_e( 'Know someone who would be a great fit? Share their details and our team will follow up.', 'alumniportal' ); ?></p>
					<form class="ad-form" method="post" enctype="multipart/form-data" novalidate>
						<?php wp_nonce_field( 'ap_referral', 'ap_referral_nonce' ); ?>
						<div class="ad-grid">
							<label><span><?php esc_html_e( 'Candidate name', 'alumniportal' ); ?><span class="required">*</span></span><input type="text" name="candidate_name" required></label>
                            <label><span><?php esc_html_e( 'Candidate email', 'alumniportal' ); ?><span class="required">*</span></span><input type="email" name="candidate_email" required></label>
							<label><span><?php esc_html_e( 'Role / position', 'alumniportal' ); ?></span><input type="text" name="candidate_role"></label>
							<label><span><?php esc_html_e( 'LinkedIn / profile link', 'alumniportal' ); ?></span><input type="url" name="candidate_link"></label>
							<label class="ad-full"><span><?php esc_html_e( 'Resume', 'alumniportal' ); ?></span><input type="file" name="candidate_resume" accept=".pdf,.doc,.docx"></label>
						</div>
						<label class="ad-full"><span><?php esc_html_e( 'Why are you referring them?', 'alumniportal' ); ?></span><textarea name="candidate_notes" rows="4"></textarea></label>
						<button type="submit" class="common-btn"><?php esc_html_e( 'Submit referral', 'alumniportal' ); ?></button>
					</form>

				<?php elseif ( 'password' === $ad_section ) : ?>

					<h1 class="ad-heading"><?php esc_html_e( 'Change Password', 'alumniportal' ); ?></h1>
					<?php
					$ad_eye = '<button type="button" class="ad-pass-toggle" aria-label="' . esc_attr__( 'Show password', 'alumniportal' ) . '">'
						. '<svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
						. '<svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
						. '</button>';
					?>
					<form class="ad-form" method="post" novalidate>
						<?php wp_nonce_field( 'ap_password', 'ap_password_nonce' ); ?>
						<label class="ad-full"><span><?php esc_html_e( 'Current password', 'alumniportal' ); ?></span>
							<div class="ad-pass-field"><input type="password" name="current_password" required autocomplete="current-password"><?php echo $ad_eye; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></div>
						</label>
						<label class="ad-full"><span><?php esc_html_e( 'New password', 'alumniportal' ); ?></span>
							<div class="ad-pass-field"><input type="password" name="new_password" required autocomplete="new-password"><?php echo $ad_eye; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></div>
						</label>
						<label class="ad-full"><span><?php esc_html_e( 'Confirm new password', 'alumniportal' ); ?></span>
							<div class="ad-pass-field"><input type="password" name="confirm_password" required autocomplete="new-password"><?php echo $ad_eye; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></div>
						</label>
						<button type="submit" class="common-btn"><?php esc_html_e( 'Update password', 'alumniportal' ); ?></button>
					</form>

				<?php endif; ?>

			</div>
		</div>
	</div>
</section>

<?php
get_footer();