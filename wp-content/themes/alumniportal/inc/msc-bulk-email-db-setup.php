<?php
/**
 * File: msc-bulk-email-db-setup.php
 * Add to functions.php.
 *
 * Creates the Bulk Email tables:
 *   - wp_bulk_email_campaigns : one row per announcement (draft, scheduled, sending, sent)
 *   - wp_bulk_email_queue     : one row per recipient per campaign — the persistent send queue
 *   - wp_bulk_email_logs      : one row per send attempt (result, opens, clicks, failures)
 *
 * NOTE ON MIGRATION: this replaces the old single-table design
 * (wp_msc_bulk_emails). Existing rows in that table are NOT copied over
 * automatically — this only creates the new tables. Say the word if you
 * want a one-time migration script for whatever's already in there.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MSC_BULK_EMAIL_DB_VERSION', '2.0' );

function msc_bulk_email_campaigns_table() {
	global $wpdb;
	return $wpdb->prefix . 'bulk_email_campaigns';
}

function msc_bulk_email_queue_table() {
	global $wpdb;
	return $wpdb->prefix . 'bulk_email_queue';
}

function msc_bulk_email_logs_table() {
	global $wpdb;
	return $wpdb->prefix . 'bulk_email_logs';
}

// Back-compat alias — the admin class calls msc_bulk_email_table() in a lot
// of places; it now just points at the campaigns table.
function msc_bulk_email_table() {
	return msc_bulk_email_campaigns_table();
}

function msc_bulk_email_create_table() {
	global $wpdb;

	$charset_collate = $wpdb->get_charset_collate();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$campaigns = msc_bulk_email_campaigns_table();
	$queue     = msc_bulk_email_queue_table();
	$logs      = msc_bulk_email_logs_table();

	// ---- Campaigns: one row per announcement ----
	$sql_campaigns = "CREATE TABLE {$campaigns} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		title varchar(255) NOT NULL DEFAULT '',
		subject varchar(255) NOT NULL DEFAULT '',
		content longtext,
		recipients_type varchar(20) NOT NULL DEFAULT 'all',
		recipient_roles text,
		attachment_id bigint(20) unsigned DEFAULT NULL,
		status varchar(20) NOT NULL DEFAULT 'draft',
		scheduled_at datetime DEFAULT NULL,
		sent_at datetime DEFAULT NULL,
		sent_count int unsigned NOT NULL DEFAULT 0,
		failed_count int unsigned NOT NULL DEFAULT 0,
		total_recipients int unsigned NOT NULL DEFAULT 0,
		sending_started_at datetime DEFAULT NULL,
		created_at datetime NOT NULL,
		updated_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY status (status)
	) {$charset_collate};";
	dbDelta( $sql_campaigns );

	// ---- Queue: one row per recipient per campaign — persistent send queue ----
	$sql_queue = "CREATE TABLE {$queue} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		campaign_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned DEFAULT NULL,
		email varchar(255) NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		attempts int unsigned NOT NULL DEFAULT 0,
		sent_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY campaign_id (campaign_id),
		KEY status (status)
	) {$charset_collate};";
	dbDelta( $sql_queue );

	// ---- Logs: one row per send attempt ----
	$sql_logs = "CREATE TABLE {$logs} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		campaign_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned DEFAULT NULL,
		response text,
		opened tinyint(1) NOT NULL DEFAULT 0,
		clicked tinyint(1) NOT NULL DEFAULT 0,
		failed_reason text,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY campaign_id (campaign_id)
	) {$charset_collate};";
	dbDelta( $sql_logs );

	update_option( 'msc_bulk_email_db_version', MSC_BULK_EMAIL_DB_VERSION );
}
add_action( 'after_switch_theme', 'msc_bulk_email_create_table' );

add_action( 'admin_init', 'msc_bulk_email_maybe_upgrade_db' );
function msc_bulk_email_maybe_upgrade_db() {
	if ( get_option( 'msc_bulk_email_db_version' ) !== MSC_BULK_EMAIL_DB_VERSION ) {
		msc_bulk_email_create_table();
	}
}

// ============================================================
// SETTINGS — one serialized option, always read back with defaults merged
// in so a field added later never comes back missing/undefined.
// ============================================================

function msc_bulk_email_default_settings() {
	return array(
		'batch_size'          => 50,   // emails per batch, 20–500
		'batch_delay'         => 5,     // seconds between batches
		'sender_name'         => get_bloginfo( 'name' ),
		'sender_email'        => get_option( 'admin_email' ),
		'reply_to'            => '',
		'smtp_enabled'        => 0,
		'queue_enabled'       => 1,
		'retry_failed'        => 1,
		'retry_attempts'      => 3,     // max retries per recipient, only used when retry_failed is on
		'daily_limit'         => 0,      // 0 = unlimited
		// Bounce detection (Gmail via IMAP) — turns a real "address not
		// found" bounce that lands back in the inbox into a Failed row,
		// since wp_mail() itself only knows the message was accepted, not
		// whether it actually arrived.
		'bounce_check_enabled' => 0,
		'bounce_imap_email'    => '',   // usually the same mailbox as Sender Email
		'bounce_imap_app_password' => '', // Google "App Password" — requires 2-Step Verification
		'bounce_imap_host'     => 'imap.gmail.com',
		'bounce_imap_port'     => 993,
	);
}

function msc_bulk_email_get_settings() {
	$saved = get_option( 'msc_bulk_email_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), msc_bulk_email_default_settings() );
}