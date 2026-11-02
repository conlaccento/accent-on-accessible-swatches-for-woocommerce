( function ( $ ) {
	'use strict';

	// Out-of-stock swatches stay focusable (aria-disabled, not native
	// `disabled`) so screen readers can reach and announce them. We therefore
	// prevent their selection ourselves and remember the last valid choice per
	// group so an attempted selection can be reverted.
	const lastValid = new WeakMap();

	function isUnavailable( radio ) {
		return radio.getAttribute( 'aria-disabled' ) === 'true';
	}

	// --- Radio → hidden <select> sync --------------------------------------
	function selectForGroup( group ) {
		const radio = group.querySelector( '.ivsw-radio' );
		if ( ! radio ) {
			return null;
		}
		return group.parentElement.querySelector(
			'select[name="' + CSS.escape( radio.name ) + '"]'
		);
	}

	function syncSelect( group, radio ) {
		const select = selectForGroup( group );
		if ( select ) {
			select.value = radio.value;
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}

	// Don't toggle the radio when an out-of-stock swatch is clicked (avoids a
	// flash of the checked state); keyboard activation is handled on `change`.
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest && e.target.closest( '.ivsw-swatch--oos' ) ) {
			e.preventDefault();
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		const radio = e.target;
		if ( ! radio.classList || ! radio.classList.contains( 'ivsw-radio' ) ) {
			return;
		}

		const group = radio.closest( '.ivsw-swatch-group' );

		if ( isUnavailable( radio ) ) {
			// Out of stock: keep it focusable/announced, but never let it
			// become the selected value — revert to the last valid choice.
			radio.checked = false;
			const prev = lastValid.get( group );
			if ( prev && ! isUnavailable( prev ) ) {
				prev.checked = true;
			}
			return;
		}

		lastValid.set( group, radio );
		syncSelect( group, radio );
	} );

	// --- Tooltip dismiss (WCAG 1.4.13) -------------------------------------
	// The tooltip shows on hover/focus via CSS. Escape must hide it *without*
	// moving focus; we flag the swatch and let CSS hide it. The flag is cleared
	// once the pointer or focus leaves, so the tooltip returns on the next visit.
	function labelForRadio( radio ) {
		const group = radio.closest( '.ivsw-swatch-group' );
		if ( ! group ) {
			return null;
		}
		return group.querySelector( 'label[for="' + CSS.escape( radio.id ) + '"]' );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) {
			return;
		}
		let dismissed = false;

		// Focus case: a swatch radio is focused.
		const active = document.activeElement;
		if ( active && active.classList && active.classList.contains( 'ivsw-radio' ) ) {
			const label = labelForRadio( active );
			if ( label && label.querySelector( '.ivsw-tooltip' ) ) {
				label.setAttribute( 'data-ivsw-tt-dismissed', '' );
				dismissed = true;
			}
		}

		// Hover case (mouse, no focus): WCAG 1.4.13 "Dismissable" applies to
		// hover-triggered content too, so dismiss any currently-hovered tooltip.
		document.querySelectorAll( '.ivsw-swatch:hover' ).forEach( function ( label ) {
			if ( label.querySelector( '.ivsw-tooltip' ) ) {
				label.setAttribute( 'data-ivsw-tt-dismissed', '' );
				dismissed = true;
			}
		} );

		if ( dismissed ) {
			// Don't let Escape bubble to other components (e.g. closing modals)
			// when it was consumed to dismiss our tooltip.
			e.stopPropagation();
		}
	} );

	// Clear the dismiss when focus leaves the swatch...
	document.addEventListener( 'focusout', function ( e ) {
		const radio = e.target;
		if ( radio.classList && radio.classList.contains( 'ivsw-radio' ) ) {
			const label = labelForRadio( radio );
			if ( label ) {
				label.removeAttribute( 'data-ivsw-tt-dismissed' );
			}
		}
	} );

	// ...or when the pointer leaves it.
	document.addEventListener( 'mouseout', function ( e ) {
		const label = e.target.closest && e.target.closest( '.ivsw-swatch' );
		if ( label && ! label.contains( e.relatedTarget ) ) {
			label.removeAttribute( 'data-ivsw-tt-dismissed' );
		}
	} );

	// --- Dynamic availability ----------------------------------------------
	// WooCommerce core prunes <option>s from each hidden <select> as the user
	// selects attributes, but only for combinations that don't exist: options
	// whose variations are all out of stock stay enabled. So an option counts
	// as available only if it is still in the <select> AND some in-stock,
	// purchasable variation matches it together with the other current choices.
	// When WooCommerce loads variations via AJAX (large products) the form has
	// no variation data; we then keep the server-rendered stock state.

	// Radios rendered out of stock by the server, recorded before any sync.
	const serverOos = new WeakSet();

	// Current value of each attribute <select> in the form, keyed by name.
	function currentChoices( form ) {
		const choices = {};
		form.querySelectorAll( '.variations select' ).forEach( function ( select ) {
			choices[ select.name ] = select.value;
		} );
		return choices;
	}

	// Whether an in-stock, purchasable variation exists for `value` of `name`,
	// given the other current choices. An empty value means "any" on either side.
	function hasStock( variations, choices, name, value ) {
		return variations.some( function ( variation ) {
			if ( ! variation.is_in_stock || ! variation.is_purchasable ) {
				return false;
			}
			const attrs = variation.attributes || {};
			return Object.keys( attrs ).every( function ( key ) {
				const wanted = key === name ? value : ( choices[ key ] || '' );
				return attrs[ key ] === '' || wanted === '' || attrs[ key ] === wanted;
			} );
		} );
	}

	// The variant name without the "(esaurito)" status suffix.
	function optionName( label ) {
		const vh = label.querySelector( '.ivsw-visually-hidden' );
		if ( ! vh ) {
			return '';
		}
		const status = vh.querySelector( '.ivsw-swatch-status' );
		let name = vh.textContent;
		if ( status ) {
			name = name.replace( status.textContent, '' );
		}
		return name.trim();
	}

	// One polite live region per form announces options that just became
	// unavailable, so screen-reader users hear the change without hunting for
	// each swatch (WCAG 4.1.3, and robustifies 4.1.2).
	function liveRegionFor( form ) {
		let region = form.querySelector( '.ivsw-live' );
		if ( ! region ) {
			region = document.createElement( 'div' );
			region.className = 'ivsw-live ivsw-visually-hidden';
			region.setAttribute( 'aria-live', 'polite' );
			form.appendChild( region );
		}
		return region;
	}

	// Returns the option name if this call newly transitioned it to unavailable.
	function setAvailability( radio, label, group, isAvailable ) {
		const wasUnavailable = radio.getAttribute( 'aria-disabled' ) === 'true';

		if ( isAvailable ) {
			radio.removeAttribute( 'aria-disabled' );
		} else {
			radio.setAttribute( 'aria-disabled', 'true' );
			if ( radio.checked ) {
				radio.checked = false;
			}
			if ( lastValid.get( group ) === radio ) {
				lastValid.delete( group );
			}
		}

		if ( label ) {
			label.classList.toggle( 'ivsw-swatch--oos', ! isAvailable );
			const oosLabel = group.getAttribute( 'data-oos-label' ) || '';
			const oosText  = isAvailable ? '' : ' (' + oosLabel + ')';
			// Keep both the screen-reader status and the visual tooltip in sync.
			const status = label.querySelector( '.ivsw-swatch-status' );
			if ( status ) {
				status.textContent = oosText;
			}
			const ttStatus = label.querySelector( '.ivsw-tooltip__status' );
			if ( ttStatus ) {
				ttStatus.textContent = oosText;
			}
		}

		return ( label && ! wasUnavailable && ! isAvailable ) ? optionName( label ) : '';
	}

	function syncGroup( group ) {
		const select = selectForGroup( group );
		if ( ! select ) {
			return [];
		}

		const inSelect = {};
		Array.prototype.forEach.call( select.options, function ( opt ) {
			if ( opt.value ) {
				inSelect[ opt.value ] = true;
			}
		} );

		// WooCommerce empties the <select> on reset ("Clear"): mirror it so no
		// swatch stays visually selected.
		if ( select.value === '' ) {
			group.querySelectorAll( '.ivsw-radio:checked' ).forEach( function ( radio ) {
				radio.checked = false;
			} );
			lastValid.delete( group );
		}

		const form       = group.closest( '.variations_form' );
		const variations = form ? $( form ).data( 'product_variations' ) : null;
		const choices    = form ? currentChoices( form ) : {};

		const newlyUnavailable = [];
		group.querySelectorAll( '.ivsw-radio' ).forEach( function ( radio ) {
			const label = group.querySelector(
				'label[for="' + CSS.escape( radio.id ) + '"]'
			);
			const inStock = Array.isArray( variations )
				? hasStock( variations, choices, radio.name, radio.value )
				: ! serverOos.has( radio );
			const name = setAvailability( radio, label, group, !! inSelect[ radio.value ] && inStock );
			if ( name ) {
				newlyUnavailable.push( name );
			}
		} );
		return newlyUnavailable;
	}

	function syncForm( form, announce ) {
		const names = [];
		form.querySelectorAll( '.ivsw-swatch-group' ).forEach( function ( group ) {
			Array.prototype.push.apply( names, syncGroup( group ) );
		} );

		if ( announce && names.length ) {
			const template = ( window.ivswL10n || {} ).unavailable || '';
			if ( template ) {
				liveRegionFor( form ).textContent =
					template.replace( '%s', names.join( ', ' ) );
			}
		}
	}

	$( function () {
		document.querySelectorAll( '.ivsw-radio' ).forEach( function ( radio ) {
			if ( isUnavailable( radio ) ) {
				serverOos.add( radio );
			}
		} );

		// Seed the last valid selection from any pre-checked swatch.
		document.querySelectorAll( '.ivsw-swatch-group' ).forEach( function ( group ) {
			const checked = group.querySelector( '.ivsw-radio:checked' );
			if ( checked && ! isUnavailable( checked ) ) {
				lastValid.set( group, checked );
			}
		} );

		// Pre-create each form's live region so later announcements are reliable
		// (some screen readers ignore text set into a region added the same tick).
		document.querySelectorAll( '.variations_form' ).forEach( function ( form ) {
			liveRegionFor( form );
		} );

		// WooCommerce fires these as jQuery custom events (not native DOM
		// events), so they must be bound through jQuery.
		$( document.body ).on(
			'woocommerce_update_variation_values reset_data',
			'.variations_form',
			function () {
				syncForm( this, true );
			}
		);

		// Initial pass (no announcement), in case WooCommerce already settled
		// before we bound.
		document.querySelectorAll( '.variations_form' ).forEach( function ( form ) {
			syncForm( form, false );
		} );
	} );
} )( jQuery );
