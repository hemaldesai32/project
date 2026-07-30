/**
 * Add/Edit Alumni (wp-admin) — profile photo via the WordPress media library.
 *
 * Stores the chosen attachment ID in a hidden input so reusing the same image
 * never uploads a duplicate. Save handler reads profile_photo_id.
 */
( function () {
	var picker = document.querySelector( '.msc-photo-picker' );
	if ( ! picker || typeof wp === 'undefined' || ! wp.media ) {
		return;
	}

	var input     = picker.querySelector( '.msc-photo-input' );
	var preview   = picker.querySelector( '.msc-photo-preview' );
	var selectBtn = picker.querySelector( '.msc-photo-select' );
	var removeBtn = picker.querySelector( '.msc-photo-remove' );
	var frame;

	selectBtn.addEventListener( 'click', function ( e ) {
		e.preventDefault();

		if ( frame ) {
			frame.open();
			return;
		}

		frame = wp.media( {
			title: 'Select or upload a profile photo',
			button: { text: 'Use this image' },
			library: { type: 'image' },
			multiple: false
		} );

		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var url = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;

			input.value = att.id;
			preview.src = url;
			preview.style.display = 'block';
			removeBtn.style.display = 'inline';
			selectBtn.textContent = 'Change image';
		} );

		frame.open();
	} );

	removeBtn.addEventListener( 'click', function ( e ) {
		e.preventDefault();
		input.value = '0';
		preview.removeAttribute( 'src' );
		preview.style.display = 'none';
		removeBtn.style.display = 'none';
		selectBtn.textContent = 'Select image';
	} );
} )();
