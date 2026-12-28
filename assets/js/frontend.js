/**
 * Mounts a SeatLayer picker into every `.seatlayer-chart` container on the page.
 *
 * The whole buyer flow after seat selection is SeatLayer's, not WordPress's. The
 * widget creates the hold and collects payment on this page itself, through the
 * organizer's own payment account.
 *
 * So this file is a mount shim, and deliberately nothing more — no cart, no order
 * state, no price arithmetic. Those all belong to the side that can be trusted
 * with them.
 *
 * Configuration arrives on a `data-seatlayer` attribute rather than an inline
 * script tag, so the plugin emits no inline JavaScript and works on sites with a
 * strict Content-Security-Policy. The API address is a site setting and arrives
 * on this script's own tag.
 */
(function () {
	'use strict';

	/** Marks a container as handled so a re-run cannot double-mount. */
	var MOUNTED = 'seatlayerMounted';

	/** Where a chart connects when the script tag does not say otherwise. */
	var DEFAULT_API = 'https://api.seatlayer.io';

	/**
	 * The API address from this script's own tag. `currentScript` is empty when an
	 * optimizer delays or combines scripts, so the tag is then looked up.
	 */
	function readApiBase() {
		var tag = document.currentScript;
		if ( ! tag || ! tag.getAttribute( 'data-seatlayer-api' ) ) {
			tag = document.querySelector( 'script[data-seatlayer-api]' );
		}
		return ( tag && tag.getAttribute( 'data-seatlayer-api' ) ) || DEFAULT_API;
	}

	var apiBase = readApiBase();

	function readConfig( node ) {
		var raw = node.getAttribute( 'data-seatlayer' );
		if ( ! raw ) {
			return null;
		}
		try {
			return JSON.parse( raw );
		} catch ( err ) {
			return null;
		}
	}

	/**
	 * A translated string from the server-side config, or an English fallback if
	 * this page was rendered by an older version of the plugin.
	 */
	function text( config, key, fallback ) {
		return ( config && config.i18n && config.i18n[ key ] ) || fallback;
	}

	function showError( node, message ) {
		// One error box per container. Without this, a page builder re-dispatching
		// `seatlayer:refresh` after a failed mount stacks the same message again
		// and again down the page.
		var existing = node.querySelector( ':scope > .seatlayer-error' );
		if ( existing ) {
			existing.textContent = message;
			return;
		}
		var box = document.createElement( 'div' );
		box.className = 'seatlayer-error';
		// textContent, not innerHTML: `message` can carry an event key that came
		// from post content.
		box.textContent = message;
		node.appendChild( box );
	}

	/**
	 * The pass of the member who is signed in to this site, or null for a guest.
	 *
	 * A POST, because no cache may answer it: a pass belongs to one person. When it
	 * fails, the picker goes on as for a guest.
	 */
	function askForPass( url ) {
		return fetch( url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { Accept: 'application/json' },
		} ).then( function ( res ) {
			if ( res.status === 401 ) {
				return null;
			}
			if ( ! res.ok ) {
				throw new Error( 'seatlayer_pass_' + res.status );
			}
			return res.json();
		} );
	}

	/**
	 * What tells this page's own ad tags of a sale, from SeatLayer's script; null while that is not here.
	 *
	 * Asked when a payment starts and when an order is paid, so the map never waits for that script.
	 */
	function salesOptions( event ) {
		var events = window.SeatLayerEvents;
		return events && typeof events.trackSales === 'function' ? events.trackSales( { event: event } ) : null;
	}

	/** A buyer back from the payment page can be told of the order before that script is here. */
	function reportSale( event, order ) {
		var sales = salesOptions( event );
		if ( sales ) {
			sales.onOrderConfirmed( order );
		} else if ( document.readyState !== 'complete' ) {
			window.addEventListener(
				'load',
				function () {
					sales = salesOptions( event );
					if ( sales ) {
						sales.onOrderConfirmed( order );
					}
				},
				{ once: true }
			);
		}
	}

	function mount( node ) {
		if ( node.dataset[ MOUNTED ] === '1' ) {
			return;
		}

		var config = readConfig( node );
		if ( ! config || ! config.event ) {
			return;
		}

		var sdk = window.seatlayer || window.seatmap;
		if ( ! sdk || typeof sdk.SeatPicker !== 'function' ) {
			showError(
				node,
				text(
					config,
					'sdkUnreachable',
					'Seating chart could not load. Check that cdn.seatlayer.io is reachable from this page.'
				)
			);
			return;
		}

		node.dataset[ MOUNTED ] = '1';

		var options = {
			container: node,
			event: config.event,
			apiBase: apiBase,
			maxSelection: config.maxSelection || 10,
			confirmSelection: true,
			/**
			 * Pay on THIS page. The widget asks the server which gateway the event
			 * uses and opens its checkout card over the map; the hold id travels
			 * only in request bodies, never in an address. An event that cannot
			 * take payment gets the widget's own card saying why, because no
			 * `onCheckout` or `onCheckoutUnavailable` is supplied here.
			 */
			checkout: 'hosted',
			/**
			 * Where a redirecting gateway sends the buyer back.
			 *
			 * `window.location.href` whole, not just the origin: the server keeps
			 * the URL verbatim, path and query included, and adds only its own
			 * outcome parameter, so existing query state survives. Read here rather
			 * than rendered by PHP because this container is cacheable (see
			 * normalize() in class-seatlayer-render.php).
			 *
			 * The server honours it only if this site's origin is declared under
			 * Embed domains on the SeatLayer account. An undeclared origin is
			 * ignored, not refused: the buyer finishes on SeatLayer's own page with
			 * the order. In-page gateways never navigate away, so it is inert for
			 * them.
			 */
			returnUrl: window.location.href,
			adSignals: function () {
				var sales = salesOptions( config.event );
				return sales && sales.adSignals();
			},
			onOrderConfirmed: function ( order ) {
				reportSale( config.event, order );
			},
		};

		if ( config.locale ) {
			options.locale = config.locale;
		}
		if ( config.currency ) {
			options.currency = config.currency;
		}

		if ( config.passUrl ) {
			options.customerPass = function () {
				return askForPass( config.passUrl );
			};
		}
		if ( config.signInUrl ) {
			options.onMemberLogin = function () {
				window.location.assign( config.signInUrl + '&back=' + encodeURIComponent( window.location.href ) );
			};
		}

		var picker = new sdk.SeatPicker( options );
		var rendered = picker.render();
		if ( rendered && typeof rendered.catch === 'function' ) {
			rendered.catch( function () {
				showError(
					node,
					text( config, 'chartFailed', 'This seating chart is unavailable right now.' )
				);
			} );
		}
	}

	function mountAll() {
		var nodes = document.querySelectorAll( '.seatlayer-chart' );
		for ( var i = 0; i < nodes.length; i++ ) {
			mount( nodes[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mountAll );
	} else {
		mountAll();
	}

	// Block themes and some page builders inject content after load, so a chart
	// can appear late. The mount guard makes re-running safe.
	document.addEventListener( 'seatlayer:refresh', mountAll );
} )();
