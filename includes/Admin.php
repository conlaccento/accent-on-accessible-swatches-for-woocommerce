<?php

namespace IVSW;

defined( 'ABSPATH' ) || exit;

require_once IVSW_DIR . 'includes/AttributeMeta.php';

/**
 * Adds an accessible color picker and image uploader to each WooCommerce
 * product-attribute term screen (Products → Attributes → Configure terms).
 */
class Admin {

	private const NONCE_ACTION = 'ivsw_save_term';
	private const NONCE_NAME   = 'ivsw_term_nonce';

	public function init(): void {
		add_action( 'admin_init', [ $this, 'register_taxonomy_hooks' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Attribute taxonomies are only known at runtime, so wire the hooks once
	 * WooCommerce has registered them.
	 */
	public function register_taxonomy_hooks(): void {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return;
		}

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

			add_action( "{$taxonomy}_add_form_fields", [ $this, 'render_add_fields' ] );
			add_action( "{$taxonomy}_edit_form_fields", [ $this, 'render_edit_fields' ], 10, 1 );
			add_action( "created_{$taxonomy}", [ $this, 'save_fields' ] );
			add_action( "edited_{$taxonomy}", [ $this, 'save_fields' ] );
		}
	}

	public function enqueue_assets( string $hook ): void {
		// Term screens load on edit-tags.php / term.php, only for pa_ taxonomies.
		if ( ! in_array( $hook, [ 'edit-tags.php', 'term.php' ], true ) ) {
			return;
		}
		// Reading the taxonomy from the query only to decide whether to enqueue
		// admin assets on this screen — no form data is processed, so no nonce.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';
		if ( 0 !== strpos( $taxonomy, 'pa_' ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'ivsw-admin', IVSW_URL . 'assets/css/admin.css', [ 'wp-color-picker' ], IVSW_VERSION );
		wp_enqueue_script( 'ivsw-admin', IVSW_URL . 'assets/js/admin.js', [ 'jquery', 'wp-color-picker' ], IVSW_VERSION, true );
	}

	/** New-term form (no values yet). */
	public function render_add_fields(): void {
		?>
		<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
		<div class="form-field ivsw-color-field">
			<label for="ivsw-color"><?php esc_html_e( 'Swatch color', 'accent-on-accessible-swatches-for-woocommerce' ); ?></label>
			<input type="text" name="ivsw_color" id="ivsw-color" value="" class="ivsw-color-picker" data-default-color="" />
			<p class="description">
				<?php esc_html_e( 'Pick the color shown for this option. Leave empty to fall back to a text label.', 'accent-on-accessible-swatches-for-woocommerce' ); ?>
			</p>
		</div>
		<div class="form-field ivsw-image-field">
			<label for="ivsw-image-button"><?php esc_html_e( 'Swatch image', 'accent-on-accessible-swatches-for-woocommerce' ); ?></label>
			<?php $this->image_controls( 0 ); ?>
		</div>
		<?php
	}

	/** Existing-term form (table rows). */
	public function render_edit_fields( \WP_Term $term ): void {
		$color    = AttributeMeta::get_color( $term->term_id );
		$image_id = AttributeMeta::get_image_id( $term->term_id );
		?>
		<tr class="form-field ivsw-color-field">
			<th scope="row">
				<label for="ivsw-color"><?php esc_html_e( 'Swatch color', 'accent-on-accessible-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
				<input type="text" name="ivsw_color" id="ivsw-color" value="<?php echo esc_attr( $color ); ?>" class="ivsw-color-picker" data-default-color="" />
				<p class="description">
					<?php esc_html_e( 'Pick the color shown for this option. Leave empty to fall back to a text label.', 'accent-on-accessible-swatches-for-woocommerce' ); ?>
				</p>
			</td>
		</tr>
		<tr class="form-field ivsw-image-field">
			<th scope="row">
				<label for="ivsw-image-button"><?php esc_html_e( 'Swatch image', 'accent-on-accessible-swatches-for-woocommerce' ); ?></label>
			</th>
			<td>
				<?php $this->image_controls( $image_id ); ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Shared image picker markup. Accessible: text-labelled buttons (not
	 * icon-only), preview kept decorative since the term name is the a11y name.
	 */
	private function image_controls( int $image_id ): void {
		?>
		<input type="hidden" name="ivsw_image" class="ivsw-image-id" value="<?php echo esc_attr( (string) $image_id ); ?>" />
		<span class="ivsw-image-preview">
			<?php
			if ( $image_id ) {
				echo wp_get_attachment_image( $image_id, 'thumbnail', false, [ 'alt' => '' ] );
			}
			?>
		</span>
		<button type="button" class="button ivsw-image-select" id="ivsw-image-button">
			<?php esc_html_e( 'Select image', 'accent-on-accessible-swatches-for-woocommerce' ); ?>
		</button>
		<button type="button" class="button ivsw-image-remove"<?php echo $image_id ? '' : ' hidden'; ?>>
			<?php esc_html_e( 'Remove image', 'accent-on-accessible-swatches-for-woocommerce' ); ?>
		</button>
		<p class="description">
			<?php esc_html_e( 'When set, the image swatch overrides the color for this option.', 'accent-on-accessible-swatches-for-woocommerce' ); ?>
		</p>
		<?php
	}

	public function save_fields( int $term_id ): void {
		if (
			! isset( $_POST[ self::NONCE_NAME ] ) ||
			! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION )
		) {
			return;
		}
		if ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$color = isset( $_POST['ivsw_color'] ) ? sanitize_text_field( wp_unslash( $_POST['ivsw_color'] ) ) : '';
		AttributeMeta::set_color( $term_id, $color );

		$image_id = isset( $_POST['ivsw_image'] ) ? absint( wp_unslash( $_POST['ivsw_image'] ) ) : 0;
		AttributeMeta::set_image( $term_id, $image_id );
	}
}
