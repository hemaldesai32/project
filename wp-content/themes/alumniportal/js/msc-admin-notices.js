/* msc-admin-notices.js
 * Plain vanilla JS — no jQuery, no libraries.
 * Handles: auto-dismiss success messages after 5s, manual close on click.
 */
document.addEventListener( 'DOMContentLoaded', function () {

	var notices = document.querySelectorAll( '.msc-notice' );

	notices.forEach( function ( notice ) {

		// Manual close button.
		var closeBtn = notice.querySelector( '.msc-notice-close' );
		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', function () {
				dismissNotice( notice );
			} );
		}

		// Auto-dismiss only success messages (errors stay until the user
		// closes them, so they don't miss what went wrong).
		if ( notice.classList.contains( 'msc-notice-success' ) ) {
			setTimeout( function () {
				dismissNotice( notice );
			}, 5000 );
		}
	} );

	function dismissNotice( notice ) {
		notice.classList.add( 'msc-notice-fading' );
		notice.addEventListener( 'transitionend', function () {
			notice.remove();
		}, { once: true } );
	}
} );