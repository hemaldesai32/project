<?php
/**
 * File: class-bulk-email-admin.php
 * Require this from functions.php, after msc-bulk-email-db-setup.php.
 *
 * Adds a "Bulk Email" admin page: compose an announcement (title, subject,
 * TinyMCE message, optional attachment), pick recipients (All Users, or
 * specific User Roles), then Send Test / Save Draft / Start Sending
 * (immediately or scheduled for a later date/time via WP-Cron).
 *
 * Settings (Batch Size, Delay Between Batches, Sender Name/Email, Reply-To,
 * SMTP Enabled, Queue Enabled, Retry Failed Emails, Daily Limit) live in
 * msc_bulk_email_get_settings() from msc-bulk-email-db-setup.php and drive
 * the sending logic in sections 5–6 below.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================
// 1. ADMIN MENU
// ============================================================

add_action( 'admin_menu', 'msc_bulk_email_menu' );
function msc_bulk_email_menu() {
	// Top-level page. Its own callback is never really seen — the first
	// add_submenu_page() below (same slug as the parent) is what actually
	// renders when this top-level link is clicked, and also relabels that
	// first auto-added submenu item from "Bulk Mail" to "Compose".
	add_menu_page(
		'Bulk Mail',
		'Bulk Mail',
		'manage_options',
		'msc-bulk-email',
		'msc_bulk_email_page',
		'dashicons-email-alt',
		28
	);

	add_submenu_page( 'msc-bulk-email', 'Compose', 'Compose', 'manage_options', 'msc-bulk-email', 'msc_bulk_email_page' );
	add_submenu_page( 'msc-bulk-email', 'Email History', 'Email History', 'manage_options', 'msc-bulk-email-history', 'msc_bulk_email_history_page' );
	add_submenu_page( 'msc-bulk-email', 'Drafts', 'Drafts', 'manage_options', 'msc-bulk-email-drafts', 'msc_bulk_email_drafts_page' );
	add_submenu_page( 'msc-bulk-email', 'Settings', 'Settings', 'manage_options', 'msc-bulk-email-settings', 'msc_bulk_email_settings_page' );
}

// ============================================================
// 2. MAIN PAGE — list of past announcements + the compose form
// ============================================================

function msc_bulk_email_page() {
	global $wpdb;
	$table = msc_bulk_email_table();

	// Editing/viewing one specific announcement (draft continuation, or
	// just to see what a past one contained)?
	$edit_id = isset( $_GET['email_id'] ) ? absint( $_GET['email_id'] ) : 0;
	$row     = null;
	if ( $edit_id ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $edit_id ) );
	}

	if ( isset( $_GET['msc_bulk_msg'] ) ) {
		$messages = array(
			'draft_saved'  => 'Draft saved.',
			'test_sent'    => 'Test email sent to your account email.',
			'sending_done' => 'Announcement sent successfully.',
			'scheduled'    => 'Announcement scheduled successfully.',
		);
		$msg_key = sanitize_key( $_GET['msc_bulk_msg'] );
		if ( isset( $messages[ $msg_key ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $msg_key ] ) . '</p></div>';
		}
	}

	echo '<div class="wrap"><h1>Compose</h1>';

	// Right after "Start Sending" (immediate), show the live Progress Screen
	// instead of the compose form.
	if ( isset( $_GET['progress'] ) && $row ) {
		msc_bulk_email_render_progress_screen( $row );
	} else {
		msc_bulk_email_render_form( $row );
	}

	echo '</div>';
}

/**
 * Email History — every announcement regardless of status (draft, scheduled,
 * sending, sent), newest first.
 */
function msc_bulk_email_history_page() {
	global $wpdb;
	$table = msc_bulk_email_table();
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status != %s ORDER BY created_at DESC LIMIT 50", 'draft' ) );

	echo '<div class="wrap">';
	echo '<h1 style="display:inline-block;">Email History</h1> ';

	$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=msc_bulk_email_export' ), 'msc_bulk_email_export' );
	echo '<a href="' . esc_url( $export_url ) . '" class="page-title-action">Export CSV</a>';

	if ( isset( $_GET['msc_bulk_msg'] ) && 'deleted' === $_GET['msc_bulk_msg'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>Announcement deleted.</p></div>';
	}

	msc_bulk_email_render_history_table( $rows, 'No announcements yet.' );
	echo '</div>';
}

/**
 * Drafts — announcements saved but not yet sent or scheduled.
 */
function msc_bulk_email_drafts_page() {
	global $wpdb;
	$table = msc_bulk_email_table();
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = %s ORDER BY updated_at DESC, created_at DESC LIMIT 50", 'draft' ) );

	echo '<div class="wrap"><h1>Drafts</h1>';

	if ( isset( $_GET['msc_bulk_msg'] ) && 'deleted' === $_GET['msc_bulk_msg'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>Announcement deleted.</p></div>';
	}

	msc_bulk_email_render_history_table( $rows, 'No drafts saved yet.' );
	echo '</div>';
}

/**
 * Settings — Batch Size, Delay Between Batches, Sender Name, Sender Email,
 * Reply-To, SMTP Enabled, Queue Enabled, Retry Failed Emails, Daily Limit.
 * Saved as one option, read back via msc_bulk_email_get_settings().
 */
function msc_bulk_email_settings_page() {
	$s = msc_bulk_email_get_settings();

	if ( isset( $_GET['msc_bulk_msg'] ) && 'settings_saved' === $_GET['msc_bulk_msg'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
	}
	?>
	<div class="wrap">
		<h1>Settings</h1>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:700px;background:#fff;border:1px solid #dcdcde;padding:24px;margin-top:16px;">
			<?php wp_nonce_field( 'msc_bulk_email_settings', 'msc_bulk_email_settings_nonce' ); ?>
			<input type="hidden" name="action" value="msc_bulk_email_save_settings">

			<table class="form-table">
				<tr>
					<th><label for="msc_be_batch_size">Batch Size</label></th>
					<td>
						<input type="number" id="msc_be_batch_size" name="batch_size" min="20" max="500" step="1" value="<?php echo esc_attr( $s['batch_size'] ); ?>" style="width:100px;">
						<p class="description">Emails sent per batch (20–500).</p>
					</td>
				</tr>
				<tr>
					<th><label for="msc_be_batch_delay">Delay Between Batches</label></th>
					<td>
						<input type="number" id="msc_be_batch_delay" name="batch_delay" min="0" max="300" step="1" value="<?php echo esc_attr( $s['batch_delay'] ); ?>" style="width:100px;"> seconds
					</td>
				</tr>
				<tr>
					<th><label for="msc_be_sender_name">Sender Name</label></th>
					<td><input type="text" id="msc_be_sender_name" name="sender_name" class="regular-text" value="<?php echo esc_attr( $s['sender_name'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="msc_be_sender_email">Sender Email</label></th>
					<td><input type="email" id="msc_be_sender_email" name="sender_email" class="regular-text" value="<?php echo esc_attr( $s['sender_email'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="msc_be_reply_to">Reply-To</label></th>
					<td><input type="email" id="msc_be_reply_to" name="reply_to" class="regular-text" value="<?php echo esc_attr( $s['reply_to'] ); ?>" placeholder="(same as sender email if left blank)"></td>
				</tr>
				<tr>
					<th>SMTP Enabled</th>
					<td>
						<label><input type="checkbox" name="smtp_enabled" value="1" <?php checked( $s['smtp_enabled'], 1 ); ?>> Route outgoing mail through SMTP</label>
						<p class="description">This flag is read by your SMTP plugin/config; it doesn't configure a mail server by itself.</p>
					</td>
				</tr>
				<tr>
					<th>Queue Enabled</th>
					<td>
						<label><input type="checkbox" name="queue_enabled" value="1" <?php checked( $s['queue_enabled'], 1 ); ?>> Use the persistent database queue for sending</label>
						<p class="description">Off = recipients are held in a temporary transient for the current send only.</p>
					</td>
				</tr>
				<tr>
					<th>Retry Failed Emails</th>
					<td>
						<label><input type="checkbox" name="retry_failed" value="1" <?php checked( $s['retry_failed'], 1 ); ?>> Automatically retry failed sends</label>
						&nbsp;&nbsp;
						<label>Max attempts <input type="number" name="retry_attempts" min="1" max="10" value="<?php echo esc_attr( $s['retry_attempts'] ); ?>" style="width:70px;"></label>
					</td>
				</tr>
				<tr>
					<th><label for="msc_be_daily_limit">Daily Limit</label></th>
					<td>
						<input type="number" id="msc_be_daily_limit" name="daily_limit" min="0" step="1" value="<?php echo esc_attr( $s['daily_limit'] ); ?>" style="width:100px;">
						<p class="description">Max emails sent per day across all campaigns. 0 = unlimited.</p>
					</td>
				</tr>
			</table>

			<h2 style="margin-top:28px;">Bounce Detection (Gmail)</h2>
			<p class="description" style="max-width:600px;">
				wp_mail() only confirms Gmail <em>accepted</em> a message — a real
				"address not found" bounce comes back as a reply to your inbox
				minutes later, invisible to WordPress. Turning this on checks
				that inbox by IMAP every 15 minutes and moves any bounced
				recipient from Sent to Failed.
			</p>
			<table class="form-table">
				<tr>
					<th>Enable Bounce Checking</th>
					<td><label><input type="checkbox" name="bounce_check_enabled" value="1" <?php checked( $s['bounce_check_enabled'], 1 ); ?>> Check the mailbox below for bounce notices</label></td>
				</tr>
				<tr>
					<th><label for="msc_be_bounce_email">Gmail Address</label></th>
					<td><input type="email" id="msc_be_bounce_email" name="bounce_imap_email" class="regular-text" value="<?php echo esc_attr( $s['bounce_imap_email'] ); ?>" placeholder="<?php echo esc_attr( $s['sender_email'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="msc_be_bounce_app_pw">App Password</label></th>
					<td>
						<input type="password" id="msc_be_bounce_app_pw" name="bounce_imap_app_password" class="regular-text" value="<?php echo esc_attr( $s['bounce_imap_app_password'] ); ?>" autocomplete="off">
						<p class="description">
							Not the regular Google password — needs 2-Step Verification turned on for this account, then generate one at
							<a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>.
						</p>
					</td>
				</tr>
				<tr>
					<th><label for="msc_be_bounce_host">IMAP Host</label></th>
					<td><input type="text" id="msc_be_bounce_host" name="bounce_imap_host" class="regular-text" value="<?php echo esc_attr( $s['bounce_imap_host'] ); ?>"></td>
				</tr>
				<tr>
					<th><label for="msc_be_bounce_port">IMAP Port</label></th>
					<td><input type="number" id="msc_be_bounce_port" name="bounce_imap_port" value="<?php echo esc_attr( $s['bounce_imap_port'] ); ?>" style="width:100px;"></td>
				</tr>
				<?php if ( ! extension_loaded( 'imap' ) ) : ?>
				<tr>
					<td colspan="2">
						<div class="notice notice-error inline"><p>The PHP <code>imap</code> extension isn't enabled on this server, so bounce checking can't run yet — ask your host to enable it.</p></div>
					</td>
				</tr>
				<?php endif; ?>
			</table>

			<p class="submit"><button type="submit" class="button button-primary">Save Settings</button></p>
		</form>

		<div style="max-width:700px;background:#fff;border:1px solid #dcdcde;padding:24px;margin-top:16px;">
			<h2 style="margin-top:0;">Test Bounce Check</h2>
			<p class="description">Runs the same check as the 15-minute cron, right now, so you can confirm the mailbox connection works.</p>
			<button type="button" id="msc-be-check-bounces" class="button">Check Bounces Now</button>
			<span id="msc-be-bounce-result" style="margin-left:10px;"></span>
		</div>

		<script>
		( function () {
			var btn = document.getElementById( 'msc-be-check-bounces' );
			var out = document.getElementById( 'msc-be-bounce-result' );
			if ( ! btn ) { return; }
			btn.addEventListener( 'click', function () {
				btn.disabled = true;
				out.textContent = 'Checking…';
				var body = new URLSearchParams();
				body.append( 'action', 'msc_bulk_email_check_bounces_now' );
				body.append( 'nonce', '<?php echo esc_js( wp_create_nonce( 'msc_bulk_email_bounce_check' ) ); ?>' );
				fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
					method: 'POST', credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body.toString()
				} )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						btn.disabled = false;
						if ( res.success ) {
							out.textContent = res.data.message;
						} else {
							out.textContent = 'Error: ' + ( res.data && res.data.message ? res.data.message : 'unknown error' );
						}
					} )
					.catch( function () {
						btn.disabled = false;
						out.textContent = 'Request failed.';
					} );
			} );
		} )();
		</script>
	</div>
	<?php
}

add_action( 'admin_post_msc_bulk_email_save_settings', 'msc_handle_bulk_email_save_settings' );
function msc_handle_bulk_email_save_settings() {
	if ( ! current_user_can( 'manage_options' )
		|| ! isset( $_POST['msc_bulk_email_settings_nonce'] )
		|| ! wp_verify_nonce( $_POST['msc_bulk_email_settings_nonce'], 'msc_bulk_email_settings' ) ) {
		wp_die( 'Security check failed.' );
	}

	$defaults = msc_bulk_email_default_settings();

	$settings = array(
		'batch_size'               => min( 500, max( 20, absint( $_POST['batch_size'] ?? $defaults['batch_size'] ) ) ),
		'batch_delay'              => max( 0, absint( $_POST['batch_delay'] ?? $defaults['batch_delay'] ) ),
		'sender_name'              => sanitize_text_field( $_POST['sender_name'] ?? $defaults['sender_name'] ),
		'sender_email'             => sanitize_email( $_POST['sender_email'] ?? $defaults['sender_email'] ),
		'reply_to'                 => sanitize_email( $_POST['reply_to'] ?? '' ),
		'smtp_enabled'             => empty( $_POST['smtp_enabled'] ) ? 0 : 1,
		'queue_enabled'            => empty( $_POST['queue_enabled'] ) ? 0 : 1,
		'retry_failed'             => empty( $_POST['retry_failed'] ) ? 0 : 1,
		'retry_attempts'           => max( 1, absint( $_POST['retry_attempts'] ?? $defaults['retry_attempts'] ) ),
		'daily_limit'              => max( 0, absint( $_POST['daily_limit'] ?? 0 ) ),
		'bounce_check_enabled'     => empty( $_POST['bounce_check_enabled'] ) ? 0 : 1,
		'bounce_imap_email'        => sanitize_email( $_POST['bounce_imap_email'] ?? '' ),
		// Not an email/text field on purpose — Google app passwords contain
		// spaces (e.g. "abcd efgh ijkl mnop"); sanitize_text_field is enough.
		'bounce_imap_app_password' => sanitize_text_field( $_POST['bounce_imap_app_password'] ?? '' ),
		'bounce_imap_host'         => sanitize_text_field( $_POST['bounce_imap_host'] ?? $defaults['bounce_imap_host'] ),
		'bounce_imap_port'         => absint( $_POST['bounce_imap_port'] ?? $defaults['bounce_imap_port'] ),
	);

	update_option( 'msc_bulk_email_settings', $settings );
	msc_bulk_email_sync_bounce_cron( $settings['bounce_check_enabled'] );

	wp_redirect( add_query_arg(
		array( 'page' => 'msc-bulk-email-settings', 'msc_bulk_msg' => 'settings_saved' ),
		admin_url( 'admin.php' )
	) );
	exit;
}

// ============================================================
// DELETE — removes a campaign row plus its queue/log rows.
// Not offered while a campaign is actively "sending" (see Actions column).
// ============================================================

add_action( 'admin_post_msc_bulk_email_delete', 'msc_handle_bulk_email_delete' );
function msc_handle_bulk_email_delete() {
	$email_id = isset( $_GET['email_id'] ) ? absint( $_GET['email_id'] ) : 0;

	if ( ! current_user_can( 'manage_options' ) || ! $email_id
		|| ! isset( $_GET['_wpnonce'] )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_bulk_email_delete_' . $email_id ) ) {
		wp_die( 'Security check failed.' );
	}

	global $wpdb;
	$table = msc_bulk_email_table();

	// Never delete a campaign mid-send — the batch AJAX loop expects the row
	// to still exist while status = 'sending'.
	$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table} WHERE id = %d", $email_id ) );
	if ( 'sending' === $status ) {
		wp_die( 'This announcement is currently sending and can\'t be deleted yet.' );
	}

	$wpdb->delete( msc_bulk_email_queue_table(), array( 'campaign_id' => $email_id ) );
	$wpdb->delete( msc_bulk_email_logs_table(), array( 'campaign_id' => $email_id ) );
	$wpdb->delete( $table, array( 'id' => $email_id ) );

	$redirect_base = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=msc-bulk-email-history' );
	wp_redirect( add_query_arg( 'msc_bulk_msg', 'deleted', remove_query_arg( 'msc_bulk_msg', $redirect_base ) ) );
	exit;
}

// ============================================================
// EXPORT — downloads Email History as a CSV.
// ============================================================

add_action( 'admin_post_msc_bulk_email_export', 'msc_handle_bulk_email_export' );
function msc_handle_bulk_email_export() {
	if ( ! current_user_can( 'manage_options' )
		|| ! isset( $_GET['_wpnonce'] )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_bulk_email_export' ) ) {
		wp_die( 'Security check failed.' );
	}

	global $wpdb;
	$table = msc_bulk_email_table();
	$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC" );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=bulk-email-history-' . date( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Title', 'Subject', 'Status', 'Total Recipients', 'Sent', 'Failed', 'Created At', 'Scheduled At', 'Sent At' ) );
	foreach ( $rows as $r ) {
		fputcsv( $out, array(
			$r->title,
			$r->subject,
			$r->status,
			$r->total_recipients,
			$r->sent_count,
			$r->failed_count,
			$r->created_at,
			$r->scheduled_at,
			$r->sent_at,
		) );
	}
	fclose( $out );
	exit;
}

/**
 * Shared history-style table renderer, used by both Email History (all
 * statuses) and Drafts (status = draft only) so the two stay visually
 * identical instead of drifting apart.
 *
 * @param array  $past        Rows from wp_msc_bulk_emails.
 * @param string $empty_label Message shown when $past is empty.
 */
function msc_bulk_email_render_history_table( $past, $empty_label ) {
	if ( ! $past ) {
		echo '<p>' . esc_html( $empty_label ) . '</p>';
		return;
	}

	echo '<table class="wp-list-table widefat fixed striped">';
	echo '<thead><tr><th>Subject</th><th>Users</th><th>Sent</th><th>Failed</th><th>Date</th><th>Actions</th></tr></thead><tbody>';

	foreach ( $past as $p ) {
		$view_url = add_query_arg( array( 'page' => 'msc-bulk-email', 'email_id' => $p->id ), admin_url( 'admin.php' ) );

		$date_label = $p->sent_at
			? msc_bulk_email_relative_date( $p->sent_at )
			: ( $p->scheduled_at ? $p->scheduled_at . ' (scheduled)' : msc_bulk_email_relative_date( $p->created_at ) );

		echo '<tr>';
		echo '<td><a href="' . esc_url( $view_url ) . '">' . esc_html( $p->subject ? $p->subject : $p->title ) . '</a></td>';
		echo '<td>' . esc_html( (int) $p->total_recipients ) . '</td>';
		echo '<td>' . esc_html( (int) $p->sent_count ) . '</td>';
		echo '<td>' . esc_html( (int) $p->failed_count ) . '</td>';
		echo '<td>' . esc_html( $date_label ) . '</td>';

		echo '<td><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">';

		if ( 'draft' === $p->status || 'scheduled' === $p->status ) {
			echo '<a href="' . esc_url( $view_url ) . '" class="button button-small">Edit</a>';
		}

		echo msc_bulk_email_status_badge( $p->status );

		// Delete — offered for every status except an in-flight send, where
		// removing the row mid-batch would break the AJAX polling loop.
		if ( 'sending' !== $p->status ) {
			$delete_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=msc_bulk_email_delete&email_id=' . $p->id ),
				'msc_bulk_email_delete_' . $p->id
			);
			echo '<a href="' . esc_url( $delete_url ) . '" class="button-link-delete msc-confirm-action" style="color:#b32d2e;"'
				. ' data-msc-title="Delete this announcement?"'
				. ' data-msc-text="This cannot be undone."'
				. ' data-msc-icon="warning"'
				. ' data-msc-confirm-text="Yes, delete it">Delete</a>';
		}

		echo '</div></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
}

/**
 * A small pill-style status badge — tinted background + matching text
 * colour, used consistently across History and Drafts instead of plain
 * coloured text.
 */
function msc_bulk_email_status_badge( $status ) {
	$meta = array(
		'draft'     => array( 'label' => 'Draft',     'bg' => '#fcf0d3', 'color' => '#8a6100' ),
		'scheduled' => array( 'label' => 'Scheduled', 'bg' => '#e0eefb', 'color' => '#0a4b78' ),
		'sending'   => array( 'label' => 'Sending…',  'bg' => '#e0eefb', 'color' => '#0a4b78' ),
		'sent'      => array( 'label' => 'Sent',       'bg' => '#dcf3e2', 'color' => '#116a2b' ),
	);
	$m = isset( $meta[ $status ] ) ? $meta[ $status ] : array( 'label' => ucfirst( $status ), 'bg' => '#f0f0f1', 'color' => '#3c434a' );

	return sprintf(
		'<span style="display:inline-block;background:%s;color:%s;font-size:12px;font-weight:600;line-height:1;padding:5px 10px;border-radius:999px;white-space:nowrap;">%s</span>',
		esc_attr( $m['bg'] ),
		esc_attr( $m['color'] ),
		esc_html( $m['label'] )
	);
}

/**
 * "Today" / "Yesterday" / a plain date — matches the reference design.
 */
function msc_bulk_email_relative_date( $mysql_datetime ) {
	if ( ! $mysql_datetime ) {
		return '—';
	}
	$ts        = strtotime( $mysql_datetime );
	$today     = strtotime( current_time( 'Y-m-d' ) );
	$yesterday = $today - DAY_IN_SECONDS;
	$day_ts    = strtotime( gmdate( 'Y-m-d', $ts ) );

	if ( $day_ts === $today ) {
		return 'Today';
	}
	if ( $day_ts === $yesterday ) {
		return 'Yesterday';
	}
	return date_i18n( 'M j, Y', $ts );
}

// ============================================================
// 3. THE COMPOSE FORM
// ============================================================

function msc_bulk_email_render_form( $row = null ) {
	$title           = $row ? $row->title : '';
	$subject         = $row ? $row->subject : '';
	$message         = $row ? $row->content : '';
	$recipients_type = $row ? $row->recipients_type : 'all';
	$selected_roles   = $row ? (array) maybe_unserialize( $row->recipient_roles ) : array( 'alumni' );
	$email_id        = $row ? $row->id : 0;
	$attachment_id   = $row ? $row->attachment_id : 0;
	?>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:900px;background:#fff;border:1px solid #dcdcde;padding:24px;margin-top:16px;">
		<?php wp_nonce_field( 'msc_bulk_email_action', 'msc_bulk_email_nonce' ); ?>
		<input type="hidden" name="action" value="msc_bulk_email_submit">
		<input type="hidden" name="email_id" value="<?php echo esc_attr( $email_id ); ?>">

		<table class="form-table">
			<tr>
				<th><label for="msc_be_title">Announcement Title</label></th>
				<td><input type="text" id="msc_be_title" name="title" class="regular-text" style="width:100%;max-width:500px;" value="<?php echo esc_attr( $title ); ?>" required></td>
			</tr>
			<tr>
				<th><label for="msc_be_subject">Email Subject</label></th>
				<td><input type="text" id="msc_be_subject" name="subject" class="regular-text" style="width:100%;max-width:500px;" value="<?php echo esc_attr( $subject ); ?>" required></td>
			</tr>
			<tr>
				<th><label for="msc_be_message">Message</label></th>
				<td>
					<?php
					wp_editor( $message, 'msc_be_message', array(
						'textarea_name' => 'message',
						'media_buttons' => false,
						'textarea_rows' => 12,
					) );
					?>
				</td>
			</tr>
			<tr>
				<th>Recipients</th>
				<td>
					<input type="hidden" name="recipients_type" value="roles">
					<input type="hidden" name="recipient_roles[]" value="alumni">
					<label style="display:block;">
						<input type="checkbox" checked disabled>
						Alumni <span class="description">(all approved alumni — the only recipient group for this form)</span>
					</label>
				</td>
			</tr>
			<tr>
				<th><label for="msc_be_attachment">Attachments</label></th>
				<td>
					<input type="file" id="msc_be_attachment" name="attachment">
					<?php if ( $attachment_id ) : ?>
						<p class="description">Current: <?php echo esc_html( basename( get_attached_file( $attachment_id ) ) ); ?> (uploading a new file replaces this)</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th>Send Options</th>
				<td>
					<label style="display:block;margin-bottom:8px;">
						<input type="radio" name="send_timing" value="now" checked onchange="document.getElementById('msc-be-schedule-box').style.display='none';">
						Send Immediately
					</label>
					<label style="display:block;margin-bottom:8px;">
						<input type="radio" name="send_timing" value="schedule" onchange="document.getElementById('msc-be-schedule-box').style.display='block';">
						Schedule
					</label>
					<div id="msc-be-schedule-box" style="margin-left:24px;display:none;">
						<label>Date <input type="date" name="schedule_date"></label>
						&nbsp;&nbsp;
						<label>Time <input type="time" name="schedule_time"></label>
					</div>
				</td>
			</tr>
		</table>

		<p class="submit" style="display:flex;gap:10px;">
			<button type="submit" name="msc_bulk_action" value="send_test" class="button">Send Test</button>
			<button type="submit" name="msc_bulk_action" value="save_draft" class="button">Save Draft</button>
			<button type="submit" name="msc_bulk_action" value="start_sending" class="button button-primary msc-confirm-action"
				data-msc-title="Send this announcement?"
				data-msc-text="This will email every selected recipient. This cannot be undone."
				data-msc-icon="warning" data-msc-confirm-text="Yes, send it">Start Sending</button>
		</p>
	</form>
	<?php
}

// ============================================================
// 4. FORM SUBMISSION HANDLER — routes to test / draft / send / schedule
// ============================================================

add_action( 'admin_post_msc_bulk_email_submit', 'msc_handle_bulk_email_submit' );
function msc_handle_bulk_email_submit() {

	if ( ! current_user_can( 'manage_options' )
		|| ! isset( $_POST['msc_bulk_email_nonce'] )
		|| ! wp_verify_nonce( $_POST['msc_bulk_email_nonce'], 'msc_bulk_email_action' ) ) {
		wp_die( 'Security check failed.' );
	}

	global $wpdb;
	$table = msc_bulk_email_table();

	$email_id        = isset( $_POST['email_id'] ) ? absint( $_POST['email_id'] ) : 0;
	$title           = sanitize_text_field( $_POST['title'] ?? '' );
	$subject         = sanitize_text_field( $_POST['subject'] ?? '' );
	$message         = wp_kses_post( $_POST['message'] ?? '' );
	// Recipients are locked to Alumni only — the form no longer offers any
	// other choice, and this ignores whatever was posted just in case.
	$recipients_type = 'roles';
	$recipient_roles = array( 'alumni' );
	$action          = sanitize_key( $_POST['msc_bulk_action'] ?? '' );

	// ---- Attachment (only replaced if a new file was uploaded) ----
	$attachment_id = $email_id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT attachment_id FROM {$table} WHERE id = %d", $email_id ) ) : 0;
	if ( ! empty( $_FILES['attachment']['name'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$new_attachment_id = media_handle_upload( 'attachment', 0 );
		if ( ! is_wp_error( $new_attachment_id ) ) {
			$attachment_id = $new_attachment_id;
		}
	}

	$data = array(
		'title'           => $title,
		'subject'         => $subject,
		'content'         => $message,
		'recipients_type' => $recipients_type,
		'recipient_roles' => maybe_serialize( $recipient_roles ),
		'attachment_id'   => $attachment_id ?: null,
		'updated_at'      => current_time( 'mysql' ),
	);

	// ---- Save or update the row (every action saves first, so nothing is lost) ----
	if ( $email_id ) {
		$wpdb->update( $table, $data, array( 'id' => $email_id ) );
	} else {
		$data['status']     = 'draft';
		$data['created_at'] = current_time( 'mysql' );
		$wpdb->insert( $table, $data );
		$email_id = $wpdb->insert_id;
	}

	$redirect_base = add_query_arg( array( 'page' => 'msc-bulk-email', 'email_id' => $email_id ), admin_url( 'admin.php' ) );

	// ---- SEND TEST: only to the current admin, doesn't change status ----
	if ( $action === 'send_test' ) {
		$current_user = wp_get_current_user();
		msc_bulk_email_dispatch( $subject, $message, $attachment_id, array( $current_user->user_email ) );
		wp_redirect( add_query_arg( 'msc_bulk_msg', 'test_sent', $redirect_base ) );
		exit;
	}

	// ---- SAVE DRAFT ----
	if ( $action === 'save_draft' ) {
		$wpdb->update( $table, array( 'status' => 'draft' ), array( 'id' => $email_id ) );
		wp_redirect( add_query_arg( 'msc_bulk_msg', 'draft_saved', $redirect_base ) );
		exit;
	}

	// ---- START SENDING: now (goes to the live Progress Screen), or scheduled ----
	if ( $action === 'start_sending' ) {

		$send_timing = $_POST['send_timing'] ?? 'now';

		if ( $send_timing === 'schedule' && ! empty( $_POST['schedule_date'] ) && ! empty( $_POST['schedule_time'] ) ) {
			$scheduled_at = sanitize_text_field( $_POST['schedule_date'] ) . ' ' . sanitize_text_field( $_POST['schedule_time'] ) . ':00';
			$timestamp    = strtotime( get_gmt_from_date( $scheduled_at ) );

			$wpdb->update( $table, array( 'status' => 'scheduled', 'scheduled_at' => $scheduled_at ), array( 'id' => $email_id ) );

			wp_schedule_single_event( $timestamp, 'msc_bulk_email_scheduled_send', array( $email_id ) );

			wp_redirect( add_query_arg( 'msc_bulk_msg', 'scheduled', $redirect_base ) );
			exit;
		}

		// Send now — hand off to the live Progress Screen rather than sending
		// everything in this one request (avoids timing out on large lists,
		// and matches the batch-progress UI).
		msc_bulk_email_start_live_sending( $email_id );
		wp_redirect( add_query_arg( array( 'page' => 'msc-bulk-email', 'email_id' => $email_id, 'progress' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	wp_redirect( $redirect_base );
	exit;
}

// ============================================================
// 5. THE ACTUAL SENDING LOGIC — shared by "send now" and the cron job
// ============================================================

/**
 * Resolves the recipient email addresses for one saved announcement row.
 */
function msc_bulk_email_get_recipients( $row ) {
	if ( $row->recipients_type === 'all' ) {
		$users = get_users( array( 'fields' => array( 'user_email' ) ) );
	} else {
		$roles = (array) maybe_unserialize( $row->recipient_roles );
		if ( ! $roles ) {
			return array();
		}
		$users = get_users( array( 'role__in' => $roles, 'fields' => array( 'user_email' ) ) );
	}
	return wp_list_pluck( $users, 'user_email' );
}

/**
 * Sends one HTML email (wrapped in the brand template) to a list of addresses.
 * Returns array('sent' => int, 'failed' => int) instead of a single count, so
 * callers can show failures separately (needed for the History table).
 */
function msc_bulk_email_dispatch( $subject, $message_html, $attachment_id, $recipient_emails, &$per_recipient_result = null ) {
	$wrapped = function_exists( 'msc_alumni_email_wrapper' ) ? msc_alumni_email_wrapper( $message_html ) : $message_html;

	$attachments = array();
	if ( $attachment_id ) {
		$path = get_attached_file( $attachment_id );
		if ( $path && file_exists( $path ) ) {
			$attachments[] = $path;
		}
	}

	$settings = msc_bulk_email_get_settings();
	$headers  = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( ! empty( $settings['reply_to'] ) ) {
		$headers[] = 'Reply-To: ' . $settings['reply_to'];
	}

	// Sender Name / Sender Email from Settings — applied for the duration of
	// this dispatch only via the standard wp_mail filters, then removed.
	$from_email = function ( $original_email ) use ( $settings ) {
		return ! empty( $settings['sender_email'] ) ? $settings['sender_email'] : $original_email;
	};
	$from_name = function ( $original_name ) use ( $settings ) {
		return ! empty( $settings['sender_name'] ) ? $settings['sender_name'] : $original_name;
	};
	add_filter( 'wp_mail_from', $from_email );
	add_filter( 'wp_mail_from_name', $from_name );

	$sent    = 0;
	$failed  = 0;
	$per_recipient_result = array();
	foreach ( $recipient_emails as $email ) {
		// Sent directly via wp_mail() (not msc_alumni_send_html_email(), which
		// is shared with the registration approval/rejection emails and
		// doesn't accept attachments) — keeps this attachment fix scoped to
		// bulk email only, without touching that shared file.
		$mail_error = null;
		$capture_error = function ( $wp_error ) use ( &$mail_error ) {
			$mail_error = $wp_error;
		};
		add_action( 'wp_mail_failed', $capture_error );
		$ok = wp_mail( $email, $subject, $wrapped, $headers, $attachments );
		remove_action( 'wp_mail_failed', $capture_error );

		if ( $ok ) {
			$sent++;
			$per_recipient_result[ $email ] = array( 'ok' => true, 'message' => 'Sent' );
		} else {
			$failed++;
			$reason = $mail_error instanceof WP_Error ? $mail_error->get_error_message() : 'wp_mail() returned false';
			$per_recipient_result[ $email ] = array( 'ok' => false, 'message' => $reason );
		}
	}

	remove_filter( 'wp_mail_from', $from_email );
	remove_filter( 'wp_mail_from_name', $from_name );

	return array( 'sent' => $sent, 'failed' => $failed );
}

/**
 * Loads a saved announcement and sends it to its real recipient list right now
 * — used by the scheduled-send cron job (runs server-side with no admin
 * browsing, so it isn't shown live progress; it just sends and records the result).
 */
function msc_bulk_email_send_now( $email_id ) {
	global $wpdb;
	$table = msc_bulk_email_table();

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $email_id ) );
	if ( ! $row ) {
		return;
	}

	$recipients = msc_bulk_email_get_recipients( $row );
	$result     = msc_bulk_email_dispatch( $row->subject, $row->content, $row->attachment_id, $recipients );

	$wpdb->update( $table, array(
		'status'           => 'sent',
		'sent_at'          => current_time( 'mysql' ),
		'sent_count'       => $result['sent'],
		'failed_count'     => $result['failed'],
		'total_recipients' => count( $recipients ),
	), array( 'id' => $email_id ) );
}

// ============================================================
// 6. LIVE PROGRESS SCREEN — batched sending with a progress bar
// ============================================================
// "Start Sending" (immediate) no longer sends everything in one request.
// The Progress Screen's JS polls an AJAX endpoint that sends one batch at
// a time, updating the DB row as it goes.
//
// Where the pending recipient list lives depends on the "Queue Enabled"
// setting:
//   - ON  (default): wp_bulk_email_queue — persistent, survives a crashed
//     request or a server restart, and is what makes "Retry Failed Emails"
//     possible (a failed row just stays in the table to be retried).
//   - OFF: the old transient-based queue — simpler, but the whole
//     recipient list is lost if sending is interrupted.
// Every send attempt (either path) can optionally also write a row to
// wp_bulk_email_logs; currently only the queue path does, since that's
// the one meant to be durable.

function msc_bulk_email_queue_key( $email_id ) {
	return 'msc_bulk_email_queue_' . $email_id;
}

/**
 * Resolves the recipients and queues them for sending (DB table or
 * transient, per Settings → Queue Enabled), then marks the row as actively
 * sending. The Progress Screen's JS then drives
 * msc_bulk_email_handle_process_batch() to work through that queue.
 */
function msc_bulk_email_start_live_sending( $email_id ) {
	global $wpdb;
	$table    = msc_bulk_email_table();
	$settings = msc_bulk_email_get_settings();

	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $email_id ) );
	if ( ! $row ) {
		return;
	}

	$recipients = msc_bulk_email_get_recipients( $row );

	if ( $settings['queue_enabled'] ) {
		$queue_table = msc_bulk_email_queue_table();

		// Clear out any leftover rows from a previous send of this same
		// campaign (e.g. resending after edits) before queuing fresh ones.
		$wpdb->delete( $queue_table, array( 'campaign_id' => $email_id ) );

		foreach ( $recipients as $email ) {
			$user = get_user_by( 'email', $email );
			$wpdb->insert( $queue_table, array(
				'campaign_id' => $email_id,
				'user_id'     => $user ? $user->ID : null,
				'email'       => $email,
				'status'      => 'pending',
				'attempts'    => 0,
			) );
		}
	} else {
		set_transient( msc_bulk_email_queue_key( $email_id ), $recipients, DAY_IN_SECONDS );
	}

	$wpdb->update( $table, array(
		'status'             => 'sending',
		'total_recipients'   => count( $recipients ),
		'sent_count'         => 0,
		'failed_count'       => 0,
		'sending_started_at' => current_time( 'mysql' ),
	), array( 'id' => $email_id ) );
}

/**
 * How many emails have already gone out today across all campaigns —
 * used to enforce Settings → Daily Limit. Counts from the persistent
 * queue table, so it only applies when Queue Enabled is on.
 */
function msc_bulk_email_sent_today_count() {
	global $wpdb;
	$queue_table = msc_bulk_email_queue_table();
	return (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$queue_table} WHERE status = 'sent' AND DATE(sent_at) = CURDATE()"
	);
}

/**
 * AJAX: send the next batch off the queue, update the DB counters, and
 * report back progress for the JS to render.
 */
add_action( 'wp_ajax_msc_bulk_email_process_batch', 'msc_bulk_email_handle_process_batch' );
function msc_bulk_email_handle_process_batch() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'msc_bulk_email_progress', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Security check failed.' ), 403 );
	}

	$email_id = isset( $_POST['email_id'] ) ? absint( $_POST['email_id'] ) : 0;
	if ( ! $email_id ) {
		wp_send_json_error( array( 'message' => 'Missing email_id.' ), 400 );
	}

	global $wpdb;
	$table    = msc_bulk_email_table();
	$settings = msc_bulk_email_get_settings();
	$row      = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $email_id ) );
	if ( ! $row ) {
		wp_send_json_error( array( 'message' => 'Announcement not found.' ), 404 );
	}

	if ( $settings['queue_enabled'] ) {
		wp_send_json_success( msc_bulk_email_process_batch_from_queue_table( $row, $settings ) );
	} else {
		wp_send_json_success( msc_bulk_email_process_batch_from_transient( $row, $settings ) );
	}
}

/**
 * Batch processing against the persistent wp_bulk_email_queue table.
 * Also logs each attempt to wp_bulk_email_logs and honors Retry Failed
 * Emails + Daily Limit.
 */
function msc_bulk_email_process_batch_from_queue_table( $row, $settings ) {
	global $wpdb;
	$table       = msc_bulk_email_table();
	$queue_table = msc_bulk_email_queue_table();
	$logs_table  = msc_bulk_email_logs_table();
	$email_id    = $row->id;

	$retry_clause = $settings['retry_failed']
		? $wpdb->prepare( " OR ( status = 'failed' AND attempts < %d )", $settings['retry_attempts'] )
		: '';
	$eligible_where = $wpdb->prepare( "campaign_id = %d AND ( status = 'pending'", $email_id ) . $retry_clause . ' )';

	// Already finished, or nothing left to do — just report final state.
	$remaining_before = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$queue_table} WHERE {$eligible_where}" );
	if ( 'sending' !== $row->status || 0 === $remaining_before ) {
		if ( 'sending' === $row->status && 0 === $remaining_before ) {
			$wpdb->update( $table, array( 'status' => 'sent', 'sent_at' => current_time( 'mysql' ) ), array( 'id' => $email_id ) );
		}
		return array(
			'sent' => (int) $row->sent_count, 'failed' => (int) $row->failed_count,
			'total' => (int) $row->total_recipients, 'remaining' => 0, 'speed' => 0, 'done' => true,
		);
	}

	// Processing lock — avoids two overlapping batches (e.g. two open tabs)
	// double-sending the same recipients.
	$lock_key = 'msc_bulk_email_lock_' . $email_id;
	if ( get_transient( $lock_key ) ) {
		return array(
			'sent' => (int) $row->sent_count, 'failed' => (int) $row->failed_count,
			'total' => (int) $row->total_recipients, 'remaining' => $remaining_before, 'speed' => 0, 'done' => false,
		);
	}
	set_transient( $lock_key, 1, 30 ); // safety-net expiry in case a request dies mid-batch

	// Daily Limit — cap this batch to whatever allowance is left today.
	$batch_size = (int) $settings['batch_size'];
	if ( ! empty( $settings['daily_limit'] ) ) {
		$remaining_today = max( 0, (int) $settings['daily_limit'] - msc_bulk_email_sent_today_count() );
		$batch_size       = min( $batch_size, $remaining_today );
	}

	if ( $batch_size <= 0 ) {
		// Limit reached for today — hold here without sending; the JS keeps
		// polling (at Settings → Delay Between Batches) and will pick back
		// up once the daily counter resets after midnight.
		delete_transient( $lock_key );
		return array(
			'sent' => (int) $row->sent_count, 'failed' => (int) $row->failed_count,
			'total' => (int) $row->total_recipients, 'remaining' => $remaining_before,
			'speed' => 0, 'done' => false, 'limited' => true,
		);
	}

	$batch = $wpdb->get_results( "SELECT * FROM {$queue_table} WHERE {$eligible_where} ORDER BY id ASC LIMIT {$batch_size}" );

	$per_recipient_result = array();
	$result = msc_bulk_email_dispatch( $row->subject, $row->content, $row->attachment_id, wp_list_pluck( $batch, 'email' ), $per_recipient_result );

	foreach ( $batch as $queue_row ) {
		$outcome = $per_recipient_result[ $queue_row->email ] ?? array( 'ok' => false, 'message' => 'Unknown error' );

		$wpdb->update( $queue_table, array(
			'status'   => $outcome['ok'] ? 'sent' : 'failed',
			'attempts' => (int) $queue_row->attempts + 1,
			'sent_at'  => $outcome['ok'] ? current_time( 'mysql' ) : null,
		), array( 'id' => $queue_row->id ) );

		$wpdb->insert( $logs_table, array(
			'campaign_id'   => $email_id,
			'user_id'       => $queue_row->user_id,
			'response'      => $outcome['ok'] ? $outcome['message'] : null,
			'failed_reason' => $outcome['ok'] ? null : $outcome['message'],
			'created_at'    => current_time( 'mysql' ),
		) );
	}

	$new_sent = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$queue_table} WHERE campaign_id = %d AND status = 'sent'", $email_id ) );
	$new_fail = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$queue_table} WHERE campaign_id = %d AND status = 'failed'", $email_id ) );
	$remaining_after = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$queue_table} WHERE {$eligible_where}" );
	$done = ( 0 === $remaining_after );

	$update = array( 'sent_count' => $new_sent, 'failed_count' => $new_fail );
	if ( $done ) {
		$update['status']  = 'sent';
		$update['sent_at'] = current_time( 'mysql' );
	}
	$wpdb->update( $table, $update, array( 'id' => $email_id ) );
	delete_transient( $lock_key );

	$speed = 0;
	if ( $row->sending_started_at ) {
		$elapsed_minutes = max( 0.01, ( time() - strtotime( $row->sending_started_at ) ) / 60 );
		$speed           = (int) round( ( $new_sent + $new_fail ) / $elapsed_minutes );
	}

	return array(
		'sent' => $new_sent, 'failed' => $new_fail, 'total' => (int) $row->total_recipients,
		'remaining' => $remaining_after, 'speed' => $speed, 'done' => $done,
	);
}

/**
 * Legacy batch processing against a transient (used when Queue Enabled is
 * off). No persistent per-recipient tracking, no retry, no daily limit —
 * kept simple on purpose since this is the "lightweight" mode.
 */
function msc_bulk_email_process_batch_from_transient( $row, $settings ) {
	global $wpdb;
	$table     = msc_bulk_email_table();
	$email_id  = $row->id;
	$queue_key = msc_bulk_email_queue_key( $email_id );
	$queue     = get_transient( $queue_key );

	if ( false === $queue || 'sending' !== $row->status ) {
		return array(
			'sent' => (int) $row->sent_count, 'failed' => (int) $row->failed_count,
			'total' => (int) $row->total_recipients, 'remaining' => 0, 'speed' => 0, 'done' => true,
		);
	}

	$lock_key = 'msc_bulk_email_lock_' . $email_id;
	if ( get_transient( $lock_key ) ) {
		return array(
			'sent' => (int) $row->sent_count, 'failed' => (int) $row->failed_count,
			'total' => (int) $row->total_recipients, 'remaining' => count( $queue ), 'speed' => 0, 'done' => false,
		);
	}
	set_transient( $lock_key, 1, 30 );

	$batch    = array_splice( $queue, 0, (int) $settings['batch_size'] );
	$result   = msc_bulk_email_dispatch( $row->subject, $row->content, $row->attachment_id, $batch );
	$new_sent = (int) $row->sent_count + $result['sent'];
	$new_fail = (int) $row->failed_count + $result['failed'];
	$done     = empty( $queue );

	$update = array( 'sent_count' => $new_sent, 'failed_count' => $new_fail );
	if ( $done ) {
		$update['status']  = 'sent';
		$update['sent_at'] = current_time( 'mysql' );
		delete_transient( $queue_key );
	} else {
		set_transient( $queue_key, $queue, DAY_IN_SECONDS );
	}
	$wpdb->update( $table, $update, array( 'id' => $email_id ) );
	delete_transient( $lock_key );

	$speed = 0;
	if ( $row->sending_started_at ) {
		$elapsed_minutes = max( 0.01, ( time() - strtotime( $row->sending_started_at ) ) / 60 );
		$speed           = (int) round( ( $new_sent + $new_fail ) / $elapsed_minutes );
	}

	return array(
		'sent' => $new_sent, 'failed' => $new_fail, 'total' => (int) $row->total_recipients,
		'remaining' => count( $queue ), 'speed' => $speed, 'done' => $done,
	);
}

/**
 * The Progress Screen — shown right after clicking "Start Sending" (immediate).
 * Polls the AJAX batch processor until done, then shows a final summary.
 */
function msc_bulk_email_render_progress_screen( $row ) {
	$already_done = ( 'sent' === $row->status );
	$settings     = msc_bulk_email_get_settings();
	// Floor of 1s so a 0-second setting can't hammer the server with
	// back-to-back requests.
	$poll_delay_ms = max( 1000, (int) $settings['batch_delay'] * 1000 );
	?>
	<h2>Progress Screen</h2>
	<div id="msc-be-progress" style="background:#f6f7f7;border:1px solid #dcdcde;border-radius:8px;padding:24px;max-width:600px;font-family:Consolas,Menlo,monospace;">
		<div id="msc-be-progress-label" style="margin-bottom:10px;"><?php echo $already_done ? 'Done' : 'Sending...'; ?></div>
		<div style="background:#dcdcde;border-radius:4px;height:10px;overflow:hidden;margin-bottom:16px;">
			<div id="msc-be-progress-bar" style="background:#101d3d;height:100%;width:<?php echo $already_done ? '100' : '0'; ?>%;transition:width .3s ease;"></div>
		</div>
		<div id="msc-be-progress-count" style="margin-bottom:10px;"><?php echo (int) $row->sent_count + (int) $row->failed_count; ?> / <?php echo (int) $row->total_recipients; ?> Sent</div>
		<div style="margin-bottom:4px;color:#6b7280;">Remaining</div>
		<div id="msc-be-remaining" style="margin-bottom:14px;">
			<?php echo $already_done ? 0 : max( 0, (int) $row->total_recipients - (int) $row->sent_count - (int) $row->failed_count ); ?>
		</div>
		<div style="margin-bottom:4px;color:#6b7280;">Speed</div>
		<div id="msc-be-speed" style="margin-bottom:14px;">— /min</div>
		<div style="margin-bottom:4px;color:#6b7280;">Status</div>
		<div id="msc-be-status"><?php echo $already_done ? 'Sent' : 'Running'; ?></div>
	</div>

	<?php if ( ! $already_done ) : ?>
	<script>
	( function () {
		var emailId  = <?php echo (int) $row->id; ?>;
		var nonce    = '<?php echo esc_js( wp_create_nonce( 'msc_bulk_email_progress' ) ); ?>';
		var ajaxUrl  = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
		var pollDelay = <?php echo (int) $poll_delay_ms; ?>;

		var bar     = document.getElementById( 'msc-be-progress-bar' );
		var count   = document.getElementById( 'msc-be-progress-count' );
		var remain  = document.getElementById( 'msc-be-remaining' );
		var speedEl = document.getElementById( 'msc-be-speed' );
		var statusEl = document.getElementById( 'msc-be-status' );
		var label   = document.getElementById( 'msc-be-progress-label' );

		function poll() {
			var body = new URLSearchParams();
			body.append( 'action', 'msc_bulk_email_process_batch' );
			body.append( 'nonce', nonce );
			body.append( 'email_id', emailId );

			fetch( ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString()
			} )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res.success ) {
						statusEl.textContent = 'Error';
						return;
					}
					var d = res.data;
					var handled = d.sent + d.failed;
					var pct = d.total > 0 ? Math.round( ( handled / d.total ) * 100 ) : 100;

					bar.style.width = pct + '%';
					count.textContent = handled + ' / ' + d.total + ' Sent';
					remain.textContent = d.remaining;
					speedEl.textContent = d.speed + ' /min';

					if ( d.done ) {
						label.textContent = 'Done';
						statusEl.textContent = 'Sent';
					} else if ( d.limited ) {
						statusEl.textContent = 'Daily limit reached — will resume tomorrow';
						setTimeout( poll, pollDelay );
					} else {
						statusEl.textContent = 'Running';
						setTimeout( poll, pollDelay );
					}
				} )
				.catch( function () {
					statusEl.textContent = 'Error — retrying...';
					setTimeout( poll, 3000 );
				} );
		}

		poll();
	} )();
	</script>
	<?php endif; ?>
	<?php
}

// Cron hook — fires at the scheduled time even if no admin is browsing the site
// (as long as WP-Cron gets triggered, which it is by any visit to the site;
// for a low-traffic local dev site a real server cron hitting wp-cron.php is
// more reliable, but this works for testing).
add_action( 'msc_bulk_email_scheduled_send', 'msc_bulk_email_send_now' );

// ============================================================
// 7. BOUNCE DETECTION — reads real bounce notices out of the Gmail inbox
// (via IMAP) and flips those recipients from Sent to Failed.
// ============================================================
// wp_mail() being "true" only means Gmail accepted the message — a genuine
// "address not found" bounce is a separate email that lands back in the
// inbox afterward. This section polls that inbox every 15 minutes, reads
// the standard machine-readable bounce format (RFC 3464) that Gmail
// attaches to its bounce notices, pulls out which address failed, and
// updates the matching queue/campaign rows.

add_filter( 'cron_schedules', 'msc_bulk_email_cron_schedules' );
function msc_bulk_email_cron_schedules( $schedules ) {
	$schedules['msc_bulk_email_15min'] = array(
		'interval' => 15 * MINUTE_IN_SECONDS,
		'display'  => 'Every 15 Minutes (Bulk Email Bounce Check)',
	);
	return $schedules;
}

/**
 * Schedules or clears the recurring bounce-check cron to match the
 * "Enable Bounce Checking" setting. Called on settings save, and once on
 * admin_init as a safety net in case the option was changed some other way.
 */
function msc_bulk_email_sync_bounce_cron( $enabled ) {
	$scheduled = wp_next_scheduled( 'msc_bulk_email_check_bounces' );
	if ( $enabled && ! $scheduled ) {
		wp_schedule_event( time() + 60, 'msc_bulk_email_15min', 'msc_bulk_email_check_bounces' );
	} elseif ( ! $enabled && $scheduled ) {
		wp_unschedule_event( $scheduled, 'msc_bulk_email_check_bounces' );
	}
}
add_action( 'admin_init', function () {
	$s = msc_bulk_email_get_settings();
	msc_bulk_email_sync_bounce_cron( $s['bounce_check_enabled'] );
} );

add_action( 'msc_bulk_email_check_bounces', 'msc_bulk_email_run_bounce_check' );

/**
 * AJAX: manual "Check Bounces Now" button on the Settings page — runs the
 * exact same check as the cron, synchronously, so the connection can be
 * tested right away instead of waiting up to 15 minutes.
 */
add_action( 'wp_ajax_msc_bulk_email_check_bounces_now', 'msc_bulk_email_handle_check_bounces_now' );
function msc_bulk_email_handle_check_bounces_now() {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'msc_bulk_email_bounce_check', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Security check failed.' ), 403 );
	}

	$result = msc_bulk_email_run_bounce_check();

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success( array(
		'message' => sprintf( 'Checked mailbox: %d bounce notice(s) found, %d recipient(s) marked Failed.', $result['found'], $result['matched'] ),
	) );
}

/**
 * The actual IMAP scan. Returns array('found' => int, 'matched' => int) on
 * success, or a WP_Error if the mailbox couldn't be reached at all.
 */
function msc_bulk_email_run_bounce_check() {
	$settings = msc_bulk_email_get_settings();

	if ( ! $settings['bounce_check_enabled'] ) {
		return new WP_Error( 'msc_bounce_disabled', 'Bounce checking is turned off in Settings.' );
	}
	if ( ! extension_loaded( 'imap' ) ) {
		return new WP_Error( 'msc_bounce_no_imap', 'The PHP imap extension is not enabled on this server.' );
	}

	$email    = $settings['bounce_imap_email'] ?: $settings['sender_email'];
	$password = $settings['bounce_imap_app_password'];
	$host     = $settings['bounce_imap_host'] ?: 'imap.gmail.com';
	$port     = $settings['bounce_imap_port'] ?: 993;

	if ( ! $email || ! $password ) {
		return new WP_Error( 'msc_bounce_no_creds', 'Gmail address or App Password is missing in Settings.' );
	}

	$mailbox = '{' . $host . ':' . $port . '/imap/ssl}INBOX';
	$conn    = @imap_open( $mailbox, $email, $password ); // phpcs:ignore -- imap_* has no WP wrapper

	if ( ! $conn ) {
		$err = imap_last_error();
		return new WP_Error( 'msc_bounce_conn_failed', 'Could not connect to the mailbox: ' . ( $err ? $err : 'unknown error' ) );
	}

	// Gmail's own bounce notices come from mailer-daemon; this deliberately
	// doesn't restrict by UNSEEN so a bounce that arrived before the flag
	// was first turned on still gets picked up once.
	$message_numbers = imap_search( $conn, 'FROM "mailer-daemon@googlemail.com"' );
	if ( ! $message_numbers ) {
		$message_numbers = array();
	}

	$found   = count( $message_numbers );
	$matched = 0;

	foreach ( $message_numbers as $msg_no ) {
		$failed_address = null;
		$diagnostic     = '';

		// Preferred: the machine-readable delivery-status part (RFC 3464),
		// which Gmail includes on every bounce it sends.
		$structure = imap_fetchstructure( $conn, $msg_no );
		if ( isset( $structure->parts ) ) {
			foreach ( $structure->parts as $part_no => $part ) {
				$subtype = strtolower( $part->subtype ?? '' );
				if ( 'delivery-status' === $subtype ) {
					$body = imap_fetchbody( $conn, $msg_no, (string) ( $part_no + 1 ) );
					if ( preg_match( '/Final-Recipient:\s*rfc822;\s*(\S+)/i', $body, $m ) ) {
						$failed_address = strtolower( trim( $m[1] ) );
					}
					if ( preg_match( '/Diagnostic-Code:\s*(.+)/i', $body, $m ) ) {
						$diagnostic = trim( $m[1] );
					}
				}
			}
		}

		// Fallback: Gmail's human-readable bounce text, e.g. "Your message
		// wasn't delivered to X because the address couldn't be found".
		if ( ! $failed_address ) {
			$plain_body = imap_fetchbody( $conn, $msg_no, '1' );
			if ( preg_match( '/delivered to\s+([^\s<>]+@[^\s<>]+?)\s+because/i', $plain_body, $m ) ) {
				$failed_address = strtolower( trim( $m[1], " \t\n\r\0\x0B<>." ) );
				$diagnostic      = $diagnostic ?: 'Address not found';
			}
		}

		if ( $failed_address && msc_bulk_email_mark_recipient_bounced( $failed_address, $diagnostic ) ) {
			$matched++;
		}

		// Mark as seen so a re-run of the check (cron or manual) doesn't
		// reprocess the same notice every time.
		imap_setflag_full( $conn, (string) $msg_no, '\\Seen' );
	}

	imap_close( $conn );

	return array( 'found' => $found, 'matched' => $matched );
}

/**
 * Finds that address's most recent "sent" queue row and flips it to
 * "failed", updates the parent campaign's counters, and writes a log row —
 * the same bookkeeping a normal failed send goes through.
 */
function msc_bulk_email_mark_recipient_bounced( $email, $diagnostic ) {
	global $wpdb;
	$queue_table    = msc_bulk_email_queue_table();
	$logs_table     = msc_bulk_email_logs_table();
	$campaign_table = msc_bulk_email_table();

	$queue_row = $wpdb->get_row( $wpdb->prepare(
		"SELECT * FROM {$queue_table} WHERE email = %s AND status = 'sent' ORDER BY sent_at DESC LIMIT 1",
		$email
	) );
	if ( ! $queue_row ) {
		return false; // no matching sent row (already handled, or not sent through this system)
	}

	$wpdb->update( $queue_table, array( 'status' => 'failed' ), array( 'id' => $queue_row->id ) );

	$wpdb->insert( $logs_table, array(
		'campaign_id'   => $queue_row->campaign_id,
		'user_id'       => $queue_row->user_id,
		'failed_reason' => 'Bounced: ' . ( $diagnostic ?: 'Address not found' ),
		'created_at'    => current_time( 'mysql' ),
	) );

	$new_sent = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$queue_table} WHERE campaign_id = %d AND status = 'sent'", $queue_row->campaign_id ) );
	$new_fail = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$queue_table} WHERE campaign_id = %d AND status = 'failed'", $queue_row->campaign_id ) );
	$wpdb->update( $campaign_table, array( 'sent_count' => $new_sent, 'failed_count' => $new_fail ), array( 'id' => $queue_row->campaign_id ) );

	return true;
}

// Clears the cron on theme switch/deactivation so it doesn't keep firing
// against a mailbox nobody's watching anymore.
add_action( 'switch_theme', function () {
	$scheduled = wp_next_scheduled( 'msc_bulk_email_check_bounces' );
	if ( $scheduled ) {
		wp_unschedule_event( $scheduled, 'msc_bulk_email_check_bounces' );
	}
} );