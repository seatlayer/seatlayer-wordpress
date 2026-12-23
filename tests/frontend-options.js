/**
 * Executes the plugin's real frontend.js against a stub SDK and a minimal DOM,
 * to assert what options a SeatPicker is actually constructed with.
 *
 * Repo-only: `export-ignore` in .gitattributes keeps it out of the plugin zip.
 *
 *     node tests/frontend-options.js
 *
 * No WordPress, no browser, no jsdom — frontend.js only touches a handful of DOM
 * methods, so stubbing exactly those keeps the thing that is verified the REAL
 * file rather than a copy of it that can drift.
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );

const SRC = path.resolve( __dirname, '..', 'assets', 'js', 'frontend.js' );

let fail = 0;
function ok( label, actual, expected ) {
	const pass = actual === expected;
	if ( ! pass ) fail++;
	console.log(
		`${ pass ? 'PASS' : 'FAIL' }  ${ label.padEnd( 58 ) } got ${ JSON.stringify( actual ) }`
	);
}

function makeNode( config ) {
	const children = [];
	return {
		dataset: {},
		children,
		getAttribute: ( n ) =>
			n === 'data-seatlayer' ? JSON.stringify( config ) : null,
		querySelector: () => children.find( ( c ) => c.className === 'seatlayer-error' ) || null,
		appendChild: ( c ) => children.push( c ),
	};
}

/**
 * Run frontend.js once with one chart node on the page, and return the options
 * the SDK was constructed with (or null if it never was).
 */
function run( config, { withSdk = true, tagApi = 'https://api.seatlayer.io', currentScript = true } = {} ) {
	const node = makeNode( config );
	const scriptTag = { getAttribute: ( n ) => ( n === 'data-seatlayer-api' ? tagApi : null ) };
	let captured = null;

	const win = {
		location: {
			href: 'https://shop.example.com/tickets/?utm_source=news#seats',
			assign: () => {},
		},
	};
	if ( withSdk ) {
		win.seatlayer = {
			SeatPicker: function ( options ) {
				captured = options;
				this.render = () => ( { catch: () => {} } );
			},
		};
	}

	const doc = {
		readyState: 'complete',
		currentScript: currentScript ? scriptTag : null,
		querySelector: ( sel ) =>
			sel === 'script[data-seatlayer-api]' && tagApi ? scriptTag : null,
		querySelectorAll: ( sel ) => ( sel === '.seatlayer-chart' ? [ node ] : [] ),
		addEventListener: () => {},
		createElement: () => ( { className: '', textContent: '' } ),
	};

	// frontend.js reads `window` and `document` as free variables.
	const fn = new Function( 'window', 'document', fs.readFileSync( SRC, 'utf8' ) );
	fn( win, doc );

	return { options: captured, node, href: win.location.href };
}

const BASE = {
	event: 'summer-fest',
	maxSelection: 4,
	i18n: {},
};

/* ---- checkout is always on this page, and the return is this exact page ---- */
{
	const { options, href } = run( { ...BASE } );
	ok( 'checkout option is "hosted"', options.checkout, 'hosted' );
	ok( 'returnUrl === window.location.href', options.returnUrl, href );
	ok( 'returnUrl: query string survives verbatim', options.returnUrl.includes( '?utm_source=news' ), true );
	ok( 'returnUrl: path survives (not just the origin)', options.returnUrl.includes( '/tickets/' ), true );
}

/* ---- markup cached from an older plugin version cannot turn it off ---- */
{
	const { options, href } = run( {
		...BASE,
		hostedCheckout: false,
		appBase: 'https://app.seatlayer.io',
	} );
	ok( 'old config hostedCheckout:false: still "hosted"', options.checkout, 'hosted' );
	ok( 'old config hostedCheckout:false: returnUrl still sent', options.returnUrl, href );
}

/* ---- no host handlers: the widget's own card covers an event that cannot take payment ---- */
{
	const { options } = run( { ...BASE } );
	ok( 'no onCheckout handler', options.onCheckout, undefined );
	ok( 'no onCheckoutUnavailable handler', options.onCheckoutUnavailable, undefined );
}

/* ---- no hold id in any address: the plugin builds no checkout URL at all ---- */
{
	const source = fs.readFileSync( SRC, 'utf8' );
	ok( 'frontend.js has no "?hold=" URL', /[?&]hold=/.test( source ), false );
	ok( 'frontend.js never navigates', /location\.(assign|replace)\s*\(|location\.href\s*=[^=]/.test( source ), false );
}

/* ---- passthrough options still land ---- */
{
	const { options } = run( {
		...BASE,
		locale: 'de',
		currency: 'EUR',
	} );
	ok( 'locale forwarded', options.locale, 'de' );
	ok( 'currency forwarded', options.currency, 'EUR' );
	ok( 'maxSelection forwarded', options.maxSelection, 4 );
}

/* ---- the API address is a site setting on the script tag ---- */
{
	const own = 'https://api.example.test';
	ok( 'apiBase comes from the script tag', run( { ...BASE }, { tagApi: own } ).options.apiBase, own );
	ok(
		'apiBase: found when an optimizer hides currentScript',
		run( { ...BASE }, { tagApi: own, currentScript: false } ).options.apiBase,
		own
	);
	ok( 'apiBase: SeatLayer when no tag names one', run( { ...BASE }, { tagApi: null } ).options.apiBase, 'https://api.seatlayer.io' );
	ok(
		'apiBase: config from an older version does not change it',
		run( { ...BASE, apiBase: 'https://old.example.test' }, { tagApi: own } ).options.apiBase,
		own
	);
}

/* ---- no SDK on the page: error shown, and nothing constructed ---- */
{
	const { options, node } = run( { ...BASE }, { withSdk: false } );
	ok( 'SDK missing: no picker constructed', options, null );
	ok( 'SDK missing: one error box appended', node.children.length, 1 );
	ok( 'SDK missing: container NOT marked mounted', node.dataset.seatlayerMounted, undefined );
}

console.log( fail === 0 ? '\nALL PASS' : `\n${ fail } FAILURE(S)` );
process.exit( fail === 0 ? 0 : 1 );
