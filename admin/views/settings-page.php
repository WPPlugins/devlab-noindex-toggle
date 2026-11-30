<?php
/**
 * Settings screen.
 *
 * Variables provided by DevLab_NI_Admin::render_page():
 *
 * @var array    $devlab_ni_settings Normalised settings.
 * @var int      $devlab_ni_count    Number of items marked as noindex.
 * @var array[]  $devlab_ni_items    Up to DevLab_NI_Admin::LIST_LIMIT marked items (id, title, edit_url, type, status, labels).
 * @var string[] $devlab_ni_notes    Plain-text notes about other controls.
 * @var array[]  $devlab_ni_alerts   Warnings about a hidden front page or posts page (text, edit_url).
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;

$devlab_ni_name = DevLab_NI_Settings::OPTION;
?>
<div class="wrap devlab-ni-wrap">
	<h1><?php esc_html_e( 'Noindex Toggle', 'devlab-noindex-toggle' ); ?></h1>
	<hr class="wp-header-end">

	<?php settings_errors(); ?>

	<div class="devlab-ni-layout">
		<div class="devlab-ni-main">

			<p class="devlab-ni-status">
				<span class="dashicons dashicons-hidden" aria-hidden="true"></span>
				<span>
					<?php
					if ( $devlab_ni_count > 0 ) {
						echo esc_html(
							sprintf(
								/* translators: %s: number of items, formatted for the current language. */
								_n( '%s item is hidden from search engines.', '%s items are hidden from search engines.', $devlab_ni_count, 'devlab-noindex-toggle' ),
								number_format_i18n( $devlab_ni_count )
							)
						);
					} else {
						esc_html_e( 'No item is hidden from search engines yet.', 'devlab-noindex-toggle' );
					}
					?>
				</span>
			</p>

			<?php foreach ( $devlab_ni_alerts as $devlab_ni_alert ) : ?>
				<div class="devlab-ni-card devlab-ni-card--warning">
					<p>
						<span class="dashicons dashicons-warning" aria-hidden="true"></span>
						<strong><?php echo esc_html( $devlab_ni_alert['text'] ); ?></strong>
						<?php esc_html_e( 'If that is not what you want, edit the page and untick the box.', 'devlab-noindex-toggle' ); ?>
						<?php if ( '' !== $devlab_ni_alert['edit_url'] ) : ?>
							<a href="<?php echo esc_url( $devlab_ni_alert['edit_url'] ); ?>"><?php esc_html_e( 'Edit the page', 'devlab-noindex-toggle' ); ?></a>
						<?php endif; ?>
					</p>
				</div>
			<?php endforeach; ?>

			<?php if ( $devlab_ni_items ) : ?>
				<div class="devlab-ni-card" id="devlab-ni-hidden">
					<h2 class="devlab-ni-card__title"><?php esc_html_e( 'Hidden items', 'devlab-noindex-toggle' ); ?></h2>
					<table class="widefat striped devlab-ni-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Item', 'devlab-noindex-toggle' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Type', 'devlab-noindex-toggle' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Status', 'devlab-noindex-toggle' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Check', 'devlab-noindex-toggle' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $devlab_ni_items as $devlab_ni_item ) : ?>
								<tr>
									<td>
										<?php if ( '' !== $devlab_ni_item['edit_url'] ) : ?>
											<a href="<?php echo esc_url( $devlab_ni_item['edit_url'] ); ?>"><?php echo esc_html( $devlab_ni_item['title'] ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $devlab_ni_item['title'] ); ?>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $devlab_ni_item['type'] ); ?></td>
									<td><?php echo esc_html( $devlab_ni_item['status'] ); ?></td>
									<td>
										<?php if ( $devlab_ni_item['labels'] ) : ?>
											<?php foreach ( $devlab_ni_item['labels'] as $devlab_ni_label ) : ?>
												<span class="devlab-ni-flag"><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php echo esc_html( $devlab_ni_label ); ?></span>
											<?php endforeach; ?>
										<?php else : ?>
											<span aria-hidden="true">&mdash;</span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<?php if ( $devlab_ni_count > count( $devlab_ni_items ) ) : ?>
						<p class="description">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: number of items listed, 2: total number of hidden items. */
									__( 'Showing the %1$s most recently modified of %2$s hidden items.', 'devlab-noindex-toggle' ),
									number_format_i18n( count( $devlab_ni_items ) ),
									number_format_i18n( $devlab_ni_count )
								)
							);
							?>
						</p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( '"Check" flags items that play a special role on your site: the front page, the posts page, or an item linked in a menu (Appearance > Menus, or a Navigation menu in the Site Editor).', 'devlab-noindex-toggle' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="devlab-ni-card">
				<h2 class="devlab-ni-card__title"><?php esc_html_e( 'How to use it', 'devlab-noindex-toggle' ); ?></h2>
				<ol class="devlab-ni-list">
					<li><?php esc_html_e( 'Edit any post, page or other public item.', 'devlab-noindex-toggle' ); ?></li>
					<li><?php esc_html_e( 'In the sidebar of the editor, find the "Search engine visibility" box (in the block editor it is at the bottom of the sidebar, below Categories and Tags) and tick "Hide from search engines (noindex)".', 'devlab-noindex-toggle' ); ?></li>
					<li><?php esc_html_e( 'Update the page. The noindex directive is now added to its robots tag. Untick the box to remove it.', 'devlab-noindex-toggle' ); ?></li>
				</ol>
			</div>

			<?php if ( $devlab_ni_notes ) : ?>
				<div class="devlab-ni-card devlab-ni-card--note">
					<h2 class="devlab-ni-card__title"><?php esc_html_e( 'Other controls on your site', 'devlab-noindex-toggle' ); ?></h2>
					<?php foreach ( $devlab_ni_notes as $devlab_ni_note ) : ?>
						<p><?php echo esc_html( $devlab_ni_note ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( DevLab_NI_Settings::GROUP ); ?>

				<div class="devlab-ni-card">
					<h2 class="devlab-ni-card__title"><?php esc_html_e( 'Lists', 'devlab-noindex-toggle' ); ?></h2>

					<?php // A hidden zero makes an unticked box arrive as "off" instead of "missing". ?>
					<input type="hidden" name="<?php echo esc_attr( $devlab_ni_name . '[show_column]' ); ?>" value="0">
					<label class="devlab-ni-toggle">
						<input
							type="checkbox"
							name="<?php echo esc_attr( $devlab_ni_name . '[show_column]' ); ?>"
							value="1"
							<?php checked( 1, $devlab_ni_settings['show_column'] ); ?>
						>
						<span class="devlab-ni-toggle__body">
							<strong><?php esc_html_e( 'Show a "Noindex" column', 'devlab-noindex-toggle' ); ?></strong>
							<span><?php esc_html_e( 'Marks the items that are hidden from search engines in the post, page and media lists. You can also hide the column from Screen Options.', 'devlab-noindex-toggle' ); ?></span>
						</span>
					</label>
				</div>

				<div class="devlab-ni-card">
					<h2 class="devlab-ni-card__title"><?php esc_html_e( 'Good to know', 'devlab-noindex-toggle' ); ?></h2>
					<ul class="devlab-ni-list devlab-ni-list--bullets">
						<li><?php esc_html_e( 'Noindex is a request, not a lock. Search engines decide whether to follow it, and a page already in their results leaves only after they visit it again.', 'devlab-noindex-toggle' ); ?></li>
						<li><?php esc_html_e( 'Do not block the page in robots.txt: search engines would not see the tag.', 'devlab-noindex-toggle' ); ?></li>
						<li><?php esc_html_e( 'It does not make a page private. For private content, use a password or the Private visibility.', 'devlab-noindex-toggle' ); ?></li>
						<li><?php esc_html_e( 'This plugin does not change your robots.txt or your sitemap. WordPress may still list a noindex page in its sitemap.', 'devlab-noindex-toggle' ); ?></li>
						<li><?php esc_html_e( 'If you use a page cache, clear it after you change a page.', 'devlab-noindex-toggle' ); ?></li>
					</ul>
				</div>

				<?php submit_button(); ?>
			</form>
		</div>

		<aside class="devlab-ni-side">
			<?php require DEVLAB_NI_DIR . 'admin/views/portfolio-box.php'; ?>
		</aside>
	</div>
</div>
