<?php
/**
 * Which post types the plugin works on, and how the "noindex" flag is stored.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared rules for the noindex flag.
 *
 * The flag is ONE post meta row per marked item (value "1"). An item that is
 * not marked has no row at all, so a site that never ticks the box stores
 * nothing.
 */
class DevLab_NI_Post_Types {

	/**
	 * Post meta key. The leading underscore keeps it out of the "Custom
	 * Fields" box.
	 */
	const META_KEY = '_devlab_ni_noindex';

	/**
	 * Returns the post types that get the checkbox, the list column and the
	 * robots tag: public post types that have an editing screen.
	 *
	 * Must be called after the 'init' action, when post types are registered.
	 *
	 * @return string[] Post type slugs.
	 */
	public static function get() {
		$types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'names'
		);

		// Attachment pages can be switched off (WordPress 6.4+). Then their
		// URLs redirect to the file and there is no page to hide.
		if ( ! get_option( 'wp_attachment_pages_enabled', 1 ) ) {
			unset( $types['attachment'] );
		}

		/**
		 * Filters the post types the plugin works on.
		 *
		 * @param string[] $types Post type slugs.
		 */
		$types = apply_filters( 'devlab_ni_post_types', array_values( $types ) );

		if ( ! is_array( $types ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_unique( $types ),
				function ( $type ) {
					return is_string( $type ) && post_type_exists( $type );
				}
			)
		);
	}

	/**
	 * Whether the plugin works on a post type.
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public static function is_supported( $post_type ) {
		return is_string( $post_type ) && in_array( $post_type, self::get(), true );
	}

	/**
	 * Whether an item is marked as noindex.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_marked( $post_id ) {
		$post_id = absint( $post_id );

		if ( ! $post_id ) {
			return false;
		}

		$value = get_post_meta( $post_id, self::META_KEY, true );

		// The row can be written by other code, so it may hold anything: only a
		// scalar can be the flag (an array or object must never be cast).
		return is_scalar( $value ) && '1' === (string) $value;
	}
}
