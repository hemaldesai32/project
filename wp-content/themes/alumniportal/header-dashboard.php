<?php
/**
 * Dashboard header template.
 *
 * Loaded via get_header( 'dashboard' ) — WordPress automatically looks for
 * header-dashboard.php before falling back to header.php. This keeps the
 * main site header.php completely untouched; this is a separate, minimal
 * header used only on the Alumni Dashboard page.
 *
 * Layout: Logo (left) — Notification bell + Logout (right). No primary nav,
 * no mobile menu toggle — there's nothing to collapse without a nav menu.
 *
 * @package AlumniPortal
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#ffffff">
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'alumniportal-page alumniportal-dashboard-page' ); ?>>
<?php wp_body_open(); ?>
<?php
// Recent announcements + unread state, for the bell dropdown below.
$ad_bell_items = function_exists( 'alumniportal_get_bell_notifications' ) ? alumniportal_get_bell_notifications( 10 ) : array();
$ad_bell_unread_count = 0;
foreach ( $ad_bell_items as $ad_bell_item ) {
	if ( $ad_bell_item['unread'] ) {
		$ad_bell_unread_count++;
	}
}
?>
	<!-- ============ DASHBOARD HEADER START ============ -->
	<header class="alumni-header alumni-header-dashboard">
		<div class="custom-container">
			<div class="alumni-header-box">

				<div class="alumni-header-left">
					<div class="alumni-logo-box">
						<a href="<?php echo esc_url( alumniportal_logo_url() ); ?>" title="<?php bloginfo( 'name' ); ?>" target="_self">
							<?php alumniportal_logo( 'alumniportal_header_logo' ); ?>
						</a>
					</div>
					<!-- No nav menu, no divider — dashboard header is intentionally bare on this side. -->
				</div>

				<div class="alumni-header-actions alumni-header-actions-dashboard">

					<!-- Notification bell — dropdown listing every announcement, newest -->
					<!-- first, with unread ones highlighted until the dropdown is opened. -->
					<div class="alumni-notification-wrap">
						<button type="button" class="alumni-notification-bell" id="alumni-bell-toggle" aria-label="<?php esc_attr_e( 'Notifications', 'alumniportal' ); ?>" aria-haspopup="true" aria-expanded="false">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
								<path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
							</svg>
							<?php if ( $ad_bell_unread_count > 0 ) : ?>
								<span class="alumni-notification-badge" id="alumni-bell-badge"><?php echo esc_html( $ad_bell_unread_count > 9 ? '9+' : $ad_bell_unread_count ); ?></span>
							<?php endif; ?>
						</button>

						<div class="alumni-notification-panel" id="alumni-bell-panel" hidden>
							<div class="alumni-notification-panel-head"><?php esc_html_e( 'Notifications', 'alumniportal' ); ?></div>
							<?php if ( $ad_bell_items ) : ?>
								<ul class="alumni-notification-list">
									<?php foreach ( $ad_bell_items as $ad_bell_item ) : ?>
										<?php $ad_bell_post = $ad_bell_item['post']; ?>
										<li class="alumni-notification-item<?php echo $ad_bell_item['unread'] ? ' is-unread' : ''; ?>">
											<a href="<?php echo esc_url( get_permalink( $ad_bell_post ) ); ?>">
												<span class="alumni-notification-title"><?php echo esc_html( get_the_title( $ad_bell_post ) ); ?></span>
												<span class="alumni-notification-date"><?php echo esc_html( get_the_date( '', $ad_bell_post ) ); ?></span>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php else : ?>
								<p class="alumni-notification-empty"><?php esc_html_e( 'No announcements yet.', 'alumniportal' ); ?></p>
							<?php endif; ?>
						</div>
					</div>

					<a href="<?php echo esc_url( wp_logout_url( alumniportal_login_page_url() ) ); ?>" class="common-btn alumni-btn-outline">
						<?php esc_html_e( 'Logout', 'alumniportal' ); ?>
					</a>
				</div>

			</div>
		</div>
	</header>
	<!-- ============ DASHBOARD HEADER CLOSE ============ -->

	<script>
	( function () {
		var toggle = document.getElementById( 'alumni-bell-toggle' );
		var panel  = document.getElementById( 'alumni-bell-panel' );
		var badge  = document.getElementById( 'alumni-bell-badge' );
		if ( ! toggle || ! panel ) {
			return;
		}

		var markedRead = false;

		function markAnnouncementsRead() {
			if ( markedRead ) {
				return;
			}
			markedRead = true;

			var body = new URLSearchParams();
			body.append( 'action', 'alumniportal_mark_announcements_read' );
			body.append( 'nonce', '<?php echo esc_js( wp_create_nonce( 'alumniportal_bell' ) ); ?>' );

			fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			} );

			// Clear the highlight/badge immediately rather than waiting for a reload.
			panel.querySelectorAll( '.alumni-notification-item.is-unread' ).forEach( function ( item ) {
				item.classList.remove( 'is-unread' );
			} );
			if ( badge ) {
				badge.remove();
			}
		}

		toggle.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			var isOpen = ! panel.hasAttribute( 'hidden' );
			if ( isOpen ) {
				panel.setAttribute( 'hidden', '' );
				toggle.setAttribute( 'aria-expanded', 'false' );
				return;
			}
			panel.removeAttribute( 'hidden' );
			toggle.setAttribute( 'aria-expanded', 'true' );
			markAnnouncementsRead();
		} );

		document.addEventListener( 'click', function ( e ) {
			if ( ! panel.contains( e.target ) && e.target !== toggle ) {
				panel.setAttribute( 'hidden', '' );
				toggle.setAttribute( 'aria-expanded', 'false' );
			}
		} );
	} )();
	</script>