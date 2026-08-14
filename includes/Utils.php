<?php

namespace IVSW;

defined( 'ABSPATH' ) || exit;

class Utils {

	/**
	 * Relative luminance of a hex color per WCAG 2.x (0 = black, 1 = white).
	 *
	 * @param string $hex e.g. "#c0392b" or "c0392b".
	 * @return float|null Luminance in [0,1], or null if the hex is invalid.
	 */
	public static function luminance( string $hex ): ?float {
		$rgb = self::hex_to_rgb( $hex );
		if ( null === $rgb ) {
			return null;
		}

		$channels = array_map(
			static function ( int $value ): float {
				$c = $value / 255;
				return $c <= 0.03928
					? $c / 12.92
					: pow( ( $c + 0.055 ) / 1.055, 2.4 );
			},
			$rgb
		);

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * @return array{0:int,1:int,2:int}|null
	 */
	public static function hex_to_rgb( string $hex ): ?array {
		$hex = ltrim( trim( $hex ), '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
			return null;
		}

		return [
			(int) hexdec( substr( $hex, 0, 2 ) ),
			(int) hexdec( substr( $hex, 2, 2 ) ),
			(int) hexdec( substr( $hex, 4, 2 ) ),
		];
	}
}
