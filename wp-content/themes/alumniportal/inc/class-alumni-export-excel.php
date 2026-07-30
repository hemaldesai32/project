<?php
/**
 * File: class-alumni-export-excel.php
 * Required from functions.php after class-alumni-approval-admin.php.
 *
 * Adds an "Export to Excel" button on the Alumni Registrations and Referrals
 * list pages. Generates a genuine .xlsx file -- no PhpSpreadsheet, no
 * Composer, nothing to install. An .xlsx file is just a ZIP archive of a
 * few small XML files; this builds exactly that, using PHP's ZipArchive
 * class when it's available and falling back to a small pure-PHP ZIP
 * writer (msc_build_zip_stored(), further down) when it isn't -- some
 * hosts (this one included) don't have the zip extension enabled, and the
 * pure-PHP path needs nothing beyond core PHP.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================
// 1. GENERIC XLSX BUILDER -- reusable for any header/rows data
// ============================================================

/**
 * Builds a minimal but fully valid .xlsx file and sends it straight to the
 * browser as a download, then exits. Uses inline strings (no sharedStrings
 * table needed) to keep this dependency-free and simple.
 *
 * @param array  $headers  List of column header strings, e.g. array('Name','Email').
 * @param array  $rows     List of rows, each an array of cell values in the same
 *                         order as $headers.
 * @param string $filename Filename to send, e.g. 'alumni-export.xlsx'.
 */
function msc_export_xlsx( $headers, $rows, $filename ) {

	// No class_exists( 'ZipArchive' ) guard here anymore -- see the zip
	// step below, which uses ZipArchive when available and otherwise
	// falls back to msc_build_zip_stored(), a small pure-PHP ZIP writer
	// that needs nothing beyond core PHP.

	// Excel column letters go A, B, C ... Z, AA, AB ... -- this covers well
	// beyond the number of columns this form will ever have.
	$col_letter = function ( $index ) {
		$letters = '';
		$index++; // 1-based
		while ( $index > 0 ) {
			$rem = ( $index - 1 ) % 26;
			$letters = chr( 65 + $rem ) . $letters;
			$index = intdiv( $index - 1, 26 );
		}
		return $letters;
	};

	$xml_escape = function ( $value ) {
		$value = (string) $value;
		$value = str_replace(
			array( '&', '<', '>', '"', "'" ),
			array( '&amp;', '&lt;', '&gt;', '&quot;', '&apos;' ),
			$value
		);
		// Strip control characters XML can't contain (keeps tab/newline/CR).
		return preg_replace( '/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value );
	};

	// ---- Build the worksheet XML (header row + data rows) ----
	$sheet_rows = '';

	// Header row (row 1), bold via style index 1 (defined in styles.xml below).
	$sheet_rows .= '<row r="1">';
	foreach ( $headers as $i => $header ) {
		$cell_ref = $col_letter( $i ) . '1';
		$sheet_rows .= '<c r="' . $cell_ref . '" t="inlineStr" s="1"><is><t xml:space="preserve">' . $xml_escape( $header ) . '</t></is></c>';
	}
	$sheet_rows .= '</row>';

	// Data rows.
	foreach ( $rows as $r_index => $row ) {
		$excel_row_num = $r_index + 2; // row 1 is the header
		$sheet_rows .= '<row r="' . $excel_row_num . '">';
		foreach ( $row as $c_index => $value ) {
			$cell_ref = $col_letter( $c_index ) . $excel_row_num;
			$sheet_rows .= '<c r="' . $cell_ref . '" t="inlineStr"><is><t xml:space="preserve">' . $xml_escape( $value ) . '</t></is></c>';
		}
		$sheet_rows .= '</row>';
	}

	$sheet_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<sheetData>' . $sheet_rows . '</sheetData>
</worksheet>';

	// ---- Minimal styles.xml (adds one bold style for the header row) ----
	$styles_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="2">
<font><sz val="11"/><name val="Calibri"/></font>
<font><b/><sz val="11"/><name val="Calibri"/></font>
</fonts>
<fills count="1"><fill><patternFill patternType="none"/></fill></fills>
<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="2">
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
</cellXfs>
</styleSheet>';

	$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

	$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

	$workbook_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="Alumni" sheetId="1" r:id="rId1"/></sheets>
</workbook>';

	$workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

	// ---- Zip it all up, then stream it to the browser ----
	$zip_files = array(
		'[Content_Types].xml'          => $content_types,
		'_rels/.rels'                  => $rels,
		'xl/workbook.xml'               => $workbook_xml,
		'xl/_rels/workbook.xml.rels'    => $workbook_rels,
		'xl/styles.xml'                 => $styles_xml,
		'xl/worksheets/sheet1.xml'      => $sheet_xml,
	);

	if ( class_exists( 'ZipArchive' ) ) {
		$tmp_path = wp_tempnam( 'msc-alumni-export' );

		$zip = new ZipArchive();
		$zip->open( $tmp_path, ZipArchive::OVERWRITE );
		foreach ( $zip_files as $path => $contents ) {
			$zip->addFromString( $path, $contents );
		}
		$zip->close();

		$zip_bytes = file_get_contents( $tmp_path );
		unlink( $tmp_path );
	} else {
		// This host doesn't have the zip extension enabled -- build the
		// archive by hand instead. See msc_build_zip_stored() below.
		$zip_bytes = msc_build_zip_stored( $zip_files );
	}

	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'Content-Length: ' . strlen( $zip_bytes ) );
	echo $zip_bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary file data, not HTML.
	exit;
}

/**
 * Builds a valid ZIP archive (STORED / no compression) using nothing but
 * core PHP -- no ext-zip, no zlib. Good enough for the handful of small
 * XML files an .xlsx needs; not a general-purpose zip library.
 *
 * @param array $files Map of path-in-archive => raw file contents.
 * @return string Raw ZIP file bytes.
 */
function msc_build_zip_stored( $files ) {
	$local_entries    = '';
	$central_entries  = '';
	$offset           = 0;
	$count            = 0;

	// A fixed, valid MS-DOS date/time (zip's native timestamp format) --
	// the exact value doesn't matter for how the file opens.
	$dos_time = 0;
	$dos_date = ( 2020 - 1980 ) << 9 | ( 1 << 5 ) | 1;

	foreach ( $files as $path => $contents ) {
		$crc            = crc32( $contents );
		$size           = strlen( $contents );
		$name_len       = strlen( $path );

		$local_header  = "\x50\x4b\x03\x04";           // local file header signature
		$local_header .= pack( 'v', 20 );                // version needed
		$local_header .= pack( 'v', 0 );                 // general purpose flag
		$local_header .= pack( 'v', 0 );                 // compression method: 0 = stored
		$local_header .= pack( 'v', $dos_time );
		$local_header .= pack( 'v', $dos_date );
		$local_header .= pack( 'V', $crc );
		$local_header .= pack( 'V', $size );              // compressed size == size (stored)
		$local_header .= pack( 'V', $size );              // uncompressed size
		$local_header .= pack( 'v', $name_len );
		$local_header .= pack( 'v', 0 );                  // extra field length
		$local_header .= $path;

		$local_entries .= $local_header . $contents;

		$central_header  = "\x50\x4b\x01\x02";          // central directory header signature
		$central_header .= pack( 'v', 20 );               // version made by
		$central_header .= pack( 'v', 20 );               // version needed
		$central_header .= pack( 'v', 0 );                // general purpose flag
		$central_header .= pack( 'v', 0 );                // compression method
		$central_header .= pack( 'v', $dos_time );
		$central_header .= pack( 'v', $dos_date );
		$central_header .= pack( 'V', $crc );
		$central_header .= pack( 'V', $size );
		$central_header .= pack( 'V', $size );
		$central_header .= pack( 'v', $name_len );
		$central_header .= pack( 'v', 0 );                // extra field length
		$central_header .= pack( 'v', 0 );                // file comment length
		$central_header .= pack( 'v', 0 );                // disk number start
		$central_header .= pack( 'v', 0 );                // internal file attributes
		$central_header .= pack( 'V', 0 );                // external file attributes
		$central_header .= pack( 'V', $offset );          // offset of local header
		$central_header .= $path;

		$central_entries .= $central_header;

		$offset += strlen( $local_header ) + $size;
		$count++;
	}

	$central_size   = strlen( $central_entries );
	$central_offset = $offset;

	$end_record  = "\x50\x4b\x05\x06";     // end of central directory signature
	$end_record .= pack( 'v', 0 );          // number of this disk
	$end_record .= pack( 'v', 0 );          // disk where central directory starts
	$end_record .= pack( 'v', $count );     // number of records on this disk
	$end_record .= pack( 'v', $count );     // total number of records
	$end_record .= pack( 'V', $central_size );
	$end_record .= pack( 'V', $central_offset );
	$end_record .= pack( 'v', 0 );          // comment length

	return $local_entries . $central_entries . $end_record;
}

// ============================================================
// 2. EXPORT BUTTON HANDLER -- pulls alumni data and calls the builder above
// ============================================================

add_action( 'admin_post_msc_export_alumni_excel', 'msc_handle_export_alumni_excel' );
function msc_handle_export_alumni_excel() {

	if ( ! current_user_can( 'manage_options' )
		|| ! isset( $_GET['_wpnonce'] )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_export_alumni_excel' ) ) {
		wp_die( 'Security check failed.' );
	}

	global $wpdb;
	$table = $wpdb->prefix . 'msc_alumni_profiles';

	// Respect whichever status tab was active when Export was clicked
	// (All / Pending / Approved / Rejected), same as what's on screen.
	$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';

	if ( $status !== 'all' ) {
		$rows_data = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE approval_status = %s ORDER BY registered_date DESC",
			$status
		) );
	} else {
		$rows_data = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY registered_date DESC" );
	}

	$headers = array(
		'First Name', 'Last Name', 'Gender', 'Email', 'Mobile', 'Country', 'City',
		'LinkedIn', 'Employee ID', 'Business Unit', 'Office Location', 'Designation at MSC',
		'Year Joined', 'Year Left', 'Reporting Manager', 'Current Organization',
		'Current Designation', 'Industry', 'Years of Experience', 'Bio',
		'Status', 'Registered Date',
	);

	$status_labels = array(
		'pending'   => 'Pending',
		'in_review' => 'In Review',
		'approved'  => 'Approved',
		'rejected'  => 'Rejected',
	);

	$rows = array();
	foreach ( $rows_data as $r ) {
		$r_status = $r->approval_status ? $r->approval_status : 'pending';
		$rows[] = array(
			$r->first_name, $r->last_name, $r->gender, $r->email, $r->mobile, $r->country, $r->city,
			$r->linkedin, $r->employee_id, $r->business_unit, $r->office_location, $r->designation_msc,
			$r->year_joined, $r->year_left, $r->reporting_manager, $r->current_org,
			$r->current_designation, $r->industry, $r->years_experience, $r->bio,
			isset( $status_labels[ $r_status ] ) ? $status_labels[ $r_status ] : ucfirst( $r_status ), $r->registered_date,
		);
	}

	$filename = 'alumni-registrations-' . $status . '-' . gmdate( 'Y-m-d' ) . '.xlsx';

	msc_export_xlsx( $headers, $rows, $filename );
}

// ============================================================
// 3. ADD THE "Export to Excel" BUTTON to the list page header
// ============================================================

add_action( 'msc_alumni_list_page_header_actions', 'msc_alumni_render_export_button' );
function msc_alumni_render_export_button() {
	$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';

	$export_url = wp_nonce_url(
		add_query_arg(
			array( 'action' => 'msc_export_alumni_excel', 'status' => $status ),
			admin_url( 'admin-post.php' )
		),
		'msc_export_alumni_excel'
	);

	echo '<a href="' . esc_url( $export_url ) . '" class="page-title-action">Export to Excel</a>';
}

// ============================================================
// 4. "Export to Excel" for the Referrals screen (alumni_referral CPT)
// ============================================================

add_action( 'admin_post_msc_export_alumni_referrals_excel', 'msc_handle_export_alumni_referrals_excel' );
function msc_handle_export_alumni_referrals_excel() {

	if ( ! current_user_can( 'manage_options' )
		|| ! isset( $_GET['_wpnonce'] )
		|| ! wp_verify_nonce( $_GET['_wpnonce'], 'msc_export_alumni_referrals_excel' ) ) {
		wp_die( 'Security check failed.' );
	}

	$referrals = get_posts(
		array(
			'post_type'      => 'alumni_referral',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$headers = array(
		'Candidate Name', 'Candidate Email', 'Role', 'LinkedIn', 'Resume URL',
		'Notes', 'Referred By', 'Referred By Email', 'Date',
	);

	$rows = array();
	foreach ( $referrals as $referral ) {
		$resume_id   = (int) get_post_meta( $referral->ID, 'candidate_resume_id', true );
		$resume_url  = $resume_id ? wp_get_attachment_url( $resume_id ) : '';
		$referrer_id = (int) get_post_meta( $referral->ID, 'referred_by', true );
		$referrer    = $referrer_id ? get_userdata( $referrer_id ) : false;

		$rows[] = array(
			get_post_meta( $referral->ID, 'candidate_name', true ),
			get_post_meta( $referral->ID, 'candidate_email', true ),
			get_post_meta( $referral->ID, 'candidate_role', true ),
			get_post_meta( $referral->ID, 'candidate_link', true ),
			$resume_url,
			get_post_meta( $referral->ID, 'candidate_notes', true ),
			$referrer ? $referrer->display_name : '',
			$referrer ? $referrer->user_email : '',
			get_the_date( 'Y-m-d h:i A', $referral ),
		);
	}

	$filename = 'alumni-referrals-' . gmdate( 'Y-m-d' ) . '.xlsx';

	msc_export_xlsx( $headers, $rows, $filename );
}

/**
 * The Referrals screen is a stock WP_List_Table (edit.php?post_type=alumni_referral),
 * not our own custom page, so there's no header-actions hook to plug into here --
 * this prints the button into the list table's own top toolbar area instead.
 */
add_action( 'restrict_manage_posts', 'msc_alumni_render_referral_export_button' );
function msc_alumni_render_referral_export_button( $post_type ) {
	if ( 'alumni_referral' !== $post_type ) {
		return;
	}

	$export_url = wp_nonce_url(
		add_query_arg(
			array( 'action' => 'msc_export_alumni_referrals_excel' ),
			admin_url( 'admin-post.php' )
		),
		'msc_export_alumni_referrals_excel'
	);

	echo '<a href="' . esc_url( $export_url ) . '" class="button" style="margin-left:6px;">Export to Excel</a>';
}