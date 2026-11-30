<?php
/**
 * Prints the noindex robots directive on the public site.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds "noindex, follow" to the robots meta tag of the items that were ticked.
 *
 * The directive goes through the core 'wp_robots' filter, so it is merged into
 * the single robots tag WordPress already prints (next to
 * "max-image-preview:large") instead of adding a second tag. If something has
 * removed WordPress's own robots output, a plain meta tag is printed instead,
 * so a ticked item still gets the directive. With Rank Math active, the
 * directive goes into the tag Rank Math prints.
 *
 * A request that is not about a ticked item costs nothing extra: post meta of
 * the queried item is already in the cache that the main query fills.
 */
class DevLab_NI_Robots {

	/**
	 * Whether the 'wp_robots' filter added the directive in this request.
	 *
	 * @var bool
	 */
	private $filtered = false;

	/**
	 * Registers the front-end hooks.
	 */
	public function __construct() {
		// Late priority: the user's explicit choice has the last word over
		// directives added by other code.
		add_filter( 'wp_robots', array( $this, 'filter_robots' ), 99 );

		// Rank Math removes every 'wp_robots' filter and prints its own robots
		// tag. Its own filter lets the directive land in that single tag.
		add_filter( 'rank_math/frontend/robots', array( $this, 'filter_rank_math_robots' ), 99 );

		// WordPress (and Rank Math) print their robots tag on 'wp_head' at
		// priority 1.
		add_action( 'wp_head', array( $this, 'print_fallback_tag' ), 2 );
	}

	/**
	 * Whether the page being displayed is an item that was ticked.
	 *
	 * Covers single posts, pages and other public post types, and the page
	 * chosen as "Posts page" in Settings > Reading.
	 *
	 * @return bool
	 */
	public function is_noindex_request() {
		// Conditional tags only answer once the main query has run (this also
		// keeps the login screen, which fires 'wp_robots', out of the way).
		if ( ! did_action( 'wp' ) ) {
			return false;
		}

		if ( ! is_singular() && ! ( is_home() && ! is_front_page() ) ) {
			return false;
		}

		$post_id = (int) get_queried_object_id();

		if ( ! DevLab_NI_Post_Types::is_marked( $post_id ) ) {
			return false;
		}

		return DevLab_NI_Post_Types::is_supported( get_post_type( $post_id ) );
	}

	/**
	 * Adds the directive to WordPress's robots tag.
	 *
	 * @param array $robots Directives collected so far (name => true|string).
	 * @return array
	 */
	public function filter_robots( $robots ) {
		if ( ! is_array( $robots ) || ! $this->is_noindex_request() ) {
			return $robots;
		}

		$this->filtered = true;

		// A directive of the opposite meaning (added by an SEO plugin) would
		// contradict the one the user chose here.
		unset( $robots['index'] );

		$robots['noindex'] = true;

		// Keep an existing "nofollow" (for example when the whole site is set to
		// discourage search engines) instead of contradicting it.
		if ( empty( $robots['nofollow'] ) ) {
			$robots['follow'] = true;
		}

		return $robots;
	}

	/**
	 * Adds the directive to the robots tag that Rank Math prints.
	 *
	 * Rank Math keeps its directives as name => value pairs, with "index" or
	 * "noindex" under the "index" key.
	 *
	 * @param array $robots Directives Rank Math is about to print.
	 * @return array
	 */
	public function filter_rank_math_robots( $robots ) {
		if ( ! is_array( $robots ) || ! $this->is_noindex_request() ) {
			return $robots;
		}

		$this->filtered = true;

		$robots['index'] = 'noindex';

		if ( ! isset( $robots['follow'] ) ) {
			$robots['follow'] = 'follow';
		}

		return $robots;
	}

	/**
	 * Prints a plain robots tag when the 'wp_robots' output did not happen.
	 *
	 * That is the case when another plugin or the theme has removed WordPress's
	 * own robots output; without this, a ticked item would silently stay
	 * indexable.
	 *
	 * @return void
	 */
	public function print_fallback_tag() {
		if ( $this->filtered || ! $this->is_noindex_request() ) {
			return;
		}

		echo '<meta name="robots" content="noindex,follow" />' . "\n";
	}
}
