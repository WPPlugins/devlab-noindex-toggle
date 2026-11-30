<?php
/**
 * Contents of the "Search engine visibility" box.
 *
 * Variables provided by DevLab_NI_Meta_Box::render():
 *
 * @var bool     $devlab_ni_checked  Whether the item is marked as noindex.
 * @var string[] $devlab_ni_warnings Plain-text warnings about the role of this item (front page, posts page, menus).
 * @var string[] $devlab_ni_notes    Plain-text notes about other controls.
 *
 * @package DevLab_Noindex_Toggle
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="devlab-ni-box">
	<p class="devlab-ni-box__row">
		<label for="devlab-ni-noindex">
			<input
				type="checkbox"
				id="devlab-ni-noindex"
				name="<?php echo esc_attr( DevLab_NI_Meta_Box::FIELD ); ?>"
				value="1"
				<?php checked( $devlab_ni_checked ); ?>
			>
			<?php esc_html_e( 'Hide from search engines (noindex)', 'devlab-noindex-toggle' ); ?>
		</label>
	</p>
	<p class="description">
		<?php esc_html_e( 'Asks search engines not to show this page in their results. Visitors can still open it, and its links can still be followed. Saved when you update the page.', 'devlab-noindex-toggle' ); ?>
	</p>

	<?php foreach ( $devlab_ni_warnings as $devlab_ni_warning ) : ?>
		<p class="devlab-ni-warning"><?php echo esc_html( $devlab_ni_warning ); ?></p>
	<?php endforeach; ?>

	<?php foreach ( $devlab_ni_notes as $devlab_ni_note ) : ?>
		<p class="devlab-ni-note"><?php echo esc_html( $devlab_ni_note ); ?></p>
	<?php endforeach; ?>
</div>
