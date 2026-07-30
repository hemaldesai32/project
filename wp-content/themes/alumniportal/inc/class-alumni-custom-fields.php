<?php
/**
 * File: class-alumni-custom-fields.php
 * Add this file's require_once to functions.php, anywhere after
 * class-alumni-approval-admin.php (it hooks a submenu onto that page).
 *
 * Lets an administrator add/edit/delete/reorder custom fields for the public
 * Alumni Registration form (register.php) — no code changes needed to add a
 * new field. Field definitions are stored as a single WP option; the values
 * an alumni actually submits are stored as JSON in a new `custom_fields`
 * column on wp_msc_alumni_profiles (added automatically, see section 1).
 *
 * Supported field types: text, textarea, number, url, date, select, radio,
 * checkbox (a single yes/no checkbox — not a multi-checkbox group).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================
// 1. MAKE SURE THE STORAGE COLUMN EXISTS
// ============================================================

/**
 * Adds a `custom_fields` LONGTEXT column to wp_msc_alumni_profiles the first
 * time this file runs on a site that doesn't have it yet. Safe to run on
 * every admin page load — it only ALTERs the table once, then a flag skips it.
 */
function msc_custom_fields_maybe_add_column() {
	if ( 'v1' === get_option( 'msc_alumni_custom_fields_column_version' ) ) {
		return;
	}

	global $wpdb;
	$table  = $wpdb->prefix . 'msc_alumni_profiles';
	$column = $wpdb->get_results( $wpdb->prepare(
		"SHOW COLUMNS FROM {$table} LIKE %s",
		'custom_fields'
	) );

	if ( ! $column ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN custom_fields LONGTEXT NULL AFTER bio" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	update_option( 'msc_alumni_custom_fields_column_version', 'v1' );
}
add_action( 'admin_init', 'msc_custom_fields_maybe_add_column' );

// ============================================================
// 2. FIELD DEFINITION STORAGE (get / save)
// ============================================================

/**
 * All custom field definitions, sorted by their display order.
 *
 * @return array[] Each: array('key','label','type','options','required','order').
 */
function msc_get_custom_fields() {
	$fields = get_option( 'msc_alumni_custom_fields', array() );
	if ( ! is_array( $fields ) ) {
		$fields = array();
	}
	usort( $fields, function ( $a, $b ) {
		return ( $a['order'] ?? 0 ) <=> ( $b['order'] ?? 0 );
	} );
	return $fields;
}

/**
 * Types that need an "Options" list (one per line, in the admin form).
 */
function msc_custom_field_types_with_options() {
	return array( 'select', 'radio' );
}

/**
 * All supported field types, keyed by value -> admin-facing label.
 */
function msc_custom_field_type_choices() {
	return array(
		'text'     => 'Text (single line)',
		'textarea' => 'Textarea (multi-line)',
		'number'   => 'Number',
		'url'      => 'URL',
		'date'     => 'Date',
		'select'   => 'Dropdown (select one)',
		'radio'    => 'Radio buttons (select one)',
		'checkbox' => 'Checkbox (single yes/no)',
	);
}

// ============================================================
// 3. ADMIN PAGE — list, add, edit, delete, reorder
// ============================================================

add_action( 'admin_menu', 'msc_custom_fields_register_admin_page' );
function msc_custom_fields_register_admin_page() {
	add_submenu_page(
		'msc-alumni-approvals',
		'Registration Form Fields',
		'Form Fields',
		'manage_options',
		'msc-registration-fields',
		'msc_custom_fields_render_admin_page'
	);
}

function msc_custom_fields_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You do not have permission to access this page.' );
	}

	$fields    = msc_get_custom_fields();
	$edit_key  = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
	$editing   = null;
	if ( $edit_key ) {
		foreach ( $fields as $f ) {
			if ( $f['key'] === $edit_key ) {
				$editing = $f;
				break;
			}
		}
	}

	$type_choices    = msc_custom_field_type_choices();
	$types_with_opts = msc_custom_field_types_with_options();
	?>
	<div class="wrap">
		<h1>Registration Form Fields</h1>
		<p>These appear as an "Additional Information" section near the bottom of the public Alumni Registration form, after the built-in fields.</p>

		<?php if ( isset( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Field saved.</p></div>
		<?php elseif ( isset( $_GET['deleted'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Field deleted.</p></div>
		<?php endif; ?>

		<div style="display:flex; gap:32px; align-items:flex-start; margin-top:20px;">

			<div style="flex:1; min-width:0;">
				<h2 style="margin-top:0;"><?php echo $editing ? 'Edit Field' : 'Add New Field'; ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'msc_save_custom_field' ); ?>
					<input type="hidden" name="action" value="msc_save_custom_field">
					<?php if ( $editing ) : ?>
						<input type="hidden" name="original_key" value="<?php echo esc_attr( $editing['key'] ); ?>">
					<?php endif; ?>

					<table class="form-table">
						<tr>
							<th><label for="mcf-label">Field Label *</label></th>
							<td><input type="text" id="mcf-label" name="label" class="regular-text" required value="<?php echo esc_attr( $editing['label'] ?? '' ); ?>" placeholder="e.g. T-Shirt Size"></td>
						</tr>
						<tr>
							<th><label for="mcf-type">Field Type *</label></th>
							<td>
								<select id="mcf-type" name="type" required>
									<?php foreach ( $type_choices as $val => $label ) : ?>
										<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $editing['type'] ?? 'text', $val ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr id="mcf-options-row">
							<th><label for="mcf-options">Options</label></th>
							<td>
								<textarea id="mcf-options" name="options" rows="4" class="large-text" placeholder="One option per line, e.g.&#10;Small&#10;Medium&#10;Large"><?php echo esc_textarea( implode( "\n", $editing['options'] ?? array() ) ); ?></textarea>
								<p class="description">Only used for Dropdown and Radio buttons — one choice per line.</p>
							</td>
						</tr>
						<tr>
							<th><label for="mcf-required">Required?</label></th>
							<td><label><input type="checkbox" id="mcf-required" name="required" value="1" <?php checked( ! empty( $editing['required'] ) ); ?>> Alumni must fill this in to submit the form</label></td>
						</tr>
						<tr>
							<th><label for="mcf-order">Display Order</label></th>
							<td><input type="number" id="mcf-order" name="order" value="<?php echo esc_attr( $editing['order'] ?? ( count( $fields ) * 10 + 10 ) ); ?>" style="width:100px;">
								<p class="description">Lower numbers appear first.</p></td>
						</tr>
					</table>

					<?php submit_button( $editing ? 'Update Field' : 'Add Field' ); ?>
					<?php if ( $editing ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=msc-registration-fields' ) ); ?>" class="button">Cancel</a>
					<?php endif; ?>
				</form>
			</div>

			<div style="flex:1.4; min-width:0;">
				<h2 style="margin-top:0;">Existing Fields</h2>
				<?php if ( ! $fields ) : ?>
					<p>No custom fields yet — add one on the left.</p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th>Order</th>
								<th>Label</th>
								<th>Type</th>
								<th>Required</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $fields as $f ) : ?>
								<tr>
									<td><?php echo esc_html( $f['order'] ?? 0 ); ?></td>
									<td><?php echo esc_html( $f['label'] ); ?></td>
									<td><?php echo esc_html( $type_choices[ $f['type'] ] ?? $f['type'] ); ?></td>
									<td><?php echo ! empty( $f['required'] ) ? 'Yes' : 'No'; ?></td>
									<td>
										<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'msc-registration-fields', 'edit' => $f['key'] ), admin_url( 'admin.php' ) ) ); ?>">Edit</a>
										|
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=msc_delete_custom_field&key=' . rawurlencode( $f['key'] ) ), 'msc_delete_custom_field_' . $f['key'] ) ); ?>" class="msc-confirm-action" data-msc-title="Delete this field?" data-msc-text="Past submissions that already used it keep their data, but the field disappears from the form and from new/edited entries." data-msc-icon="warning" data-msc-confirm-text="Yes, delete" style="color:#d63638;">Delete</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

		</div>
	</div>

	<script>
	( function () {
		var typeSelect = document.getElementById( 'mcf-type' );
		var optionsRow = document.getElementById( 'mcf-options-row' );
		var typesWithOptions = <?php echo wp_json_encode( array_values( $types_with_opts ) ); ?>;

		function toggleOptionsRow() {
			optionsRow.style.display = typesWithOptions.indexOf( typeSelect.value ) !== -1 ? '' : 'none';
		}
		if ( typeSelect && optionsRow ) {
			typeSelect.addEventListener( 'change', toggleOptionsRow );
			toggleOptionsRow();
		}
	} )();
	</script>
	<?php
}

// ============================================================
// 4. SAVE / DELETE HANDLERS
// ============================================================

add_action( 'admin_post_msc_save_custom_field', 'msc_custom_fields_handle_save' );
function msc_custom_fields_handle_save() {
	if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'msc_save_custom_field' ) ) {
		wp_die( 'Security check failed.' );
	}

	$label = sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) );
	$type  = sanitize_key( wp_unslash( $_POST['type'] ?? 'text' ) );
	if ( ! array_key_exists( $type, msc_custom_field_type_choices() ) ) {
		$type = 'text';
	}

	$options = array();
	if ( in_array( $type, msc_custom_field_types_with_options(), true ) && ! empty( $_POST['options'] ) ) {
		$lines = preg_split( '/\r\n|\r|\n/', wp_unslash( $_POST['options'] ) );
		foreach ( $lines as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line ) {
				$options[] = $line;
			}
		}
	}

	$required = ! empty( $_POST['required'] );
	$order    = isset( $_POST['order'] ) ? (int) $_POST['order'] : 0;

	$fields       = msc_get_custom_fields();
	$original_key = isset( $_POST['original_key'] ) ? sanitize_key( wp_unslash( $_POST['original_key'] ) ) : '';

	if ( $original_key ) {
		// Editing an existing field — keep its key stable so past submissions
		// (and the field's identity) stay linked to it.
		foreach ( $fields as &$f ) {
			if ( $f['key'] === $original_key ) {
				$f['label']    = $label;
				$f['type']     = $type;
				$f['options']  = $options;
				$f['required'] = $required;
				$f['order']    = $order;
				break;
			}
		}
		unset( $f );
	} else {
		// New field — build a unique key from the label.
		$base_key = sanitize_key( $label );
		if ( '' === $base_key ) {
			$base_key = 'field';
		}
		$key      = $base_key;
		$existing = wp_list_pluck( $fields, 'key' );
		$i        = 2;
		while ( in_array( $key, $existing, true ) ) {
			$key = $base_key . '-' . $i;
			$i++;
		}

		$fields[] = array(
			'key'      => $key,
			'label'    => $label,
			'type'     => $type,
			'options'  => $options,
			'required' => $required,
			'order'    => $order,
		);
	}

	update_option( 'msc_alumni_custom_fields', $fields );

	wp_redirect( admin_url( 'admin.php?page=msc-registration-fields&saved=1' ) );
	exit;
}

add_action( 'admin_post_msc_delete_custom_field', 'msc_custom_fields_handle_delete' );
function msc_custom_fields_handle_delete() {
	$key = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';

	if ( ! current_user_can( 'manage_options' ) || ! $key
		|| ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'msc_delete_custom_field_' . $key ) ) {
		wp_die( 'Security check failed.' );
	}

	$fields = array_values( array_filter( msc_get_custom_fields(), function ( $f ) use ( $key ) {
		return $f['key'] !== $key;
	} ) );

	update_option( 'msc_alumni_custom_fields', $fields );

	wp_redirect( admin_url( 'admin.php?page=msc-registration-fields&deleted=1' ) );
	exit;
}

// ============================================================
// 5. FRONT-END HELPERS — used by register.php
// ============================================================

/**
 * Renders one custom field's HTML input, pre-filled with a previous value
 * (e.g. after a failed submit) if given.
 *
 * @param array  $field  A field definition from msc_get_custom_fields().
 * @param string $value  Previously submitted value, if any.
 */
function msc_render_custom_field( $field, $value = '' ) {
	$id       = 'mcf-' . esc_attr( $field['key'] );
	$name     = 'custom_field[' . esc_attr( $field['key'] ) . ']';
	$required = ! empty( $field['required'] );
	?>
	<div class="form-group">
		<label for="<?php echo $id; ?>" class="form-label"><?php echo esc_html( $field['label'] ); ?><?php if ( $required ) : ?><span class="required">*</span><?php endif; ?></label>
		<?php
		switch ( $field['type'] ) {
			case 'textarea':
				?>
				<textarea id="<?php echo $id; ?>" name="<?php echo $name; ?>" class="form-control" rows="4" <?php echo $required ? 'required' : ''; ?>><?php echo esc_textarea( $value ); ?></textarea>
				<?php
				break;

			case 'select':
				?>
				<div class="select-wrapper">
					<select id="<?php echo $id; ?>" name="<?php echo $name; ?>" class="form-select" <?php echo $required ? 'required' : ''; ?>>
						<option value="" disabled <?php selected( '', $value ); ?>>Select an option</option>
						<?php foreach ( $field['options'] as $opt ) : ?>
							<option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $value, $opt ); ?>><?php echo esc_html( $opt ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
				break;

			case 'radio':
				foreach ( $field['options'] as $i => $opt ) {
					$rid = $id . '-' . $i;
					?>
					<label style="display:inline-flex; align-items:center; gap:6px; margin-right:16px; font-weight:normal;">
						<input type="radio" id="<?php echo esc_attr( $rid ); ?>" name="<?php echo $name; ?>" value="<?php echo esc_attr( $opt ); ?>" <?php checked( $value, $opt ); ?> <?php echo $required ? 'required' : ''; ?>>
						<?php echo esc_html( $opt ); ?>
					</label>
					<?php
				}
				break;

			case 'checkbox':
				?>
				<label style="display:flex; align-items:center; gap:8px; font-weight:normal;">
					<input type="checkbox" id="<?php echo $id; ?>" name="<?php echo $name; ?>" value="1" <?php checked( $value, '1' ); ?>>
					Yes
				</label>
				<?php
				break;

			case 'number':
				?>
				<input type="number" id="<?php echo $id; ?>" name="<?php echo $name; ?>" class="form-control" value="<?php echo esc_attr( $value ); ?>" <?php echo $required ? 'required' : ''; ?>>
				<?php
				break;

			case 'url':
				?>
				<input type="url" id="<?php echo $id; ?>" name="<?php echo $name; ?>" class="form-control" value="<?php echo esc_attr( $value ); ?>" placeholder="https://..." <?php echo $required ? 'required' : ''; ?>>
				<?php
				break;

			case 'date':
				?>
				<input type="date" id="<?php echo $id; ?>" name="<?php echo $name; ?>" class="form-control" value="<?php echo esc_attr( $value ); ?>" <?php echo $required ? 'required' : ''; ?>>
				<?php
				break;

			default: // text
				?>
				<input type="text" id="<?php echo $id; ?>" name="<?php echo $name; ?>" class="form-control" value="<?php echo esc_attr( $value ); ?>" <?php echo $required ? 'required' : ''; ?>>
				<?php
				break;
		}
		?>
	</div>
	<?php
}

/**
 * Validates every custom field against $_POST['custom_field'] and returns a
 * ready-to-store array (key => sanitized value), plus fills $errors by
 * reference with key => message for anything required-but-missing.
 *
 * @param array $errors Reference — field key => error message.
 * @return array key => sanitized value.
 */
function msc_validate_and_collect_custom_fields( &$errors ) {
	$posted = isset( $_POST['custom_field'] ) && is_array( $_POST['custom_field'] ) ? wp_unslash( $_POST['custom_field'] ) : array();
	$data   = array();

	foreach ( msc_get_custom_fields() as $field ) {
		$key = $field['key'];
		$raw = isset( $posted[ $key ] ) ? $posted[ $key ] : '';

		if ( 'checkbox' === $field['type'] ) {
			$value = ! empty( $raw ) ? '1' : '';
		} elseif ( 'textarea' === $field['type'] ) {
			$value = sanitize_textarea_field( $raw );
		} elseif ( 'url' === $field['type'] ) {
			$value = esc_url_raw( $raw );
		} else {
			$value = sanitize_text_field( $raw );
		}

		if ( ! empty( $field['required'] ) && '' === trim( (string) $value ) ) {
			$errors[ 'custom_field_' . $key ] = $field['label'] . ' is required.';
		}

		$data[ $key ] = $value;
	}

	return $data;
}