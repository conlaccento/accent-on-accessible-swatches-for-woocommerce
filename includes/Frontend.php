<?php

namespace IVSW;

defined( 'ABSPATH' ) || exit;

class Frontend {

	public function init(): void {
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', [ $this, 'render_swatches' ], 10, 2 );
		add_filter( 'woocommerce_reset_variations_link', [ $this, 'accessible_reset_link' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * WooCommerce's reset control is an `<a href="#">` that acts as a button →
	 * screen readers announce "link" (WCAG 4.1.2). Swap it for a real
	 * `<button>`. The `reset_variations` class is preserved so WooCommerce's
	 * click handler and visibility toggle keep working; appearance and focus
	 * styling live in frontend.css so it stays accessible on any theme.
	 */
	public function accessible_reset_link( string $link ): string {
		return '<button type="button" class="reset_variations">' .
			esc_html__( 'Clear', 'accent-on-accessible-swatches-for-woocommerce' ) .
			'</button>';
	}

	public function enqueue_assets(): void {
		if ( ! is_product() ) {
			return;
		}
		wp_enqueue_style(
			'ivsw-frontend',
			IVSW_URL . 'assets/css/frontend.css',
			[],
			IVSW_VERSION
		);
		wp_enqueue_script(
			'ivsw-frontend',
			IVSW_URL . 'assets/js/frontend.js',
			[ 'jquery' ],
			IVSW_VERSION,
			true
		);
		wp_localize_script(
			'ivsw-frontend',
			'ivswL10n',
			[
				/* translators: %s = comma-separated names of options that just became unavailable. */
				'unavailable' => __( 'No longer available: %s', 'accent-on-accessible-swatches-for-woocommerce' ),
			]
		);
	}

	public function render_swatches( string $html, array $args ): string {
		$attribute = $args['attribute'] ?? '';
		$product   = $args['product'] ?? null;
		$selected  = $args['selected'] ?? '';
		$options   = $args['options'] ?? [];

		if ( empty( $options ) || ! $product instanceof \WC_Product ) {
			return $html;
		}

		$attribute_label = wc_attribute_label( $attribute );
		$field_name      = 'attribute_' . sanitize_title( $attribute );

		// Options for which at least one in-stock, purchasable variation exists.
		$instock_options = $this->get_instock_options( $product, $attribute, $options );

		// Global appearance (shape/size) — applied as modifier classes on the
		// fieldset so everything stays CSS-driven (cache-friendly, no inline).
		$settings = Settings::get();
		$shape    = $settings['shape'];
		$size     = $settings['size'];

		ob_start();
		include IVSW_DIR . 'templates/swatch-group.php';
		$swatch_html = ob_get_clean();

		// Keep the original <select> in the DOM (WooCommerce needs it),
		// but hide it from sight and assistive tech.
		$hidden_select = str_replace( '<select ', '<select aria-hidden="true" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;" ', $html );

		return $swatch_html . $hidden_select;
	}

	/**
	 * Which of the given attribute options are backed by at least one
	 * in-stock, purchasable variation.
	 *
	 * This is the "globally available" baseline — an option is OOS when no
	 * sellable variation includes it. (Dynamic cross-attribute disabling as
	 * other attributes are picked is Pro/JS scope.)
	 *
	 * @param string[] $options Option slugs/values from the WooCommerce dropdown.
	 * @return string[] Subset of $options that are currently sellable.
	 */
	private function get_instock_options( \WC_Product $product, string $attribute, array $options ): array {
		if ( ! $product instanceof \WC_Product_Variable ) {
			return $options;
		}

		$attribute_key = 'attribute_' . sanitize_title( $attribute );
		$variations    = $this->get_product_variations( $product );
		$instock       = [];

		foreach ( $options as $option ) {
			foreach ( $variations as $variation ) {
				$var_value = $variation['attributes'][ $attribute_key ] ?? '';

				// Empty means "any value" for this attribute on that variation.
				$matches = '' === $var_value
					|| $var_value === (string) $option
					|| sanitize_title( (string) $var_value ) === sanitize_title( (string) $option );

				if ( $matches && ! empty( $variation['is_in_stock'] ) && ! empty( $variation['is_purchasable'] ) ) {
					$instock[] = $option;
					break;
				}
			}
		}

		return $instock;
	}

	/**
	 * WooCommerce's `get_available_variations()` is expensive (it builds the full
	 * display array for every variation). `render_swatches()` runs once per
	 * variation attribute, so memoize per product per request to call it once
	 * instead of once per attribute.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function get_product_variations( \WC_Product_Variable $product ): array {
		static $cache = [];
		$id = $product->get_id();
		if ( ! isset( $cache[ $id ] ) ) {
			$cache[ $id ] = $product->get_available_variations();
		}
		return $cache[ $id ];
	}
}
