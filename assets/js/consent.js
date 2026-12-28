/**
 * Hands the visitor's cookie choice on this site over to the ticket site.
 *
 * The WP Consent API keeps the choice in cookies of this host only. A ticket site on the
 * same domain, such as tickets.example.com for www.example.com, can't read those. So the
 * answer is written once more for the whole domain: `sl_consent`, granted or denied.
 * Nothing is written before the visitor has answered, and it goes when the answer does.
 */
( function () {
	'use strict';

	var NAME = 'sl_consent';
	var KEPT = 180 * 24 * 60 * 60;

	function read( name ) {
		var all = document.cookie.split( ';' );
		for ( var i = 0; i < all.length; i++ ) {
			var cookie = all[ i ].trim();
			if ( cookie.indexOf( name + '=' ) === 0 ) {
				return cookie.slice( name.length + 1 );
			}
		}
		return '';
	}

	/** `granted` when both are allowed, or empty while one of them has no answer. */
	function answer() {
		var prefix = ( window.consent_api && window.consent_api.cookie_prefix ) || 'wp_consent';
		var statistics = read( prefix + '_statistics' );
		var marketing = read( prefix + '_marketing' );
		if ( ! statistics || ! marketing ) {
			return '';
		}
		return statistics === 'allow' && marketing === 'allow' ? 'granted' : 'denied';
	}

	function handOver() {
		var value = answer();
		if ( value === read( NAME ) ) {
			return;
		}

		var labels = window.location.hostname.split( '.' );
		var rest = ';path=/;max-age=' + ( value ? KEPT : 0 ) + ';samesite=lax' + ( window.location.protocol === 'https:' ? ';secure' : '' );
		// A browser refuses a cookie for an ending many sites share, such as co.uk. So the
		// first ending it takes is this site's own domain.
		for ( var i = labels.length - 2; i >= 0 && read( NAME ) !== value; i-- ) {
			document.cookie = NAME + '=' + value + ';domain=' + labels.slice( i ).join( '.' ) + rest;
		}
	}

	handOver();
	document.addEventListener( 'wp_listen_for_consent_change', handOver );
} )();
