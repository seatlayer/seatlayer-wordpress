/**
 * The cookie choice handed over to the ticket site, against a browser's cookie rules.
 *
 * Repo-only: `export-ignore` in .gitattributes keeps it out of the plugin zip.
 *
 *     node tests/consent.js
 */
'use strict';

const assert = require( 'node:assert' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const source = fs.readFileSync( path.join( __dirname, '../assets/js/consent.js' ), 'utf8' );

/** Endings a browser takes no cookie for. */
const SHARED = [ 'com', 'uk', 'co.uk' ];

function visit( hostname, cookies = {} ) {
	const jar = new Map( Object.entries( cookies ) );
	const written = [];
	let changed;
	const document = {
		get cookie() {
			return [ ...jar ].map( ( [ name, value ] ) => `${ name }=${ value }` ).join( '; ' );
		},
		set cookie( line ) {
			const [ pair, ...rest ] = line.split( ';' );
			const [ name, value ] = pair.split( '=' );
			const its = Object.fromEntries( rest.map( ( part ) => part.split( '=' ) ) );
			if ( SHARED.includes( its.domain ) ) {
				return;
			}
			written.push( line );
			if ( its[ 'max-age' ] === '0' ) {
				jar.delete( name );
			} else {
				jar.set( name, value );
			}
		},
		addEventListener( name, listener ) {
			assert.equal( name, 'wp_listen_for_consent_change' );
			changed = listener;
		},
	};
	new Function( 'window', 'document', source )( { location: { hostname, protocol: 'https:' } }, document );
	return {
		written,
		value: () => jar.get( 'sl_consent' ),
		choose( statistics, marketing ) {
			jar.set( 'wp_consent_statistics', statistics );
			jar.set( 'wp_consent_marketing', marketing );
			changed();
		},
		forget() {
			jar.delete( 'wp_consent_statistics' );
			changed();
		},
	};
}

let count = 0;
function check( name, run ) {
	run();
	count++;
	console.log( `PASS  ${ name }` );
}

const YES = { wp_consent_statistics: 'allow', wp_consent_marketing: 'allow' };

check( 'nothing before the visitor has answered', () => {
	assert.deepEqual( visit( 'www.club.com' ).written, [] );
	assert.deepEqual( visit( 'www.club.com', { wp_consent_marketing: 'allow' } ).written, [] );
} );
check( 'an answer goes to the whole domain', () => {
	assert.deepEqual( visit( 'www.club.com', YES ).written, [ 'sl_consent=granted;domain=club.com;path=/;max-age=15552000;samesite=lax;secure' ] );
} );
check( 'and never to an ending many sites share', () => {
	const { written } = visit( 'www.club.co.uk', YES );
	assert.equal( written.length, 1 );
	assert.match( written[ 0 ], /;domain=club\.co\.uk;/ );
} );
check( 'one of the two refused: denied', () => {
	assert.equal( visit( 'club.com', { ...YES, wp_consent_marketing: 'deny' } ).value(), 'denied' );
} );
check( 'a changed mind is handed over at once', () => {
	const page = visit( 'www.club.com', YES );
	page.choose( 'deny', 'deny' );
	assert.equal( page.value(), 'denied' );
} );
check( 'an answer that is gone takes the cookie with it', () => {
	const page = visit( 'www.club.com', YES );
	page.forget();
	assert.equal( page.value(), undefined );
} );
check( 'written once, not on every page', () => {
	assert.deepEqual( visit( 'www.club.com', { ...YES, sl_consent: 'granted' } ).written, [] );
} );

console.log( `\nALL PASS (${ count })` );
