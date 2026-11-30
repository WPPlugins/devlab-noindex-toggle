<?php
/**
 * Safety checks: warns before an important page is hidden by mistake.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds out whether an item plays a special role on the site: the front page,
 * the posts page, or a link in a navigation menu.
 *
 * Hiding such an item from search engines is usually a mistake, so the box on
 * the edit screen, the list column and the settings screen point it out. The
 * plugin never changes anything on its own: it only shows the warning.
 *
 * Only the dashboard uses this class.
 */
class DevLab_NI_Safety {

	/**
	 * Item ID => names of the menus that link to it. Built once per request.
	 *
	 * @var array<int, string[]>|null
	 */
	private static $menu_map = null;

	/**
	 * The reasons an item deserves a warning.
	 *
	 * @param int $post_id Item ID.
	 * @return array {
	 *     @type bool     $front Whether it is the page shown as the front page.
	 *     @type bool     $posts Whether it is the page that lists the latest posts.
	 *     @type string[] $menus Names of the menus that link to it.
	 * }
	 */
	public static function reasons( $post_id ) {
		$post_id = absint( $post_id );
		$static  = 'page' === get_option( 'show_on_front' );
		$map     = self::menu_map();

		return array(
			'front' => $static && $post_id > 0 && absint( get_option( 'page_on_front' ) ) === $post_id,
			'posts' => $static && $post_id > 0 && absint( get_option( 'page_for_posts' ) ) === $post_id,
			'menus' => isset( $map[ $post_id ] ) ? $map[ $post_id ] : array(),
		);
	}

	/**
	 * Whether an item has at least one reason for a warning.
	 *
	 * @param int $post_id Item ID.
	 * @return bool
	 */
	public static function is_sensitive( $post_id ) {
		$reasons = self::reasons( $post_id );

		return $reasons['front'] || $reasons['posts'] || ! empty( $reasons['menus'] );
	}

	/**
	 * Plain-text warnings for an item, ready to be escaped and printed.
	 *
	 * @param int $post_id Item ID.
	 * @return string[]
	 */
	public static function messages( $post_id ) {
		$reasons  = self::reasons( $post_id );
		$messages = array();

		if ( $reasons['front'] ) {
			$messages[] = __( 'This page is your front page (Settings > Reading). If you hide it, search engines are asked to drop your home page from their results.', 'devlab-noindex-toggle' );
		}

		if ( $reasons['posts'] ) {
			$messages[] = __( 'This page is your posts page (Settings > Reading), the page that lists your latest posts.', 'devlab-noindex-toggle' );
		}

		if ( $reasons['menus'] ) {
			$messages[] = sprintf(
				/* translators: %s: names of navigation menus, for example "Main menu and Footer". */
				__( 'This item is linked in a menu: %s. Check that you really want search engines to skip it.', 'devlab-noindex-toggle' ),
				wp_sprintf( '%l', $reasons['menus'] )
			);
		}

		return $messages;
	}

	/**
	 * Short labels for the list column and the settings screen.
	 *
	 * @param int $post_id Item ID.
	 * @return string[]
	 */
	public static function labels( $post_id ) {
		$reasons = self::reasons( $post_id );
		$labels  = array();

		if ( $reasons['front'] ) {
			$labels[] = __( 'Front page', 'devlab-noindex-toggle' );
		}

		if ( $reasons['posts'] ) {
			$labels[] = __( 'Posts page', 'devlab-noindex-toggle' );
		}

		if ( $reasons['menus'] ) {
			$labels[] = __( 'In a menu', 'devlab-noindex-toggle' );
		}

		return $labels;
	}

	/**
	 * Builds the map of items linked in navigation menus.
	 *
	 * Two kinds of menu are read: classic menus (Appearance > Menus) and the
	 * menus of the Navigation block (Site Editor). Only direct links to an item
	 * count; a block that lists pages automatically (Page List) is not read.
	 *
	 * @return array<int, string[]>
	 */
	public static function menu_map() {
		if ( null !== self::$menu_map ) {
			return self::$menu_map;
		}

		$map = array();

		foreach ( wp_get_nav_menus() as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );

			if ( ! is_array( $items ) ) {
				continue;
			}

			foreach ( $items as $item ) {
				if ( isset( $item->type, $item->object_id ) && 'post_type' === $item->type ) {
					$map[ (int) $item->object_id ][] = $menu->name;
				}
			}
		}

		if ( post_type_exists( 'wp_navigation' ) ) {
			$navigations = get_posts(
				array(
					'post_type'              => 'wp_navigation',
					'post_status'            => 'publish',
					'numberposts'            => 100,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			foreach ( $navigations as $navigation ) {
				$name = '' !== trim( $navigation->post_title ) ? $navigation->post_title : __( 'Navigation', 'devlab-noindex-toggle' );

				foreach ( self::linked_ids( parse_blocks( $navigation->post_content ) ) as $id ) {
					$map[ $id ][] = $name;
				}
			}
		}

		foreach ( $map as $id => $names ) {
			$map[ $id ] = array_values( array_unique( $names ) );
		}

		self::$menu_map = $map;

		return $map;
	}

	/**
	 * Collects the item IDs that Navigation link blocks point to.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return int[]
	 */
	private static function linked_ids( $blocks ) {
		$ids = array();

		foreach ( $blocks as $block ) {
			$name  = isset( $block['blockName'] ) ? $block['blockName'] : '';
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();

			if ( in_array( $name, array( 'core/navigation-link', 'core/navigation-submenu' ), true )
				&& isset( $attrs['id'] ) && is_numeric( $attrs['id'] )
				&& ( ! isset( $attrs['kind'] ) || 'post-type' === $attrs['kind'] ) ) {
				$ids[] = (int) $attrs['id'];
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$ids = array_merge( $ids, self::linked_ids( $block['innerBlocks'] ) );
			}
		}

		return $ids;
	}
}
