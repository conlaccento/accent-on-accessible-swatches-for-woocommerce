<?php

namespace IVSW;

defined( 'ABSPATH' ) || exit;

/**
 * Global swatch appearance settings, surfaced as a WooCommerce settings tab
 * (WooCommerce → Settings → Accessible Swatches). Stored as a single option
 * array via WooCommerce's array-style field ids (`ivsw_settings[key]`), which
 * WC_Admin_Settings reads and saves natively.
 */
class Settings {

	private const OPTION = 'ivsw_settings';
	private const TAB_ID = 'ivsw';

	private const DEFAULTS = [
		'shape' => 'rounded',
		'size'  => 'm',
	];

	private const SHAPES = [ 'square', 'rounded', 'circle' ];
	private const SIZES  = [ 's', 'm', 'l' ];

	/**
	 * Validated global settings, merged over defaults. Safe to call on the
	 * frontend without any hooks registered.
	 *
	 * @return array{shape:string,size:string}
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, [] );
		if ( ! is_array( $saved ) ) {
			$saved = [];
		}

		$out = self::DEFAULTS;
		if ( isset( $saved['shape'] ) && in_array( $saved['shape'], self::SHAPES, true ) ) {
			$out['shape'] = $saved['shape'];
		}
		if ( isset( $saved['size'] ) && in_array( $saved['size'], self::SIZES, true ) ) {
			$out['size'] = $saved['size'];
		}

		return $out;
	}

	public function init(): void {
		add_filter( 'woocommerce_settings_tabs_array', [ $this, 'add_tab' ], 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB_ID, [ $this, 'output' ] );
		add_action( 'woocommerce_update_options_' . self::TAB_ID, [ $this, 'save' ] );
	}

	/**
	 * @param array<string,string> $tabs
	 * @return array<string,string>
	 */
	public function add_tab( array $tabs ): array {
		$tabs[ self::TAB_ID ] = __( 'Accessible Swatches', 'accent-on-accessible-swatches-for-woocommerce' );
		return $tabs;
	}

	public function output(): void {
		woocommerce_admin_fields( $this->fields() );
	}

	public function save(): void {
		woocommerce_update_options( $this->fields() );
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private function fields(): array {
		return [
			[
				'type'  => 'title',
				'id'    => 'ivsw_settings_title',
				'title' => __( 'Swatch display', 'accent-on-accessible-swatches-for-woocommerce' ),
				'desc'  => __( 'Global appearance for all variation swatches. Colors and images per option are set on each attribute term (Products → Attributes → Configure terms).', 'accent-on-accessible-swatches-for-woocommerce' ),
			],
			[
				'type'     => 'select',
				'id'       => 'ivsw_settings[shape]',
				'title'    => __( 'Shape', 'accent-on-accessible-swatches-for-woocommerce' ),
				'default'  => 'rounded',
				'options'  => [
					'square'  => __( 'Square', 'accent-on-accessible-swatches-for-woocommerce' ),
					'rounded' => __( 'Rounded', 'accent-on-accessible-swatches-for-woocommerce' ),
					'circle'  => __( 'Circle', 'accent-on-accessible-swatches-for-woocommerce' ),
				],
				'desc'     => __( 'Circle applies to color and image swatches; text labels stay pill-shaped.', 'accent-on-accessible-swatches-for-woocommerce' ),
				'desc_tip' => true,
			],
			[
				'type'     => 'select',
				'id'       => 'ivsw_settings[size]',
				'title'    => __( 'Size', 'accent-on-accessible-swatches-for-woocommerce' ),
				'default'  => 'm',
				'options'  => [
					's' => __( 'Small', 'accent-on-accessible-swatches-for-woocommerce' ),
					'm' => __( 'Medium', 'accent-on-accessible-swatches-for-woocommerce' ),
					'l' => __( 'Large', 'accent-on-accessible-swatches-for-woocommerce' ),
				],
				'desc'     => __( 'All sizes keep a minimum 24×24px target (WCAG 2.5.8).', 'accent-on-accessible-swatches-for-woocommerce' ),
				'desc_tip' => true,
			],
			[
				'type' => 'sectionend',
				'id'   => 'ivsw_settings_end',
			],
		];
	}
}
