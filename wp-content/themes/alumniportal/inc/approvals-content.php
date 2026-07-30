<?php
/**
 * Approve / reject for alumni-submitted content.
 *
 * One implementation, registered per post type, so stories and events behave
 * identically and a third type is one line of config away.
 *
 * WordPress gives us "pending" and "publish" already. "Rejected" is not a core
 * status, so we register it — otherwise a rejected item would sit in Drafts,
 * indistinguishable from something the author is still writing.
 *
 * @package AlumniPortal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post types that go through review.
 *
 * @return array Post type => labels used in notices and emails.
 */
function alumniportal_approval_types() {
	return array(
		'alumni_story' => array(
			'singular' => __( 'Story', 'alumniportal' ),
			'lower'    => __( 'story', 'alumniportal' ),
			'list'     => __( 'all stories', 'alumniportal' ),
		),
		'alumni_event' => array(
			'singular' => __( 'Event', 'alumniportal' ),
			'lower'    => __( 'event', 'alumniportal' ),
			'list'     => __( 'all events', 'alumniportal' ),
		),
	);
}

/**
 * Labels for one reviewed post type.
 *
 * @param string $post_type Post type.
 * @return array|null
 */
function alumniportal_approval_labels( $post_type ) {
	$types = alumniportal_approval_types();

	return isset( $types[ $post_type ] ) ? $types[ $post_type ] : null;
}

/**
 * A submission the administrator turned down.
 */
function alumniportal_register_rejected_status() {
	register_post_status(
		'rejected',
		array(
			'label'                     => _x( 'Rejected', 'post status', 'alumniportal' ),
			'public'                    => false,
			'internal'                  => false,
			'protected'                 => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of rejected items. */
			'label_count'               => _n_noop( 'Rejected <span class="count">(%s)</span>', 'Rejected <span class="count">(%s)</span>', 'alumniportal' ),
		)
	);
}
add_action( 'init', 'alumniportal_register_rejected_status' );

/**
 * How many items of a post type sit in a status.
 *
 * @param string $post_type Post type.
 * @param string $status    pending|publish|rejected.
 * @return int
 */
function alumniportal_count_by_post_status( $post_type, $status ) {
	$counts = wp_count_posts( $post_type );

	return isset( $counts->$status ) ? (int) $counts->$status : 0;
}

/**
 * Kept for readability at the call sites that only care about stories.
 *
 * @param string $status pending|publish|rejected.
 * @return int
 */
function alumniportal_count_stories( $status ) {
	return alumniportal_count_by_post_status( 'alumni_story', $status );
}

/* -------------------------------------------------------------------------
 * Register the hooks for every reviewed post type.
 * ---------------------------------------------------------------------- */

/**
 * Wire columns and status filters onto each post type.
 *
 * Registered at load time, not on admin_init — the list table asks for its
 * columns early, and hooking later means the filters are simply never seen.
 */
foreach ( array_keys( alumniportal_approval_types() ) as $alumniportal_reviewed_type ) {
	add_filter( "manage_{$alumniportal_reviewed_type}_posts_columns", 'alumniportal_approval_columns' );
	add_action( "manage_{$alumniportal_reviewed_type}_posts_custom_column", 'alumniportal_approval_column_content', 10, 2 );
	add_filter( "views_edit-{$alumniportal_reviewed_type}", 'alumniportal_approval_views' );
	add_filter( "bulk_actions-edit-{$alumniportal_reviewed_type}", 'alumniportal_approval_bulk_actions' );
}
unset( $alumniportal_reviewed_type );

/**
 * Drop "Draft" from Quick Edit and Bulk Edit on the reviewed post types.
 *
 * These posts move pending -> approved / rejected; Draft is not a step in that
 * review, and picking it would park a submission somewhere none of the status
 * tabs look. Published and Pending Review are left in place.
 *
 * @param array  $statuses  Status value => label.
 * @param string $post_type Post type being listed.
 * @return array
 */
function alumniportal_approval_quick_edit_statuses( $statuses, $post_type ) {
	if ( ! alumniportal_approval_labels( $post_type ) ) {
		return $statuses;
	}

	unset( $statuses['draft'], $statuses['future'] );

	// Stories: offer the whole pipeline here too, so Quick Edit and the stage
	// dropdown agree. Listing every stage also stops Quick Edit opening on the
	// wrong one — a status with no matching option leaves the box showing
	// "Published", and saving would quietly publish a story nobody approved.
	if ( alumniportal_uses_story_stages( $post_type ) ) {
		$keep = array();

		if ( isset( $statuses['-1'] ) ) {
			$keep['-1'] = $statuses['-1']; // "— No Change —" on Bulk Edit.
		}

		return $keep + alumniportal_story_stages();
	}

	return $statuses;
}
add_filter( 'quick_edit_statuses', 'alumniportal_approval_quick_edit_statuses', 10, 2 );

/**
 * Call the trash bulk action "Delete".
 *
 * Label only — the action key stays 'trash', so items still go to Trash and
 * stay restorable. Reviewers read the list as approve / reject / delete, and
 * core's "Move to Trash" was the odd word out.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function alumniportal_approval_bulk_actions( $actions ) {
	if ( isset( $actions['trash'] ) ) {
		$actions['trash'] = __( 'Delete', 'alumniportal' );
	}

	return $actions;
}

/**
 * Count bubble on each menu while submissions are waiting.
 *
 * @param array $menu The admin menu.
 * @return array
 */
function alumniportal_approval_menu_bubbles( $menu ) {
	foreach ( array_keys( alumniportal_approval_types() ) as $post_type ) {
		$pending = alumniportal_count_by_post_status( $post_type, 'pending' );

		if ( ! $pending ) {
			continue;
		}

		foreach ( $menu as $key => $item ) {
			if ( isset( $item[2] ) && "edit.php?post_type={$post_type}" === $item[2] ) {
				$menu[ $key ][0] .= sprintf(
					' <span class="update-plugins count-%1$d"><span class="plugin-count">%1$d</span></span>',
					$pending
				);
				break;
			}
		}
	}

	return $menu;
}
add_filter( 'add_menu_classes', 'alumniportal_approval_menu_bubbles' );

/* -------------------------------------------------------------------------
 * Approve / reject.
 * ---------------------------------------------------------------------- */

/**
 * Build a nonce-protected approve / reject URL.
 *
 * @param int    $post_id Item.
 * @param string $action  approve|reject.
 * @return string
 */
function alumniportal_approval_action_url( $post_id, $action, $stage = '' ) {
	$args = array(
		'ap_action' => $action,
		'item'      => $post_id,
	);

	if ( $stage ) {
		$args['ap_stage'] = $stage;
	}

	// The stage is part of the nonce, so a link to one stage cannot be edited
	// into a link to another.
	return wp_nonce_url(
		add_query_arg( $args ),
		'alumniportal_item_' . $action . $stage . '_' . $post_id
	);
}

/**
 * Handle the action before any output, so we can redirect cleanly.
 *
 * Works from the list screen and the detail screen alike, and returns the user
 * to whichever one they clicked from.
 */
function alumniportal_handle_approval_item_action() {
	if ( ! isset( $_GET['ap_action'], $_GET['item'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$action  = sanitize_key( wp_unslash( $_GET['ap_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$post_id = absint( wp_unslash( $_GET['item'] ) );            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$stage   = isset( $_GET['ap_stage'] ) ? sanitize_key( wp_unslash( $_GET['ap_stage'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$post_type = $post_id ? get_post_type( $post_id ) : '';
	$labels    = $post_type ? alumniportal_approval_labels( $post_type ) : null;

	if ( ! $labels ) {
		return;
	}

	// Capability first, then nonce — both must hold before anything changes.
	if ( ! current_user_can( 'publish_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'alumniportal' ) );
	}

	check_admin_referer( 'alumniportal_item_' . $action . $stage . '_' . $post_id );

	if ( 'stage' === $action ) {
		// Only the story pipeline moves by stage, and only to a stage it defines —
		// so a hand-typed status can never be written to a post.
		if ( ! alumniportal_uses_story_stages( $post_type ) || ! alumniportal_is_story_stage( $stage ) ) {
			return;
		}

		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => $stage,
			)
		);

		// Rejecting from the dropdown must still tell the author, exactly as the
		// Reject button does.
		if ( 'rejected' === $stage ) {
			alumniportal_email_submission_rejected( $post_id );
		}

		$notice = 'stage-' . $stage;
	} elseif ( 'approve' === $action ) {
		// transition_post_status fires, which emails an alumni author that they are live.
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'publish',
			)
		);
		$notice = 'approved';
	} elseif ( 'reject' === $action ) {
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'rejected',
			)
		);
		alumniportal_email_submission_rejected( $post_id );
		$notice = 'rejected';
	} else {
		return;
	}

	// Always return to the post-type list after acting, so approving/rejecting from
	// the View detail screen lands back on the Alumni Stories / Events list.
	$list = add_query_arg( 'post_type', get_post_type( $post_id ), admin_url( 'edit.php' ) );

	wp_safe_redirect( add_query_arg( 'ap_notice', $notice, $list ) );
	exit;
}
add_action( 'admin_init', 'alumniportal_handle_approval_item_action' );

/**
 * Tell an alumni author their submission was turned down.
 *
 * Nothing is sent when the author is staff — an administrator does not need an
 * email telling them they rejected their own event.
 *
 * @param int $post_id Item.
 */
function alumniportal_email_submission_rejected( $post_id ) {
	$post = get_post( $post_id );

	if ( ! $post ) {
		return;
	}

	$author = get_userdata( $post->post_author );

	if ( ! $author || ! in_array( 'alumni', (array) $author->roles, true ) ) {
		return;
	}

	$labels = alumniportal_approval_labels( $post->post_type );

	$heading = function_exists( 'msc_alumni_email_heading' )
		? msc_alumni_email_heading( sprintf( /* translators: %s: Story or Event. */ __( 'About your %s', 'alumniportal' ), $labels['singular'] ) )
		: '';

	$body = $heading . sprintf(
		'<p>Hi %1$s,</p>
		<p>Thank you for submitting <strong>%2$s</strong> to the MSC alumni network.</p>
		<p>After review, we are not able to publish it as it stands. You are welcome to revise it and submit again.</p>',
		esc_html( $author->first_name ? $author->first_name : $author->display_name ),
		esc_html( $post->post_title )
	);

	alumniportal_mail(
		$author->user_email,
		sprintf(
			/* translators: %s: story or event. */
			__( 'About your alumni %s', 'alumniportal' ),
			$labels['lower']
		),
		$body
	);
}

/**
 * Back-compat alias — the stories module still calls this name.
 *
 * @param int $story_id Story.
 */
function alumniportal_email_story_rejected( $story_id ) {
	alumniportal_email_submission_rejected( $story_id );
}

/* -------------------------------------------------------------------------
 * Status + Actions columns on the list screens.
 * ---------------------------------------------------------------------- */

/**
 * Add the columns.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function alumniportal_approval_columns( $columns ) {
	// Drop ours in before the date column so the buttons are not pushed to the edge.
	$date = isset( $columns['date'] ) ? $columns['date'] : null;
	unset( $columns['date'] );

	$columns['ap_status']  = __( 'Status', 'alumniportal' );
	$columns['ap_actions'] = __( 'Actions', 'alumniportal' );

	if ( $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}

/**
 * The colour a status is drawn in.
 *
 * @param string $status Post status.
 * @return string
 */
function alumniportal_status_color( $status, $post_type = '' ) {
	if ( alumniportal_uses_story_stages( $post_type ) ) {
		$stage_colors = alumniportal_story_stage_colors();

		if ( isset( $stage_colors[ $status ] ) ) {
			return $stage_colors[ $status ];
		}
	}

	$colors = array(
		'pending'  => '#b26b00',
		'publish'  => '#1a7f37',
		'rejected' => '#b32d2e',
	);

	return isset( $colors[ $status ] ) ? $colors[ $status ] : '#666';
}

/**
 * The label a status is shown as.
 *
 * Stories run the staged pipeline, where Approved and Published are two
 * different things. Events still treat publishing as the approval, so there
 * 'publish' keeps reading "Approved".
 *
 * @param string $status    Post status.
 * @param string $post_type Post type the status belongs to.
 * @return string
 */
function alumniportal_status_label( $status, $post_type = '' ) {
	if ( alumniportal_uses_story_stages( $post_type ) ) {
		$stages = alumniportal_story_stages();

		if ( isset( $stages[ $status ] ) ) {
			return $stages[ $status ];
		}
	}

	if ( 'publish' === $status ) {
		return __( 'Approved', 'alumniportal' );
	}

	return ucfirst( str_replace( '_', ' ', $status ) );
}

/**
 * Fill the columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Item.
 */
function alumniportal_approval_column_content( $column, $post_id ) {
	$status    = get_post_status( $post_id );
	$post_type = get_post_type( $post_id );

	if ( 'ap_status' === $column ) {
		printf(
			'<strong style="color:%s;">%s</strong>',
			esc_attr( alumniportal_status_color( $status, $post_type ) ),
			esc_html( alumniportal_status_label( $status, $post_type ) )
		);

		return;
	}

	if ( 'ap_actions' !== $column || ! current_user_can( 'publish_posts' ) ) {
		return;
	}

	printf(
		'<a class="button" href="%s">%s</a> ',
		esc_url( alumniportal_approval_view_url( $post_id ) ),
		esc_html__( 'View', 'alumniportal' )
	);

	// Stories run a five-stage pipeline, so the reviewer picks the stage rather
	// than pressing one of five buttons.
	if ( alumniportal_uses_story_stages( $post_type ) ) {
		alumniportal_render_story_stage_picker( $post_id, $status );
	} elseif ( 'publish' !== $status ) {
		// Events keep the single Approve button. The button that would do nothing
		// is simply not drawn.
		printf(
			'<a class="button button-primary" href="%s">%s</a> ',
			esc_url( alumniportal_approval_action_url( $post_id, 'approve' ) ),
			esc_html__( 'Approve', 'alumniportal' )
		);
	}

	if ( 'rejected' !== $status ) {
		printf(
			'<a class="button" href="%s" onclick="return confirm(\'%s\');">%s</a>',
			esc_url( alumniportal_approval_action_url( $post_id, 'reject' ) ),
			esc_js( __( 'Reject this submission? An alumni author will be emailed.', 'alumniportal' ) ),
			esc_html__( 'Reject', 'alumniportal' )
		);
	}
}

/**
 * The stage dropdown shown against a story.
 *
 * Each option carries its own nonce-protected URL, so choosing one moves the
 * story there. The stage the story is on now is the selected option and goes
 * nowhere — and a rejected story gets a selected "Rejected" entry of its own,
 * so the box never sits on a stage the story is not actually at.
 *
 * @param int    $post_id Story.
 * @param string $status  Current status.
 */
function alumniportal_render_story_stage_picker( $post_id, $status ) {
	$stages = alumniportal_story_stages();
	unset( $stages['rejected'] ); // Rejecting stays its own button, with its confirm.

	$out = '<select class="ap-stage-picker" onchange="if(this.value){window.location.href=this.value;}" aria-label="'
		. esc_attr__( 'Move this story to another stage', 'alumniportal' ) . '">';

	if ( 'rejected' === $status ) {
		$out .= '<option value="" selected>' . esc_html__( 'Rejected', 'alumniportal' ) . '</option>';
	}

	foreach ( $stages as $slug => $label ) {
		$is_current = ( $slug === $status );

		$out .= sprintf(
			'<option value="%s"%s>%s</option>',
			$is_current ? '' : esc_url( alumniportal_approval_action_url( $post_id, 'stage', $slug ) ),
			selected( $is_current, true, false ),
			esc_html( $label )
		);
	}

	$out .= '</select> ';

	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped above.
}

/**
 * Status filters above the list.
 *
 * WordPress hides a status link once its count reaches zero, so "Pending"
 * disappears exactly when you most want to click it and confirm the queue is
 * empty. We always show all three, and relabel Published as Approved so the
 * filters read the same as the buttons.
 *
 * @param array $views Existing status links.
 * @return array
 */
function alumniportal_approval_views( $views ) {
	$screen = get_current_screen();

	if ( ! $screen || ! alumniportal_approval_labels( $screen->post_type ) ) {
		return $views;
	}

	$post_type = $screen->post_type;
	$current   = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// Stories get a tab per pipeline stage; events keep the original three.
	$statuses = alumniportal_uses_story_stages( $post_type )
		? alumniportal_story_stages()
		: array(
			'pending'  => __( 'Pending', 'alumniportal' ),
			'publish'  => __( 'Approved', 'alumniportal' ),
			'rejected' => __( 'Rejected', 'alumniportal' ),
		);

	// Keep "All" as WordPress built it, then replace the rest.
	$rebuilt = array();

	if ( isset( $views['all'] ) ) {
		$rebuilt['all'] = $views['all'];
	}

	foreach ( $statuses as $slug => $label ) {
		$url = add_query_arg(
			array(
				'post_type'   => $post_type,
				'post_status' => $slug,
			),
			admin_url( 'edit.php' )
		);

		$rebuilt[ $slug ] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
			esc_url( $url ),
			$slug === $current ? ' class="current" aria-current="page"' : '',
			esc_html( $label ),
			alumniportal_count_by_post_status( $post_type, $slug )
		);
	}

	return $rebuilt;
}

/**
 * Confirm the action, on whichever list we returned to.
 */
function alumniportal_approval_admin_notice() {
	$screen = get_current_screen();

	if ( ! $screen || ! alumniportal_approval_labels( $screen->post_type ) ) {
		return;
	}

	$notice = isset( $_GET['ap_notice'] ) ? sanitize_key( wp_unslash( $_GET['ap_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// A story that was moved along the pipeline: name the stage it landed on.
	if ( 0 === strpos( $notice, 'stage_' ) || 0 === strpos( $notice, 'stage-' ) ) {
		$stage  = substr( $notice, 6 );
		$stages = alumniportal_story_stages();

		if ( isset( $stages[ $stage ] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: stage name, e.g. Shortlisted. */
						__( 'Story moved to %s.', 'alumniportal' ),
						$stages[ $stage ]
					)
				)
			);
		}

		return;
	}

	if ( 'approved' === $notice ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Published. It now appears on the landing page.', 'alumniportal' ) . '</p></div>';
	} elseif ( 'rejected' === $notice ) {
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Rejected. It stays off the landing page.', 'alumniportal' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'alumniportal_approval_admin_notice' );

/* -------------------------------------------------------------------------
 * The View screen: a read-only detail page for one submission.
 * ---------------------------------------------------------------------- */

/**
 * Register a hidden detail page under each reviewed post type.
 *
 * Reached from the View button, not from the sidebar, so it is registered (to get
 * a callback and a capability check) and then removed from the menu.
 */
function alumniportal_approval_view_pages() {
	foreach ( array_keys( alumniportal_approval_types() ) as $post_type ) {
		$slug = 'ap-view-' . $post_type;

		add_submenu_page(
			"edit.php?post_type={$post_type}",
			__( 'View submission', 'alumniportal' ),
			__( 'View submission', 'alumniportal' ),
			'publish_posts',
			$slug,
			'alumniportal_render_approval_view'
		);

		remove_submenu_page( "edit.php?post_type={$post_type}", $slug );
	}
}
add_action( 'admin_menu', 'alumniportal_approval_view_pages' );

/**
 * URL of the detail page for an item.
 *
 * @param int $post_id Item.
 * @return string
 */
function alumniportal_approval_view_url( $post_id ) {
	$post_type = get_post_type( $post_id );

	return add_query_arg(
		array(
			'post_type' => $post_type,
			'page'      => 'ap-view-' . $post_type,
			'item'      => $post_id,
		),
		admin_url( 'edit.php' )
	);
}

/**
 * Print one row of a detail table.
 *
 * @param string $label   Field label.
 * @param string $value   Field value; an em dash is shown when empty.
 * @param bool   $is_link Render the value as a link.
 */
function alumniportal_detail_row( $label, $value, $is_link = false ) {
	echo '<tr><th scope="row" style="width:220px;text-align:left;padding:12px 16px;">' . esc_html( $label ) . '</th><td style="padding:12px 16px;">';

	if ( ! $value ) {
		echo '—';
	} elseif ( $is_link ) {
		printf( '<a href="%1$s" target="_blank" rel="noopener noreferrer">%1$s</a>', esc_url( $value ) );
	} else {
		echo esc_html( $value );
	}

	echo '</td></tr>';
}

/**
 * The detail screen, for a story or an event.
 */
function alumniportal_render_approval_view() {
	if ( ! current_user_can( 'publish_posts' ) ) {
		wp_die( esc_html__( 'You are not allowed to view this page.', 'alumniportal' ) );
	}

	$post_id = isset( $_GET['item'] ) ? absint( wp_unslash( $_GET['item'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$post    = $post_id ? get_post( $post_id ) : null;
	$labels  = $post ? alumniportal_approval_labels( $post->post_type ) : null;

	if ( ! $post || ! $labels ) {
		wp_die( esc_html__( 'Submission not found.', 'alumniportal' ) );
	}

	$status = $post->post_status;
	$author = get_userdata( $post->post_author );
	$is_story = 'alumni_story' === $post->post_type;

	$image = $is_story ? get_field( 'story_photo', $post->ID ) : get_field( 'event_image', $post->ID );
	$back  = add_query_arg( 'post_type', $post->post_type, admin_url( 'edit.php' ) );
	?>
	<div class="wrap">
		<p>
			<a class="button" href="<?php echo esc_url( $back ); ?>">
				&larr;
				<?php
				printf(
					/* translators: %s: "all stories" or "all events". */
					esc_html__( 'Back to %s', 'alumniportal' ),
					esc_html( $labels['list'] )
				);
				?>
			</a>
		</p>

		<h1><?php echo esc_html( $post->post_title ); ?></h1>

		<p>
			<strong><?php esc_html_e( 'Status:', 'alumniportal' ); ?></strong>
			<strong style="color:<?php echo esc_attr( alumniportal_status_color( $status ) ); ?>;">
				<?php echo esc_html( alumniportal_status_label( $status ) ); ?>
			</strong>
		</p>

		<p>
			<?php if ( 'publish' !== $status ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( alumniportal_approval_action_url( $post->ID, 'approve' ) ); ?>"><?php esc_html_e( 'Approve', 'alumniportal' ); ?></a>
			<?php endif; ?>

			<?php if ( 'rejected' !== $status ) : ?>
				<a class="button" href="<?php echo esc_url( alumniportal_approval_action_url( $post->ID, 'reject' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Reject this submission? An alumni author will be emailed.', 'alumniportal' ) ); ?>');"><?php esc_html_e( 'Reject', 'alumniportal' ); ?></a>
			<?php endif; ?>

			<a class="button" href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Edit', 'alumniportal' ); ?></a>
		</p>

		<?php if ( $image ) : ?>
			<p>
				<img src="<?php echo esc_url( $image['url'] ); ?>" alt="" style="max-width:220px;height:auto;border-radius:8px;">
			</p>
		<?php endif; ?>

		<h2><?php echo esc_html( $labels['singular'] ); ?></h2>
		<table class="widefat striped" style="max-width:820px;margin-bottom:28px;">
			<tbody>
				<?php
				alumniportal_detail_row( __( 'Title', 'alumniportal' ), $post->post_title );

				if ( $is_story ) {
					$link = get_field( 'story_link', $post->ID );

					alumniportal_detail_row( __( 'Role / designation', 'alumniportal' ), get_field( 'story_meta', $post->ID ) );
					alumniportal_detail_row( __( 'Summary', 'alumniportal' ), get_field( 'story_text', $post->ID ) );
					alumniportal_detail_row( __( 'Link', 'alumniportal' ), ! empty( $link['url'] ) ? $link['url'] : '', true );
				} else {
					$button = get_field( 'event_button', $post->ID );

					alumniportal_detail_row( __( 'Badge', 'alumniportal' ), get_field( 'event_badge', $post->ID ) );
					alumniportal_detail_row( __( 'Description', 'alumniportal' ), get_field( 'event_text', $post->ID ) );
					alumniportal_detail_row( __( 'Date', 'alumniportal' ), get_field( 'event_date', $post->ID ) );
					alumniportal_detail_row( __( 'Time', 'alumniportal' ), get_field( 'event_time', $post->ID ) );
					alumniportal_detail_row( __( 'Location', 'alumniportal' ), get_field( 'event_location', $post->ID ) );
					alumniportal_detail_row( __( 'Registration link', 'alumniportal' ), ! empty( $button['url'] ) ? $button['url'] : '', true );
				}

				alumniportal_detail_row( __( 'Submitted', 'alumniportal' ), mysql2date( 'j M Y, H:i', $post->post_date ) );
				?>
			</tbody>
		</table>

		<h2><?php esc_html_e( 'Author', 'alumniportal' ); ?></h2>
		<table class="widefat striped" style="max-width:820px;">
			<tbody>
				<?php
				alumniportal_detail_row( __( 'Name', 'alumniportal' ), $author ? $author->display_name : '' );
				alumniportal_detail_row( __( 'Email', 'alumniportal' ), $author ? $author->user_email : '' );
				alumniportal_detail_row( __( 'Mobile', 'alumniportal' ), $author ? get_user_meta( $author->ID, 'mobile', true ) : '' );
				alumniportal_detail_row( __( 'LinkedIn', 'alumniportal' ), $author ? get_user_meta( $author->ID, 'linkedin', true ) : '', true );
				alumniportal_detail_row( __( 'Account status', 'alumniportal' ), $author ? ucfirst( alumniportal_approval_status( $author ) ) : '' );
				?>
			</tbody>
		</table>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * A widget on the main WordPress Dashboard.
 * ---------------------------------------------------------------------- */

/**
 * Register the widget.
 */
function alumniportal_add_dashboard_widget() {
	if ( ! current_user_can( 'publish_posts' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'alumniportal_pending',
		__( 'Alumni Portal — Awaiting your review', 'alumniportal' ),
		'alumniportal_render_dashboard_widget'
	);
}
add_action( 'wp_dashboard_setup', 'alumniportal_add_dashboard_widget' );

/**
 * Everything waiting for a decision, in one place.
 */
function alumniportal_render_dashboard_widget() {
	$rows = array();

	// Pending alumni registrations.
	// $pending_users = alumniportal_count_by_status( ALUMNIPORTAL_PENDING );

	global $wpdb;
		$table = $wpdb->prefix . 'msc_alumni_profiles';

		$pending_users = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE approval_status = 'pending'"
		);

	if ( $pending_users ) {
		$rows[] = array(
			'label' => _n( 'alumni registration', 'alumni registrations', $pending_users, 'alumniportal' ),
			'count' => $pending_users,
			'url'   => admin_url( 'users.php?page=alumni-approvals&status=pending' ),
		);
	}

	// Pending stories and events.
	foreach ( alumniportal_approval_types() as $post_type => $labels ) {
		$count = alumniportal_count_by_post_status( $post_type, 'pending' );

		if ( ! $count ) {
			continue;
		}

		$rows[] = array(
			'label'  => sprintf(
				/* translators: %s: story or event. */
				_n( '%s submission', '%s submissions', $count, 'alumniportal' ),
				$labels['lower']
			),
			'count' => $count,
			'url'   => add_query_arg(
				array(
					'post_type'   => $post_type,
					'post_status' => 'pending',
				),
				admin_url( 'edit.php' )
			),
		);
	}

	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'Nothing is waiting for review. ', 'alumniportal' ) . '</p>';
		return;
	}

	echo '<ul style="margin:0;">';

	foreach ( $rows as $row ) {
		printf(
			'<li style="margin:0 0 10px;"><a href="%1$s"><strong style="color:#b26b00;font-size:16px;">%2$d</strong> %3$s</a> <span class="description">%4$s</span></li>',
			esc_url( $row['url'] ),
			(int) $row['count'],
			esc_html( $row['label'] ),
			esc_html__( 'pending', 'alumniportal' )
		);
	}

	echo '</ul>';
}
