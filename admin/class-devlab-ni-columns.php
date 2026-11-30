<?php
/**
 * "Noindex" column in the post, page and media lists.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows which items are marked as noindex, right in the lists.
 *
 * The column is registered on 'admin_init' (not only on the list screen) so
 * that the row WordPress sends back after a Quick Edit has the same cells as
 * the rest of the table. Reading the flag costs no extra query: the list
 * query has already loaded the post meta of every row.
 */
class DevLab_NI_Columns {

	/**
	 * Column ID.
	 */
	const COLUMN = 'devlab_ni';

	/**
	 * Registers the hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Hooks the column into the list of every supported post type, unless the
	 * setting turns it off.
	 *
	 * @return void
	 */
	public function register() {
		$settings = DevLab_NI_Settings::get();

		if ( empty( $settings['show_column'] ) ) {
			return;
		}

		foreach ( DevLab_NI_Post_Types::get() as $post_type ) {
			if ( 'attachment' === $post_type ) {
				// The media library list uses its own hooks.
				add_filter( 'manage_media_columns', array( $this, 'add_column' ) );
				add_action( 'manage_media_custom_column', array( $this, 'render_cell' ), 10, 2 );
				continue;
			}

			add_filter( "manage_{$post_type}_posts_columns", array( $this, 'add_column' ) );
			add_action( "manage_{$post_type}_posts_custom_column", array( $this, 'render_cell' ), 10, 2 );
		}
	}

	/**
	 * Adds the column, just before the date column when there is one.
	 *
	 * @param array $columns Column ID => title.
	 * @return array
	 */
	public function add_column( $columns ) {
		if ( ! is_array( $columns ) || isset( $columns[ self::COLUMN ] ) ) {
			return $columns;
		}

		$label   = __( 'Noindex', 'devlab-noindex-toggle' );
		$updated = array();
		$added   = false;

		foreach ( $columns as $key => $title ) {
			if ( 'date' === $key ) {
				$updated[ self::COLUMN ] = $label;
				$added                   = true;
			}

			$updated[ $key ] = $title;
		}

		if ( ! $added ) {
			$updated[ self::COLUMN ] = $label;
		}

		return $updated;
	}

	/**
	 * Prints the cell of one row.
	 *
	 * @param string $column  Column ID being printed.
	 * @param int    $post_id Row's item ID.
	 * @return void
	 */
	public function render_cell( $column, $post_id ) {
		if ( self::COLUMN !== $column ) {
			return;
		}

		if ( DevLab_NI_Post_Types::is_marked( $post_id ) ) {
			echo '<span class="devlab-ni-badge"><span class="dashicons dashicons-hidden" aria-hidden="true"></span>'
				. esc_html__( 'Noindex', 'devlab-noindex-toggle' )
				. '</span>';

			// A hidden front page, posts page or menu link is worth a second look.
			foreach ( DevLab_NI_Safety::labels( $post_id ) as $label ) {
				echo '<span class="devlab-ni-flag"><span class="dashicons dashicons-warning" aria-hidden="true"></span>' . esc_html( $label ) . '</span>';
			}
			return;
		}

		echo '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">'
			. esc_html__( 'Not marked as noindex', 'devlab-noindex-toggle' )
			. '</span>';
	}
}
