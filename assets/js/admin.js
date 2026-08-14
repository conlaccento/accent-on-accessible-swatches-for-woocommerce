( function ( $ ) {
	'use strict';

	$( function () {
		$( '.ivsw-color-picker' ).wpColorPicker();

		// Image swatch: WordPress media frame per field group.
		$( document ).on( 'click', '.ivsw-image-select', function ( e ) {
			e.preventDefault();

			const $field = $( this ).closest( '.ivsw-image-field' );
			const frame  = wp.media( {
				title: wp.media.view.l10n.addMedia,
				button: { text: wp.media.view.l10n.select },
				library: { type: 'image' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				const attachment = frame.state().get( 'selection' ).first().toJSON();
				const size       = attachment.sizes && attachment.sizes.thumbnail
					? attachment.sizes.thumbnail
					: { url: attachment.url };

				$field.find( '.ivsw-image-id' ).val( attachment.id );
				$field.find( '.ivsw-image-preview' ).html(
					$( '<img>', { src: size.url, alt: '' } )
				);
				$field.find( '.ivsw-image-remove' ).prop( 'hidden', false );
			} );

			frame.open();
		} );

		$( document ).on( 'click', '.ivsw-image-remove', function ( e ) {
			e.preventDefault();

			const $field = $( this ).closest( '.ivsw-image-field' );
			$field.find( '.ivsw-image-id' ).val( '' );
			$field.find( '.ivsw-image-preview' ).empty();
			$( this ).prop( 'hidden', true );
		} );
	} );
} )( jQuery );
