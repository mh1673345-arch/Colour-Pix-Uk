/**
 * Colourpix configurator.
 *
 * Implements the tier B interaction contract from docs/phase-2/03-ux-flows.md
 * section 2 and the price panel states from 04-component-library.md section 4.
 *
 * The one rule this file exists to enforce: the browser never computes,
 * guesses, caches or infers a price. It sends a configuration, it waits, and
 * it renders whatever the server says — including "no".
 *
 * Add to basket stays disabled until a validated price token is held, and is
 * disabled again the instant any input changes, because at that moment the
 * held price belongs to a configuration the customer is no longer asking for.
 */
( function () {
	'use strict';

	var config = window.colourpixConfig;

	if ( ! config || ! config.endpoint ) {
		return;
	}

	var root = document.querySelector( '.cpx-configurator' );

	if ( ! root ) {
		return;
	}

	var form = root.closest( 'form.cart' ) || root.parentElement;

	var el = {
		// Canonical millimetres. These are what post and what get priced.
		width: root.querySelector( '.cpx-configurator__width' ),
		depth: root.querySelector( '.cpx-configurator__depth' ),
		height: root.querySelector( '.cpx-configurator__height' ),
		// Display only. Never posted, never the source of truth.
		displayWidth: root.querySelector( '.cpx-configurator__display-width' ),
		displayDepth: root.querySelector( '.cpx-configurator__display-depth' ),
		displayHeight: root.querySelector( '.cpx-configurator__display-height' ),
		material: root.querySelector( '.cpx-configurator__material' ),
		print: root.querySelector( '.cpx-configurator__print' ),
		quantity: root.querySelector( '.cpx-configurator__quantity' ),
		unit: root.querySelector( '.cpx-configurator__unit' ),
		token: root.querySelector( '.cpx-configurator__token' ),
		total: root.querySelector( '.cpx-configurator__total' ),
		unitPrice: root.querySelector( '.cpx-configurator__unit-price' ),
		basis: root.querySelector( '.cpx-configurator__basis' ),
		panel: root.querySelector( '.cpx-configurator__panel' ),
		constraint: root.querySelector( '.cpx-configurator__constraint' ),
		constraintTitle: root.querySelector( '.cpx-configurator__constraint-title' ),
		constraintBody: root.querySelector( '.cpx-configurator__constraint-body' ),
		quote: root.querySelector( '.cpx-configurator__quote' ),
		reason: root.querySelector( '.cpx-configurator__reason' ),
		hint: root.querySelector( '.cpx-configurator__hint' )
	};

	var addToCart = form ? form.querySelector( 'button[type="submit"], .single_add_to_cart_button' ) : null;

	var strings = config.strings || {};
	var productId = parseInt( root.getAttribute( 'data-product' ), 10 );
	var tier = root.getAttribute( 'data-tier' );
	var requestId = 0;
	var debounceTimer = null;
	var expiryTimer = null;

	/* ---------------------------------------------------------------
	   Gate
	   --------------------------------------------------------------- */

	function lock( reason ) {
		if ( el.token ) {
			el.token.value = '';
		}

		if ( addToCart ) {
			addToCart.disabled = true;
			addToCart.setAttribute( 'aria-disabled', 'true' );
			addToCart.setAttribute( 'aria-describedby', 'cpx-addtocart-reason' );
		}

		if ( el.reason ) {
			el.reason.hidden = false;
			el.reason.textContent = reason || '';
		}

		if ( expiryTimer ) {
			window.clearTimeout( expiryTimer );
			expiryTimer = null;
		}
	}

	function unlock( token, expiresAt ) {
		if ( el.token ) {
			el.token.value = token;
		}

		if ( addToCart ) {
			addToCart.disabled = false;
			addToCart.removeAttribute( 'aria-disabled' );
			addToCart.removeAttribute( 'aria-describedby' );
		}

		if ( el.reason ) {
			el.reason.hidden = true;
		}

		scheduleExpiry( expiresAt );
	}

	/**
	 * A held price is held for a bounded time. When it lapses, the gate
	 * closes again and the configuration is re-priced, so the customer never
	 * submits against a price the server would refuse.
	 */
	function scheduleExpiry( expiresAt ) {
		if ( expiryTimer ) {
			window.clearTimeout( expiryTimer );
			expiryTimer = null;
		}

		if ( ! expiresAt ) {
			return;
		}

		var msRemaining = expiresAt * 1000 - Date.now();

		if ( msRemaining <= 0 ) {
			request();
			return;
		}

		expiryTimer = window.setTimeout( function () {
			lock( strings.expired || '' );
			request();
		}, msRemaining );
	}

	/* ---------------------------------------------------------------
	   Reading the form
	   --------------------------------------------------------------- */

	function selectedFinishes() {
		var boxes = root.querySelectorAll( '.cpx-configurator__finish input[type="checkbox"]:checked' );

		return Array.prototype.map.call( boxes, function ( box ) {
			return box.value;
		} );
	}

	function numberFrom( node ) {
		if ( ! node ) {
			return 0;
		}

		var value = parseFloat( node.value );

		return isNaN( value ) ? 0 : value;
	}

	/**
	 * Display unit. A presentation choice only — it never reaches the server.
	 */
	function displayUnit() {
		return 'in' === root.getAttribute( 'data-display-unit' ) ? 'in' : 'mm';
	}

	var AXES = [ 'width', 'depth', 'height' ];

	/**
	 * Push a typed display value into its canonical millimetre field.
	 */
	function syncCanonical( axis ) {
		var display = el[ 'display' + axis.charAt( 0 ).toUpperCase() + axis.slice( 1 ) ];
		var canonical = el[ axis ];

		if ( ! display || ! canonical ) {
			return;
		}

		var value = parseFloat( display.value );

		if ( isNaN( value ) || '' === display.value ) {
			canonical.value = '';
			return;
		}

		canonical.value = 'in' === displayUnit()
			? String( Math.round( value * 25.4 * 100 ) / 100 )
			: String( value );
	}

	/**
	 * Re-render the display fields from canonical millimetres.
	 *
	 * Always from canonical, never from what is currently displayed —
	 * converting the display is what drifts 90mm into 89mm.
	 */
	function renderDisplay() {
		var unit = displayUnit();

		AXES.forEach( function ( axis ) {
			var display = el[ 'display' + axis.charAt( 0 ).toUpperCase() + axis.slice( 1 ) ];
			var canonical = el[ axis ];

			if ( ! display || ! canonical ) {
				return;
			}

			if ( '' === canonical.value ) {
				display.value = '';
				return;
			}

			var mm = parseFloat( canonical.value );

			if ( isNaN( mm ) ) {
				display.value = '';
				return;
			}

			display.value = 'in' === unit ? ( mm / 25.4 ).toFixed( 1 ) : String( Math.round( mm * 100 ) / 100 );

			var minMm = parseFloat( display.getAttribute( 'data-min-mm' ) || '0' );
			var maxMm = parseFloat( display.getAttribute( 'data-max-mm' ) || '0' );

			if ( minMm > 0 ) {
				display.min = 'in' === unit ? ( minMm / 25.4 ).toFixed( 1 ) : String( minMm );
			}

			if ( maxMm > 0 ) {
				display.max = 'in' === unit ? ( maxMm / 25.4 ).toFixed( 1 ) : String( maxMm );
			}
		} );
	}

	function payload() {
		return {
			product_id: productId,
			width: numberFrom( el.width ),
			depth: numberFrom( el.depth ),
			height: numberFrom( el.height ),
			// Always millimetres. The display unit is not the server's concern.
			unit: 'mm',
			material: el.material ? el.material.value : '',
			print: el.print ? el.print.value : '',
			finishes: selectedFinishes(),
			quantity: parseInt( numberFrom( el.quantity ), 10 ) || 0,
			market: config.market
		};
	}

	function isComplete() {
		var data = payload();

		if ( data.quantity <= 0 ) {
			return false;
		}

		// Tier A posts canonical millimetres resolved from the chosen size.
		return data.width > 0 && data.depth > 0 && data.height > 0;
	}

	/* ---------------------------------------------------------------
	   Rendering
	   --------------------------------------------------------------- */

	function showPending() {
		if ( el.constraint ) {
			el.constraint.hidden = true;
		}

		if ( el.basis ) {
			el.basis.hidden = true;
		}

		if ( el.total ) {
			el.total.innerHTML = '<span class="cpx-pending"><span class="cpx-spinner" aria-hidden="true"></span>' +
				escapeHtml( strings.validating || '' ) + '</span>';
		}

		if ( el.unitPrice ) {
			el.unitPrice.textContent = strings.serverSays || '';
		}
	}

	function showPriced( data ) {
		var display = data.display || {};

		if ( el.constraint ) {
			el.constraint.hidden = true;
		}

		if ( el.total ) {
			el.total.textContent = display.total || '';
		}

		if ( el.unitPrice ) {
			el.unitPrice.textContent = format( strings.perUnit, display.unit_price || '', display.quantity || '' );
		}

		renderBasis( data.basis );
		unlock( data.token, display.expires_at );
	}

	function renderBasis( basis ) {
		if ( ! el.basis ) {
			return;
		}

		if ( ! basis || ! basis.length ) {
			el.basis.hidden = true;
			el.basis.textContent = '';
			return;
		}

		var html = '';

		basis.forEach( function ( row ) {
			html += '<div class="cpx-basis__row"><span>' + escapeHtml( row.label || '' ) +
				'</span><span>' + escapeHtml( String( row.amount == null ? '' : row.amount ) ) + '</span></div>';
		} );

		el.basis.innerHTML = html;
		el.basis.hidden = false;
	}

	/**
	 * The unsupported path.
	 *
	 * No price, no clamped dimension, no substituted option. The constraint
	 * that failed is named, and the quote route carries the configuration so
	 * nothing the customer entered is thrown away.
	 */
	function showConstraint( data ) {
		if ( el.total ) {
			el.total.textContent = '—';
		}

		if ( el.unitPrice ) {
			el.unitPrice.textContent = strings.needsPrice || '';
		}

		if ( el.basis ) {
			el.basis.hidden = true;
		}

		if ( el.constraint ) {
			el.constraint.hidden = false;
		}

		if ( el.constraintTitle ) {
			el.constraintTitle.textContent = titleFor( data.status );
		}

		if ( el.constraintBody ) {
			el.constraintBody.textContent = data.constraint || '';
		}

		if ( el.quote ) {
			el.quote.textContent = strings.quoteCta || '';
			el.quote.setAttribute( 'href', quoteUrl() );
		}

		lock( data.constraint || '' );
	}

	function titleFor( status ) {
		if ( 'quote_only' === status ) {
			return strings.quoteCta || '';
		}

		return strings.reviewNeeded || '';
	}

	function quoteUrl() {
		var data = payload();
		var params = [
			'product=' + encodeURIComponent( String( productId ) ),
			'width=' + encodeURIComponent( String( data.width ) ),
			'depth=' + encodeURIComponent( String( data.depth ) ),
			'height=' + encodeURIComponent( String( data.height ) ),
			'unit=' + encodeURIComponent( data.unit ),
			'quantity=' + encodeURIComponent( String( data.quantity ) )
		];

		if ( data.material ) {
			params.push( 'material=' + encodeURIComponent( data.material ) );
		}

		return ( config.quoteUrl || '' ) + '?' + params.join( '&' );
	}

	function showError( message ) {
		if ( el.total ) {
			el.total.textContent = '—';
		}

		if ( el.unitPrice ) {
			el.unitPrice.textContent = message;
		}

		if ( el.basis ) {
			el.basis.hidden = true;
		}

		lock( message );
	}

	/* ---------------------------------------------------------------
	   The request
	   --------------------------------------------------------------- */

	function request() {
		if ( ! isComplete() ) {
			lock( strings.needsPrice || '' );

			if ( el.total ) {
				el.total.textContent = '—';
			}

			if ( el.unitPrice ) {
				el.unitPrice.textContent = strings.needsPrice || '';
			}

			return;
		}

		// Any in-flight price belongs to a configuration that is now stale.
		lock( strings.validating || '' );
		showPending();

		requestId += 1;
		var thisRequest = requestId;

		var headers = { 'Content-Type': 'application/json' };

		if ( config.nonce ) {
			headers['X-WP-Nonce'] = config.nonce;
		}

		window.fetch( config.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: headers,
			body: JSON.stringify( payload() )
		} ).then( function ( response ) {
			return response.json().then( function ( body ) {
				return { ok: response.ok, status: response.status, body: body };
			} );
		} ).then( function ( result ) {
			// A slower earlier response must never overwrite a newer one.
			if ( thisRequest !== requestId ) {
				return;
			}

			if ( 429 === result.status ) {
				showError( strings.rateLimited || '' );
				return;
			}

			if ( ! result.ok || ! result.body ) {
				showError( strings.unreachable || '' );
				return;
			}

			if ( result.body.purchasable ) {
				showPriced( result.body );
				return;
			}

			showConstraint( result.body );
		} ).catch( function () {
			if ( thisRequest !== requestId ) {
				return;
			}

			showError( strings.unreachable || '' );
		} );
	}

	function schedule() {
		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
		}

		// Close the gate immediately; the price in view no longer applies.
		lock( strings.validating || '' );

		debounceTimer = window.setTimeout( request, 400 );
	}

	/* ---------------------------------------------------------------
	   Wiring
	   --------------------------------------------------------------- */

	function pressGroup( button, selector ) {
		var group = button.closest( '[role="group"]' );

		if ( ! group ) {
			return;
		}

		group.querySelectorAll( selector ).forEach( function ( other ) {
			other.setAttribute( 'aria-pressed', 'false' );
		} );

		button.setAttribute( 'aria-pressed', 'true' );
	}

	root.addEventListener( 'click', function ( event ) {
		var size = event.target.closest( '.cpx-configurator__size' );

		if ( size ) {
			pressGroup( size, '.cpx-configurator__size' );

			if ( el.width ) {
				el.width.value = size.getAttribute( 'data-width' );
			}

			if ( el.depth ) {
				el.depth.value = size.getAttribute( 'data-depth' );
			}

			if ( el.height ) {
				el.height.value = size.getAttribute( 'data-height' );
			}

			renderDisplay();
			schedule();
			return;
		}

		var option = event.target.closest( '.cpx-configurator__option' );

		if ( option ) {
			pressGroup( option, '.cpx-configurator__option' );

			var field = option.getAttribute( 'data-field' );
			var hidden = root.querySelector( '.cpx-configurator__' + field );

			if ( hidden ) {
				hidden.value = option.getAttribute( 'data-value' );
			}

			schedule();
			return;
		}

		var tierButton = event.target.closest( '.cpx-configurator__tier' );

		if ( tierButton ) {
			pressGroup( tierButton, '.cpx-configurator__tier' );

			if ( el.quantity ) {
				el.quantity.value = tierButton.getAttribute( 'data-quantity' );
			}

			schedule();
			return;
		}

		var unitButton = event.target.closest( '.cpx-configurator__unit-btn' );

		if ( unitButton ) {
			switchUnit( unitButton.getAttribute( 'data-unit' ) );
			pressGroup( unitButton, '.cpx-configurator__unit-btn' );
			schedule();
		}
	} );

	/**
	 * Switching unit changes only what is shown.
	 *
	 * The canonical millimetres are untouched, so the configuration the
	 * server prices is identical before and after. Nothing is converted and
	 * converted back, which is what drifted 90mm into 89mm.
	 */
	function switchUnit( next ) {
		if ( ! next || next === displayUnit() ) {
			return;
		}

		root.setAttribute( 'data-display-unit', next );
		renderDisplay();
	}

	root.addEventListener( 'input', function ( event ) {
		var field = event.target;

		AXES.forEach( function ( axis ) {
			if ( field === el[ 'display' + axis.charAt( 0 ).toUpperCase() + axis.slice( 1 ) ] ) {
				syncCanonical( axis );
			}
		} );

		if ( field.closest( '.cpx-field' ) || field.closest( '.cpx-configurator__finish' ) ) {
			schedule();
		}
	} );

	root.addEventListener( 'change', function ( event ) {
		if ( 'checkbox' === event.target.type ) {
			schedule();
		}

		/*
		 * Reveal the file input only when the customer opts to attach now.
		 * The field is in the form either way; hiding it keeps the choice
		 * from looking like two things to fill in.
		 */
		if ( event.target.name === 'cpx_artwork_timing' ) {
			var artwork = root.querySelector( '.cpx-configurator__artwork' );

			if ( artwork ) {
				artwork.hidden = 'pre-order' !== event.target.value;
			}
		}
	} );

	/**
	 * Last line of defence.
	 *
	 * The server refuses an add-to-cart without a valid token anyway, but
	 * letting the form submit only to bounce back with a notice is a poor
	 * way to find out.
	 */
	if ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! el.token || '' === el.token.value ) {
				event.preventDefault();
				lock( strings.needsPrice || '' );

				if ( el.panel && el.panel.scrollIntoView ) {
					el.panel.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				}
			}
		} );
	}

	/* ---------------------------------------------------------------
	   Helpers
	   --------------------------------------------------------------- */

	function escapeHtml( value ) {
		var div = document.createElement( 'div' );
		div.textContent = value;
		return div.innerHTML;
	}

	function format( template, a, b ) {
		if ( ! template ) {
			return '';
		}

		return template.replace( '%1$s', a ).replace( '%2$s', b );
	}

	/* ---------------------------------------------------------------
	   Start closed
	   --------------------------------------------------------------- */

	lock( strings.needsPrice || '' );

	/*
	 * Tier A ships with a size pre-selected in the markup, but its canonical
	 * millimetres live on the button rather than in the hidden fields. Apply
	 * them before the first request, or the page loads looking unconfigured
	 * when it is not.
	 */
	var preselected = root.querySelector( '.cpx-configurator__size[aria-pressed="true"]' );

	if ( preselected ) {
		if ( el.width ) {
			el.width.value = preselected.getAttribute( 'data-width' );
		}

		if ( el.depth ) {
			el.depth.value = preselected.getAttribute( 'data-depth' );
		}

		if ( el.height ) {
			el.height.value = preselected.getAttribute( 'data-height' );
		}
	}

	renderDisplay();

	if ( isComplete() ) {
		request();
	}
}() );
