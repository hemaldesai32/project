/* msc-admin-confirm.js
 * Replaces plain browser confirm() popups with SweetAlert2 modals for
 * Approve / Reject / Delete actions on the Alumni Registrations admin page.
 * Depends on: sweetalert2 (enqueued as a dependency in PHP).
 */
document.addEventListener( 'DOMContentLoaded', function () {

	var links = document.querySelectorAll( '.msc-confirm-action' );

	links.forEach( function ( link ) {
		link.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			var href         = link.getAttribute( 'href' );
			var title        = link.dataset.mscTitle || 'Are you sure?';
			var text         = link.dataset.mscText || '';
			var icon         = link.dataset.mscIcon || 'question';
			var confirmText  = link.dataset.mscConfirmText || 'Yes, confirm';
			var confirmColor = link.dataset.mscConfirmColor || '#284181';

			Swal.fire( {
				title: title,
				text: text,
				icon: icon, // 'success' | 'error' | 'warning' | 'info' | 'question'
				showCancelButton: true,
				confirmButtonText: confirmText,
				cancelButtonText: 'Cancel',
				confirmButtonColor: confirmColor,
				cancelButtonColor: '#8c8f94',
				reverseButtons: true,
				focusCancel: true
			} ).then( function ( result ) {
				if ( result.isConfirmed ) {
					window.location.href = href;
				}
			} );
		} );
	} );
} );