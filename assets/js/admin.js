/**
 * DevLab Noindex Toggle: settings screen behaviour.
 *
 * Remembers that the one-time notice was dismissed. WordPress itself hides the
 * notice; this only saves the choice.
 *
 * @package DevLab_Noindex_Toggle
 */

( function () {
	'use strict';

	if ( 'undefined' === typeof devlabNi ) {
		return;
	}

	/**
	 * Saves the dismissal when the notice's X button is clicked.
	 *
	 * @param {Event} event Click event.
	 */
	function onClick( event ) {
		var button = event.target.closest ? event.target.closest( '.devlab-ni-notice .notice-dismiss' ) : null;

		if ( ! button ) {
			return;
		}

		var body = new URLSearchParams();
		body.append( 'action', 'devlab_ni_dismiss_notice' );
		body.append( 'nonce', devlabNi.nonce );

		fetch(
			devlabNi.ajaxUrl,
			{
				method: 'POST',
				credentials: 'same-origin',
				body: body
			}
		);
	}

	document.addEventListener( 'click', onClick );
}() );
