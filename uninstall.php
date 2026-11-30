<?php
/**
 * Removes the plugin's own data when it is deleted from the Plugins screen.
 *
 * That includes the "hidden from search engines" flag of every item: once the
 * plugin is gone nothing prints the noindex tag any more, so the flags would
 * only be dead data. Posts, pages, media and every other setting are left
 * exactly as they are.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the option, the per-item flags and the per-user "notice dismissed"
 * flag of one site.
 *
 * @return void
 */
function devlab_ni_uninstall_site() {
	delete_option( 'devlab_ni_settings' );
	delete_post_meta_by_key( '_devlab_ni_noindex' );
	delete_metadata( 'user', 0, 'devlab_ni_notice_dismissed', '', true );
}

if ( is_multisite() ) {
	$devlab_ni_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $devlab_ni_site_ids as $devlab_ni_site_id ) {
		switch_to_blog( $devlab_ni_site_id );
		devlab_ni_uninstall_site();
		restore_current_blog();
	}
} else {
	devlab_ni_uninstall_site();
}
