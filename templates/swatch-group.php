<?php
/**
 * Template variables: $attribute, $attribute_label, $field_name, $options, $selected, $product, $instock_options, $shape, $size
 */

defined( 'ABSPATH' ) || exit;

// This template is included from IVSW\Frontend::render_swatches(); the variables
// below live in that method's scope, not the global namespace.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$group_classes = [
	'ivsw-swatch-group',
	'ivsw-swatch-group--shape-' . $shape,
	'ivsw-swatch-group--size-' . $size,
];
?>
<fieldset class="<?php echo esc_attr( implode( ' ', $group_classes ) ); ?>" data-attribute="<?php echo esc_attr( $attribute ); ?>" data-oos-label="<?php echo esc_attr__( 'out of stock', 'accent-on-accessible-swatches-for-woocommerce' ); ?>">
	<legend class="ivsw-legend screen-reader-text"><?php echo esc_html( $attribute_label ); ?></legend>

	<?php foreach ( $options as $option ) :
		// Custom (local) product attributes aren't taxonomies — guard so we never
		// call get_term_by() on a non-taxonomy; they fall back to label swatches.
		$term        = taxonomy_exists( $attribute ) ? get_term_by( 'slug', $option, $attribute ) : false;
		$label       = $term ? $term->name : $option;
		$is_selected = $option === $selected;
		$input_id    = 'ivsw-' . esc_attr( $attribute ) . '-' . esc_attr( $option );

		// OOS = no in-stock, purchasable variation includes this option.
		$is_oos = ! in_array( $option, $instock_options, true );

		// Swatch type precedence: image > color > text label.
		$color    = $term ? \IVSW\AttributeMeta::get_color( $term->term_id ) : '';
		$image_id = $term ? \IVSW\AttributeMeta::get_image_id( $term->term_id ) : 0;

		if ( $image_id ) {
			$type = 'image';
		} elseif ( '' !== $color ) {
			$type = 'color';
		} else {
			$type = 'label';
		}

		$swatch_classes = [ 'ivsw-swatch', 'ivsw-swatch--' . $type ];
		if ( $is_oos ) {
			$swatch_classes[] = 'ivsw-swatch--oos';
		}

		$style = '';
		if ( 'color' === $type ) {
			$style = '--ivsw-swatch-color:' . esc_attr( $color ) . ';';
		}
	?>
	<input
		type="radio"
		id="<?php echo esc_attr( $input_id ); ?>"
		name="<?php echo esc_attr( $field_name ); ?>"
		value="<?php echo esc_attr( $option ); ?>"
		class="ivsw-radio ivsw-visually-hidden"
		<?php checked( $is_selected ); ?>
		<?php // Out-of-stock: aria-disabled (not native `disabled`) keeps the
		// swatch focusable so screen readers can reach it and hear "(out of stock)".
		// Selection is prevented in JS; server render is the no-JS fallback. ?>
		<?php echo $is_oos ? 'aria-disabled="true"' : ''; ?>
	>
	<label
		for="<?php echo esc_attr( $input_id ); ?>"
		class="<?php echo esc_attr( implode( ' ', $swatch_classes ) ); ?>"
		<?php echo '' !== $style ? 'style="' . esc_attr( $style ) . '"' : ''; ?>
	>
		<span class="ivsw-visually-hidden"><?php echo esc_html( $label ); ?><span class="ivsw-swatch-status"><?php
			echo $is_oos ? ' (' . esc_html__( 'out of stock', 'accent-on-accessible-swatches-for-woocommerce' ) . ')' : '';
		?></span></span>
		<?php if ( 'image' === $type ) : ?>
			<?php echo wp_get_attachment_image( $image_id, 'woocommerce_gallery_thumbnail', false, [ 'alt' => '', 'class' => 'ivsw-swatch__img' ] ); ?>
		<?php elseif ( 'label' === $type ) : ?>
			<span aria-hidden="true"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
		<?php // Visual tooltip: reveals the variant name for color/image swatches
		// (label swatches already show it). Purely visual — `aria-hidden` avoids a
		// double announcement, the accessible name lives in .ivsw-visually-hidden.
		// WCAG 1.4.13: appears on focus + hover, dismissible (Escape, in JS),
		// hoverable (CSS bridge), persistent.
		if ( 'label' !== $type ) : ?>
		<span class="ivsw-tooltip" aria-hidden="true"><span class="ivsw-tooltip__name"><?php echo esc_html( $label ); ?></span><span class="ivsw-tooltip__status"><?php
			echo $is_oos ? ' (' . esc_html__( 'out of stock', 'accent-on-accessible-swatches-for-woocommerce' ) . ')' : '';
		?></span></span>
		<?php endif; ?>
	</label>
	<?php endforeach; ?>

</fieldset>
