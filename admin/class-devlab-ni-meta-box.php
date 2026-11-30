<?php
/**
 * The "hide from search engines" checkbox on the edit screen, and its saving.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Side meta box with one checkbox. It works in the block editor and in the
 * classic editor, because both submit meta boxes through the regular edit form.
 */
class DevLab_NI_Meta_Box {

	/**
	 * Nonce action prefix. The post ID is appended, so a nonce made for one
	 * item can never be used to change another.
	 */
	const NONCE_ACTION = 'devlab_ni_save_';

	/**
	 * Name of the hidden nonce field.
	 */
	const NONCE_FIELD = 'devlab_ni_nonce';

	/**
	 * Name of the checkbox.
	 */
	const FIELD = 'devlab_ni_noindex';

	/**
	 * Registers the hooks.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );

		// WordPress does not fire 'save_post' for media items: it fires
		// 'edit_attachment' instead.
		add_action( 'edit_attachment', array( $this, 'save_attachment' ) );
	}

	/**
	 * Adds the box to the edit screen of the supported post types.
	 *
	 * @param string $post_type Post type being edited.
	 * @return void
	 */
	public function add_box( $post_type ) {
		if ( ! DevLab_NI_Post_Types::is_supported( $post_type ) ) {
			return;
		}

		add_meta_box(
			'devlab-ni-box',
			__( 'Search engine visibility', 'devlab-noindex-toggle' ),
			array( $this, 'render' ),
			$post_type,
			'side',
			'default'
		);
	}

	/**
	 * Prints the box.
	 *
	 * @param WP_Post $post Item being edited.
	 * @return void
	 */
	public function render( $post ) {
		$devlab_ni_checked  = DevLab_NI_Post_Types::is_marked( $post->ID );
		$devlab_ni_warnings = DevLab_NI_Safety::messages( $post->ID );
		$devlab_ni_notes    = DevLab_NI_Compat::notes();

		// The nonce is tied to this item. No referer field: the edit form
		// already has one.
		wp_nonce_field( self::NONCE_ACTION . $post->ID, self::NONCE_FIELD, false );

		include DEVLAB_NI_DIR . 'admin/views/meta-box.php';
	}

	/**
	 * Saves the checkbox of a media item.
	 *
	 * @param int $post_id Attachment ID.
	 * @return void
	 */
	public function save_attachment( $post_id ) {
		$this->save( $post_id, get_post( $post_id ) );
	}

	/**
	 * Saves the checkbox.
	 *
	 * Only a real submit of this box changes anything: the request has to carry
	 * this item's nonce, so Quick Edit, bulk edit, REST saves, imports and
	 * WP-CLI leave the flag exactly as it was.
	 *
	 * @param int     $post_id Item ID.
	 * @param WP_Post $post    Item object.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION . $post_id ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! $post instanceof WP_Post || ! DevLab_NI_Post_Types::is_supported( $post->post_type ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$marked = isset( $_POST[ self::FIELD ] ) && '1' === sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );

		if ( $marked ) {
			update_post_meta( $post_id, DevLab_NI_Post_Types::META_KEY, '1' );
		} else {
			// An item that is not marked has no row at all.
			delete_post_meta( $post_id, DevLab_NI_Post_Types::META_KEY );
		}
	}
}
