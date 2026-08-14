<?php

namespace IVSW;

defined( 'ABSPATH' ) || exit;

/**
 * Read/write per-term swatch metadata (stored in wp_termmeta).
 */
class AttributeMeta {

	public const COLOR_KEY = 'ivsw_color';
	public const IMAGE_KEY = 'ivsw_image';

	public static function get_color( int $term_id ): string {
		$color = get_term_meta( $term_id, self::COLOR_KEY, true );
		return is_string( $color ) ? $color : '';
	}

	public static function set_color( int $term_id, string $color ): void {
		$color = self::sanitize_color( $color );
		if ( '' === $color ) {
			delete_term_meta( $term_id, self::COLOR_KEY );
			return;
		}
		update_term_meta( $term_id, self::COLOR_KEY, $color );
	}

	/**
	 * Attachment ID of the term's swatch image, or 0 if none/invalid.
	 */
	public static function get_image_id( int $term_id ): int {
		return (int) get_term_meta( $term_id, self::IMAGE_KEY, true );
	}

	public static function set_image( int $term_id, int $attachment_id ): void {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			delete_term_meta( $term_id, self::IMAGE_KEY );
			return;
		}
		update_term_meta( $term_id, self::IMAGE_KEY, $attachment_id );
	}

	/**
	 * Normalize to a valid #rrggbb hex, or '' if invalid/empty.
	 */
	public static function sanitize_color( string $color ): string {
		$color = sanitize_hex_color( $color );
		return is_string( $color ) ? $color : '';
	}
}
