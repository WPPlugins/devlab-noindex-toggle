<?php
/**
 * Admin screen, menu, assets and the single dismissible notice.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything that lives in the dashboard apart from the checkbox and the
 * list column.
 */
class DevLab_NI_Admin {

	/**
	 * Slug of the settings screen.
	 */
	const PAGE_SLUG = 'devlab-noindex-toggle';

	/**
	 * User meta that remembers the notice was dismissed.
	 */
	const NOTICE_META = 'devlab_ni_notice_dismissed';

	/**
	 * Nonce action for the dismiss request.
	 */
	const NOTICE_NONCE = 'devlab_ni_dismiss_notice';

	/**
	 * Hook suffixes of the screens that show the settings page.
	 *
	 * @var string[]
	 */
	private $screen_ids = array();

	/**
	 * Whether this plugin created the shared "DevLab" top-level menu.
	 *
	 * @var bool
	 */
	private $owns_parent_menu = false;

	/**
	 * Registers the admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_menu', array( $this, 'cleanup_parent_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
		add_action( 'wp_ajax_devlab_ni_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DEVLAB_NI_FILE ), array( $this, 'add_action_link' ) );
	}

	/**
	 * Adds the settings screen under the shared "DevLab" top-level menu,
	 * creating that menu when no other DevLab plugin has done it yet.
	 *
	 * @return void
	 */
	public function register_menu() {
		if ( ! $this->devlab_menu_exists() ) {
			$top = add_menu_page(
				__( 'DevLab', 'devlab-noindex-toggle' ),
				__( 'DevLab', 'devlab-noindex-toggle' ),
				'manage_options',
				'devlab',
				array( $this, 'render_page' ),
				'dashicons-shield-alt',
				80
			);

			$this->owns_parent_menu = true;
			$this->screen_ids[]     = (string) $top;
		}

		$this->screen_ids[] = (string) add_submenu_page(
			'devlab',
			__( 'Noindex Toggle', 'devlab-noindex-toggle' ),
			__( 'Noindex Toggle', 'devlab-noindex-toggle' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Removes the duplicate "DevLab" sub-item that WordPress adds to a new
	 * top-level menu. Runs after the sub-item exists, and only when this
	 * plugin created the menu.
	 *
	 * @return void
	 */
	public function cleanup_parent_menu() {
		if ( $this->owns_parent_menu ) {
			remove_submenu_page( 'devlab', 'devlab' );
		}
	}

	/**
	 * Whether another DevLab plugin already registered the top-level menu.
	 *
	 * @return bool
	 */
	private function devlab_menu_exists() {
		global $menu;

		if ( ! is_array( $menu ) ) {
			return false;
		}

		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && 'devlab' === $item[2] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the screen being displayed shows this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return bool
	 */
	private function is_plugin_screen( $hook_suffix ) {
		return '' !== $hook_suffix && in_array( $hook_suffix, $this->screen_ids, true );
	}

	/**
	 * Whether the one-time notice should be shown to the current user.
	 *
	 * @return bool
	 */
	private function notice_is_visible() {
		return current_user_can( 'manage_options' )
			&& ! get_user_meta( get_current_user_id(), self::NOTICE_META, true );
	}

	/**
	 * Adds a "Settings" link to this plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function add_action_link( $links ) {
		$url = add_query_arg( 'page', self::PAGE_SLUG, admin_url( 'admin.php' ) );

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'devlab-noindex-toggle' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Loads the CSS and JS only where they are used: the settings screen, the
	 * edit screen of a supported item (the box), and the lists (the column).
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( $this->is_plugin_screen( $hook_suffix ) ) {
			$this->enqueue_settings_assets();
			return;
		}

		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'edit.php', 'upload.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen ) {
			return;
		}

		if ( 'post.php' === $hook_suffix || 'post-new.php' === $hook_suffix ) {
			$needed = DevLab_NI_Post_Types::is_supported( $screen->post_type );
		} else {
			$settings  = DevLab_NI_Settings::get();
			$post_type = 'upload.php' === $hook_suffix ? 'attachment' : $screen->post_type;
			$needed    = ! empty( $settings['show_column'] ) && DevLab_NI_Post_Types::is_supported( $post_type );
		}

		if ( $needed ) {
			wp_enqueue_style(
				'devlab-ni-edit',
				DEVLAB_NI_URL . 'assets/css/edit.css',
				array(),
				DEVLAB_NI_VERSION
			);
		}
	}

	/**
	 * Loads the settings screen's CSS and JS.
	 *
	 * @return void
	 */
	private function enqueue_settings_assets() {
		wp_enqueue_style(
			'devlab-ni-admin',
			DEVLAB_NI_URL . 'assets/css/admin.css',
			array(),
			DEVLAB_NI_VERSION
		);

		wp_enqueue_script(
			'devlab-ni-admin',
			DEVLAB_NI_URL . 'assets/js/admin.js',
			array(),
			DEVLAB_NI_VERSION,
			true
		);

		if ( $this->notice_is_visible() ) {
			wp_localize_script(
				'devlab-ni-admin',
				'devlabNi',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NOTICE_NONCE ),
				)
			);
		}
	}

	/**
	 * Builds a DevLab Store link with the campaign parameters.
	 *
	 * @param string $content Identifies which link was clicked (utm_content).
	 * @return string Unescaped URL; escape with esc_url() on output.
	 */
	public function utm_url( $content ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wporg',
				'utm_medium'   => 'plugin',
				'utm_campaign' => DEVLAB_NI_SLUG,
				'utm_content'  => $content,
			),
			'https://devlab.ia.br/store/'
		);
	}

	/**
	 * Prints the single, dismissible notice. It is a short thank-you with a link
	 * to the author's site, and it is limited to this plugin's own screen.
	 *
	 * @return void
	 */
	public function maybe_show_notice() {
		$screen = get_current_screen();

		if ( ! $screen || ! $this->is_plugin_screen( $screen->id ) || ! $this->notice_is_visible() ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible devlab-ni-notice">
			<p>
				<strong><?php esc_html_e( 'Thanks for using DevLab Noindex Toggle.', 'devlab-noindex-toggle' ); ?></strong>
				<?php esc_html_e( 'DevLab builds plugins and a theme for WordPress.', 'devlab-noindex-toggle' ); ?>
				<a href="<?php echo esc_url( $this->utm_url( 'notice-store' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Visit the DevLab Store', 'devlab-noindex-toggle' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'devlab-noindex-toggle' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remembers, per user, that the notice was dismissed. It never returns.
	 *
	 * @return void
	 */
	public function ajax_dismiss_notice() {
		check_ajax_referer( self::NOTICE_NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );
		wp_send_json_success();
	}

	/**
	 * Most items listed on the settings screen.
	 */
	const LIST_LIMIT = 100;

	/**
	 * Finds the items that are marked as noindex, for the settings screen.
	 *
	 * Runs on the settings screen only, never on the public site.
	 *
	 * @return array {
	 *     @type int   $total Number of marked items.
	 *     @type array $items Up to LIST_LIMIT rows, most recently modified first:
	 *                        id, title, edit_url, type, status, labels.
	 * }
	 */
	private function marked_items() {
		$types = DevLab_NI_Post_Types::get();

		if ( ! $types ) {
			return array(
				'total' => 0,
				'items' => array(),
			);
		}

		$query = new WP_Query(
			array(
				'post_type'              => $types,
				// Every status except the trash and WordPress's own auto-drafts
				// (media items use "inherit", which "any" would leave out).
				'post_status'            => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft' ) ) ),
				'posts_per_page'         => self::LIST_LIMIT,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One query on the plugin's own admin screen.
				'meta_key'               => DevLab_NI_Post_Types::META_KEY,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same query.
				'meta_value'             => '1',
			)
		);

		$items = array();

		foreach ( $query->posts as $post ) {
			$type   = get_post_type_object( $post->post_type );
			$status = get_post_status_object( $post->post_status );
			$title  = get_the_title( $post );

			$items[] = array(
				'id'       => (int) $post->ID,
				'title'    => '' !== trim( wp_strip_all_tags( $title ) ) ? wp_strip_all_tags( $title ) : __( '(no title)', 'devlab-noindex-toggle' ),
				'edit_url' => (string) get_edit_post_link( $post->ID, 'raw' ),
				'type'     => $type ? $type->labels->singular_name : $post->post_type,
				'status'   => $status ? $status->label : $post->post_status,
				'labels'   => DevLab_NI_Safety::labels( $post->ID ),
			);
		}

		return array(
			'total' => (int) $query->found_posts,
			'items' => $items,
		);
	}

	/**
	 * Warnings for the settings screen when the front page or the posts page is
	 * marked as noindex. Each one links to the page's edit screen.
	 *
	 * @return array[] Rows with 'text' (plain text) and 'edit_url'.
	 */
	private function role_alerts() {
		$alerts = array();

		if ( 'page' !== get_option( 'show_on_front' ) ) {
			return $alerts;
		}

		$roles = array(
			'page_on_front'  => __( 'Your front page is hidden from search engines.', 'devlab-noindex-toggle' ),
			'page_for_posts' => __( 'Your posts page is hidden from search engines.', 'devlab-noindex-toggle' ),
		);

		foreach ( $roles as $option => $text ) {
			$page_id = absint( get_option( $option ) );

			if ( $page_id && DevLab_NI_Post_Types::is_marked( $page_id ) && DevLab_NI_Post_Types::is_supported( get_post_type( $page_id ) ) ) {
				$alerts[] = array(
					'text'     => $text,
					'edit_url' => (string) get_edit_post_link( $page_id, 'raw' ),
				);
			}
		}

		return $alerts;
	}

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access this page.', 'devlab-noindex-toggle' ),
				'',
				array( 'response' => 403 )
			);
		}

		$devlab_ni_settings = DevLab_NI_Settings::get();
		$devlab_ni_marked   = $this->marked_items();
		$devlab_ni_count    = $devlab_ni_marked['total'];
		$devlab_ni_items    = $devlab_ni_marked['items'];
		$devlab_ni_notes    = DevLab_NI_Compat::notes();
		$devlab_ni_alerts   = $this->role_alerts();

		include DEVLAB_NI_DIR . 'admin/views/settings-page.php';
	}
}
