<?php
/**
 * Notes about other plugins and settings that also control search visibility.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detects SEO plugins that already offer a per-page noindex control.
 *
 * Nothing here changes behaviour: the plugin only tells the user, who decides
 * which control to use. Detection runs when a screen is drawn, never at load
 * time, because this plugin can load before the SEO plugin does.
 */
class DevLab_NI_Compat {

	/**
	 * Returns the names of the active SEO plugins that have their own
	 * per-page robots setting.
	 *
	 * @return string[]
	 */
	public static function seo_plugins() {
		$found = array();

		// Only these two are recognised: they are the ones this plugin was
		// tested with. Detection looks at the constant each one defines.
		if ( defined( 'WPSEO_VERSION' ) ) {
			$found[] = 'Yoast SEO';
		}

		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$found[] = 'Rank Math';
		}

		return $found;
	}

	/**
	 * Whether WordPress is set to discourage search engines from indexing the
	 * whole site (Settings > Reading).
	 *
	 * @return bool
	 */
	public static function site_discourages_indexing() {
		return '0' === (string) get_option( 'blog_public', '1' );
	}

	/**
	 * Builds the plain-text notes to show next to the checkbox and on the
	 * settings screen.
	 *
	 * @return string[] Already translated, plain text (escape on output).
	 */
	public static function notes() {
		$notes = array();
		$names = self::seo_plugins();

		if ( $names ) {
			$notes[] = sprintf(
				/* translators: %s: names of the active SEO plugins, for example "Yoast SEO and Rank Math". */
				__( 'SEO plugin detected: %s. It has its own robots (noindex) setting for each page, so you can use either one. When this box is ticked, the page gets noindex even if the SEO plugin is set to index it.', 'devlab-noindex-toggle' ),
				wp_sprintf( '%l', $names )
			);
		}

		if ( self::site_discourages_indexing() ) {
			$notes[] = __( 'Settings > Reading is set to "Discourage search engines from indexing this site", so WordPress already asks search engines to skip every page of this site.', 'devlab-noindex-toggle' );
		}

		return $notes;
	}
}
