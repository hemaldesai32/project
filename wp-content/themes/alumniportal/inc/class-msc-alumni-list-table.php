<?php
/**
 * File: class-msc-alumni-list-table.php
 * Required from functions.php before class-alumni-approval-admin.php
 * (which calls this class from msc_alumni_approval_page()).
 *
 * Gives the Alumni Registrations page the same native look as WordPress's
 * own Posts/Pages lists: checkboxes, sortable columns, search box, bulk
 * actions, and pagination -- instead of a plain hand-rolled HTML table.
 */

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MSC_Alumni_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'alumni',
			'plural'   => 'alumni',
			'ajax'     => false,
		) );
	}

	// ============================================================
	// COLUMNS
	// ============================================================

	public function get_columns() {
		return array(
			'cb'            => '<input type="checkbox" />',
			'photo'         => 'Profile',
			'name'          => 'Name',
			'email'         => 'Email',
			'mobile'        => 'Mobile',
			'location'      => 'City / Country',
			'registered'    => 'Registered',
			'status'        => 'Status',
			'actions'       => 'Actions',
		);
	}

	public function get_sortable_columns() {
		return array(
			'name'       => array( 'first_name', false ),
			'registered' => array( 'registered_date', true ), // true = already sorted by this, descending
			'status'     => array( 'approval_status', false ),
		);
	}

	protected function get_bulk_actions() {
		return array(
			'bulk_approve' => 'Approve',
			'bulk_reject'  => 'Reject',
			'bulk_delete'  => 'Delete',
		);
	}

	// ============================================================
	// ROW RENDERING
	// ============================================================

	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="profile_ids[]" value="%d" />', $item->id );
	}

	public function column_photo( $item ) {
		$url = alumniportal_avatar_url( $item->profile_photo_id, 'thumbnail' );
		if ( $url ) {
			return '<img src="' . esc_url( $url ) . '" class="msc-alumni-avatar" alt="">';
		}
		return '<span class="dashicons dashicons-admin-users msc-alumni-avatar-placeholder"></span>';
	}

	public function column_name( $item ) {
		$base_url = admin_url( 'admin.php?page=msc-alumni-approvals' );

		$view_url = add_query_arg( array( 'view_user' => $item->id ), $base_url );
		$edit_url = add_query_arg( array( 'action' => 'edit', 'profile_id' => $item->id ), $base_url );

		$name = '<strong><a href="' . esc_url( $view_url ) . '">' . esc_html( $item->first_name . ' ' . $item->last_name ) . '</a></strong>';

		// No Trash/soft-delete step -- Delete removes the profile and login
		// account immediately.
		$delete_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=msc_delete_alumni&profile_id=' . $item->id ),
			'msc_alumni_delete_' . $item->id
		);

		$actions = array(
			'edit'   => '<a href="' . esc_url( $edit_url ) . '">Edit</a>',
			'delete' => '<a href="' . esc_url( $delete_url ) . '" class="msc-confirm-action" data-msc-title="Delete this alumni?" data-msc-text="This permanently removes the profile and login account. This cannot be undone." data-msc-icon="warning" data-msc-confirm-text="Yes, delete" data-msc-confirm-color="#d63638" style="color:#d63638;">Delete</a>',
		);

		return $name . $this->row_actions( $actions );
	}

	public function column_status( $item ) {
		$colors = array(
			'pending'   => '#dba617',
			'in_review' => '#2271b1',
			'approved'  => '#00a32a',
			'rejected'  => '#d63638',
		);
		$labels = array(
			'pending'   => 'Pending',
			'in_review' => 'In Review',
			'approved'  => 'Approved',
			'rejected'  => 'Rejected',
		);
		$status = $item->approval_status ? $item->approval_status : 'pending';
		$color  = isset( $colors[ $status ] ) ? $colors[ $status ] : '#666';
		$label  = isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( $status );

		return '<span style="color:' . esc_attr( $color ) . ';font-weight:600;">' . esc_html( $label ) . '</span>';
	}

	/**
	 * View button + a single status dropdown (Pending / In Review / Approve /
	 * Reject) -- matches the pattern already used on the Stories screen, so
	 * admins get one consistent way to change status everywhere.
	 */
	public function column_actions( $item ) {
		$base_url = admin_url( 'admin.php?page=msc-alumni-approvals' );
		$view_url = add_query_arg( array( 'view_user' => $item->id ), $base_url );

		$status = $item->approval_status ? $item->approval_status : 'pending';

		$status_actions = array(
			'pending'   => 'msc_mark_pending_alumni',
			'in_review' => 'msc_mark_in_review_alumni',
			'approved'  => 'msc_approve_alumni',
			'rejected'  => 'msc_reject_alumni',
		);
		$status_labels = array(
			'pending'   => 'Pending',
			'in_review' => 'In Review',
			'approved'  => 'Approve',
			'rejected'  => 'Reject',
		);

		$status_messages = array(
			'pending'   => array( 'title' => 'Mark as Pending?', 'text' => 'This resets the registration back to pending review.', 'icon' => 'question', 'confirm' => 'Yes, mark it' ),
			'in_review' => array( 'title' => 'Mark as In Review?', 'text' => 'The applicant will get an email letting them know their registration is being reviewed.', 'icon' => 'question', 'confirm' => 'Yes, mark it' ),
			'approved'  => array( 'title' => 'Approve this alumni?', 'text' => 'They will receive an email to set their password and log in.', 'icon' => 'question', 'confirm' => 'Yes, approve' ),
			'rejected'  => array( 'title' => 'Reject this registration?', 'text' => 'A rejection email will be sent to the applicant.', 'icon' => 'warning', 'confirm' => 'Yes, reject' ),
		);

		$current_index = array_search( $status, array_keys( $status_labels ), true );

		// Which other statuses can be switched to, depending on where the
		// registration is right now:
		// - Pending    -> can go to In Review, Approve, or Reject
		// - In Review  -> can go to Approve or Reject (no going back to Pending)
		// - Approved   -> final state, no other option shown in the dropdown
		// - Rejected   -> can go to In Review or Approve (no going back to Pending)
		$allowed_transitions = array(
			'pending'   => array( 'in_review', 'approved', 'rejected' ),
			'in_review' => array( 'approved', 'rejected' ),
			'approved'  => array(),
			'rejected'  => array( 'in_review', 'approved' ),
		);
		$allowed = isset( $allowed_transitions[ $status ] ) ? $allowed_transitions[ $status ] : array_keys( $status_labels );

		// Same SweetAlert confirm used by the rest of this screen (msc-confirm-action) --
		// re-implemented here for a <select> since that click-triggered pattern only
		// applies to <a> links. Falls back to a plain confirm() if SweetAlert isn't
		// loaded for some reason.
		$onchange = "(function(sel){"
			. "var o=sel.options[sel.selectedIndex];"
			. "if(!sel.value){return;}"
			. "var url=sel.value,cur={$current_index};"
			. "if(window.Swal){"
				. "Swal.fire({title:o.dataset.title,text:o.dataset.text,icon:o.dataset.icon,showCancelButton:true,confirmButtonText:o.dataset.confirm}).then(function(r){"
					. "if(r.isConfirmed){window.location.href=url;}else{sel.selectedIndex=cur;}"
				. "});"
			. "}else{"
				. "if(confirm(o.dataset.title+'\\n\\n'+o.dataset.text)){window.location.href=url;}else{sel.selectedIndex=cur;}"
			. "}"
			. "})(this)";

		$select = '<select class="msc-alumni-status-select" onchange="' . esc_attr( $onchange ) . '">';
		foreach ( $status_labels as $key => $label ) {
			$msg = $status_messages[ $key ];
			if ( $key === $status ) {
				// The row's current status -- shown selected by default, but
				// with an empty value so re-picking it is a no-op, not a reload.
				$select .= '<option value="" selected>' . esc_html( $label ) . '</option>';
				continue;
			}
			if ( ! in_array( $key, $allowed, true ) ) {
				// Not a valid transition from the current status -- leave it
				// out of the dropdown entirely.
				continue;
			}
			$url = wp_nonce_url(
				admin_url( 'admin-post.php?action=' . $status_actions[ $key ] . '&profile_id=' . $item->id ),
				'msc_alumni_action_' . $item->id
			);
			$select .= '<option value="' . esc_url( $url ) . '" data-title="' . esc_attr( $msg['title'] ) . '" data-text="' . esc_attr( $msg['text'] ) . '" data-icon="' . esc_attr( $msg['icon'] ) . '" data-confirm="' . esc_attr( $msg['confirm'] ) . '">' . esc_html( $label ) . '</option>';
		}
		$select .= '</select>';

		if ( 'approved' === $status ) {
			$resend_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=msc_resend_alumni_password_email&profile_id=' . $item->id ),
				'msc_alumni_resend_' . $item->id
			);
			$select .= ' <a href="' . esc_url( $resend_url ) . '" class="button button-primary msc-confirm-action" data-msc-title="Resend welcome mail?" data-msc-text="The welcome mail with set password link will be sent to this alumni." data-msc-icon="question" data-msc-confirm-text="Yes, resend">Resend Mail</a>';
		}

		return '<div class="msc-alumni-actions"><a href="' . esc_url( $view_url ) . '" class="button">View</a> ' . $select . '</div>';
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'email':
				return esc_html( $item->email );
			case 'mobile':
				return esc_html( $item->mobile );
			case 'location':
				return esc_html( trim( $item->city . ', ' . $item->country, ', ' ) );
			case 'registered':
				return esc_html( date_i18n( 'Y-m-d h:i A', strtotime( $item->registered_date ) ) );
			default:
				return '';
		}
	}

	// ============================================================
	// STATUS TABS (the "All | Pending | Approved | Rejected" links)
	// ============================================================

	protected function get_views() {
		global $wpdb;
		$table = $wpdb->prefix . 'msc_alumni_profiles';

		$base_url = admin_url( 'admin.php?page=msc-alumni-approvals' );
		$current  = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';

		$count_all       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$count_pending   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'pending'" );
		$count_in_review = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'in_review'" );
		$count_approved  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'approved'" );
		$count_rejected  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE approval_status = 'rejected'" );

		$tabs = array(
			'all'       => 'All (' . $count_all . ')',
			'pending'   => 'Pending (' . $count_pending . ')',
			'in_review' => 'In Review (' . $count_in_review . ')',
			'approved'  => 'Approved (' . $count_approved . ')',
			'rejected'  => 'Rejected (' . $count_rejected . ')',
		);

		$views = array();
		foreach ( $tabs as $key => $label ) {
			$class = ( $current === $key ) ? 'current' : '';
			$url   = ( $key === 'all' ) ? $base_url : add_query_arg( 'status', $key, $base_url );
			$views[ $key ] = '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</a>';
		}
		return $views;
	}

	// ============================================================
	// DATA FETCHING -- search, sort, filter, paginate
	// ============================================================

	public function prepare_items() {
		global $wpdb;
		$table = $wpdb->prefix . 'msc_alumni_profiles';

		$per_page     = 20;
		$current_page = $this->get_pagenum();

		$where  = array( '1=1' );
		$params = array();

		// Status tab filter -- no Trash tab, so this only ever narrows by
		// approval status.
		$status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';
		if ( $status !== 'all' ) {
			$where[]  = 'approval_status = %s';
			$params[] = $status;
		}

		// Search box.
		if ( ! empty( $_REQUEST['s'] ) ) {
			$search   = '%' . $wpdb->esc_like( sanitize_text_field( $_REQUEST['s'] ) ) . '%';
			$where[]  = '(first_name LIKE %s OR last_name LIKE %s OR email LIKE %s OR current_org LIKE %s OR business_unit LIKE %s)';
			$params[] = $search;
			$params[] = $search;
			$params[] = $search;
			$params[] = $search;
			$params[] = $search;
		}

		$where_sql = implode( ' AND ', $where );

		// Sorting.
		$allowed_orderby = array( 'first_name', 'registered_date', 'approval_status' );
		$orderby = ( ! empty( $_GET['orderby'] ) && in_array( $_GET['orderby'], $allowed_orderby, true ) ) ? $_GET['orderby'] : 'registered_date';
		$order   = ( ! empty( $_GET['order'] ) && strtoupper( $_GET['order'] ) === 'ASC' ) ? 'ASC' : 'DESC';

		// Total count (for pagination), using the same WHERE clause.
		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$total_items = $params ? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : (int) $wpdb->get_var( $count_sql );

		// Actual page of results.
		$offset = ( $current_page - 1 ) * $per_page;
		$data_sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$data_params = array_merge( $params, array( $per_page, $offset ) );
		$this->items = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ) );

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page ),
		) );
	}

	// Message shown when there are no rows to display.
	public function no_items() {
		echo 'No alumni registrations found.';
	}
}