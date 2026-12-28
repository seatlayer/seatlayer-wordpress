<?php
/**
 * Minimal WordPress stubs so the member rules can be exercised without a
 * WordPress install: who is a member, whose email address counts, and which
 * address a sign-in may come back to.
 *
 * Repo-only: `export-ignore` in .gitattributes keeps it out of the plugin zip.
 *
 *     php tests/members-logic.php
 */
declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ );

$GLOBALS['opts']    = array( 'seatlayer_sign_in' => 'wordpress' );
$GLOBALS['meta']    = array();
$GLOBALS['filters'] = array();

class WP_User {
	public $ID         = 7;
	public $user_login = 'ann';
	public $user_email = 'ann@example.com';
	public $first_name = '';
	public $last_name  = '';
	public $display_name = 'Ann L';
	public $roles      = array( 'subscriber' );
}

function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $k ] : $d; }
function get_user_meta( $id, $k, $single = false ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; }
function update_user_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; }
function apply_filters( $name, $value, ...$rest ) { return isset( $GLOBALS['filters'][ $name ] ) ? $GLOBALS['filters'][ $name ]( $value, ...$rest ) : $value; }
function add_action() {}
function add_filter() {}
function wp_salt() { return 'salt'; }
function wp_unslash( $v ) { return $v; }
function esc_url_raw( $u ) { return $u; }
function home_url( $path = '' ) { return 'https://club.example' . $path; }
function add_query_arg( $k, $v, $u ) { return $u . ( strpos( $u, '?' ) ? '&' : '?' ) . "$k=$v"; }

require __DIR__ . '/../includes/class-seatlayer-settings.php';
require __DIR__ . '/../includes/class-seatlayer-members.php';

$fail = 0;
function ok( string $label, $actual, $expected ): void {
	global $fail;
	$pass = $actual === $expected;
	if ( ! $pass ) { $fail++; }
	printf( "%s  %-58s got %s\n", $pass ? 'PASS' : 'FAIL', $label, json_encode( $actual ) );
}

$ann = new WP_User();

/* ---- who is a member ---- */
ok( 'no roles chosen: everyone signed in', SeatLayer_Members::member_id( $ann ), '7' );
$GLOBALS['opts']['seatlayer_member_roles'] = array( 'member' );
ok( 'a role that is not chosen: no member', SeatLayer_Members::member_id( $ann ), '' );
ok( 'no member: nothing is said about an ID', SeatLayer_Members::fields( $ann ), array( 'email' => 'ann@example.com', 'name' => 'Ann L' ) );
$ann->display_name = 'ann';
ok( 'the username is no name for a ticket', SeatLayer_Members::fields( $ann ), array( 'email' => 'ann@example.com' ) );
$ann->roles = array( 'subscriber', 'member' );
ok( 'one chosen role is enough', SeatLayer_Members::member_id( $ann ), '7' );
$GLOBALS['filters']['seatlayer_member_id'] = static function () { return 'M-0042'; };
ok( 'the site can use its own ID', SeatLayer_Members::member_id( $ann ), 'M-0042' );
$GLOBALS['filters']['seatlayer_member_id'] = static function () { return 'not an id!'; };
ok( 'an ID SeatLayer would refuse is left out', SeatLayer_Members::member_id( $ann ), '' );
unset( $GLOBALS['filters']['seatlayer_member_id'] );
$ann->first_name = 'Ann';
$ann->last_name  = 'Lee';
ok( 'the full name, when there is one', SeatLayer_Members::fields( $ann ), array( 'email' => 'ann@example.com', 'name' => 'Ann Lee', 'memberId' => '7' ) );

/* ---- whose email address counts ---- */
ok( 'a new account: not confirmed', SeatLayer_Members::email_confirmed( $ann ), false );
ok( 'a wrong code: not confirmed', SeatLayer_Members::email_confirmed( $ann, 'x' ), false );
$code = hash_hmac( 'sha256', 'seatlayer|7|ann@example.com', 'salt' );
ok( 'the code from the email: confirmed', SeatLayer_Members::email_confirmed( $ann, $code ), true );
ok( 'and it stays confirmed', SeatLayer_Members::email_confirmed( $ann ), true );
$ann->user_email = 'someone.else@example.com';
ok( 'a changed address: not confirmed', SeatLayer_Members::email_confirmed( $ann ), false );
ok( 'the old code does not confirm the new address', SeatLayer_Members::email_confirmed( $ann, $code ), false );
SeatLayer_Members::password_was_reset( $ann );
ok( 'a password set by email confirms it', SeatLayer_Members::email_confirmed( $ann ), true );
$ann->user_email = 'third@example.com';
$GLOBALS['opts']['seatlayer_emails_checked'] = '1';
ok( 'the site checks addresses itself: confirmed', SeatLayer_Members::email_confirmed( $ann ), true );
$ann->user_email = '';
ok( 'no address at all: never', SeatLayer_Members::email_confirmed( $ann ), false );

/* ---- where a sign-in may come back to ---- */
$target = SeatLayer_Members::sign_in_url( 'https://club.example/gala/' );
$_COOKIE['seatlayer_back'] = $target;
ok( 'after signing in: on to the event', SeatLayer_Members::login_redirect( '/wp-admin/', '', $ann ), $target );
ok( 'a failed sign-in goes nowhere new', SeatLayer_Members::login_redirect( '/wp-admin/', '', null ), '/wp-admin/' );
$_COOKIE['seatlayer_back'] = 'https://evil.example/?seatlayer=sign-in';
ok( 'another address in the cookie is ignored', SeatLayer_Members::login_redirect( '/wp-admin/', '', $ann ), '/wp-admin/' );
$_COOKIE['seatlayer_back']            = $target;
$GLOBALS['opts']['seatlayer_sign_in'] = '';
ok( 'nobody signs in here: ignored', SeatLayer_Members::login_redirect( '/wp-admin/', '', $ann ), '/wp-admin/' );

echo 0 === $fail ? "\nALL PASS\n" : "\n$fail FAILURE(S)\n";
exit( 0 === $fail ? 0 : 1 );
