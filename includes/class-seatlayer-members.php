<?php
/**
 * Signed-in WordPress users buy as themselves.
 *
 * @package SeatLayer
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells SeatLayer who is signed in to this site, on three addresses of its own:
 *
 * - `?seatlayer=pass` answers the seat map on a page with a short-lived pass for the
 *   visitor who is signed in, or 401 when nobody is.
 * - `?seatlayer=event&event=KEY` opens the event on the organizer's ticket site, with a
 *   signed-in visitor already signed in there.
 * - `?seatlayer=sign-in` sends someone to this site's sign-in page and then back to the
 *   event they came from. It is also the "Member login page" to save in SeatLayer.
 *
 * Who is signed in is only ever decided on these addresses, never while a page is
 * drawn, so a page cache can keep the pages themselves.
 *
 * A pass only buys. A sign-in on the ticket site also opens the tickets bought with the
 * same email address, and WordPress plugins such as WooCommerce sign people in before
 * they have checked it. So that sign-in needs an address whose owner has opened a link
 * sent to it.
 */
class SeatLayer_Members {

	const ROUTE = 'seatlayer';

	/** User meta: the email address this user has proved to be theirs. */
	const META_CONFIRMED = 'seatlayer_confirmed_email';

	/** User meta: who SeatLayer was last told this user is, and when. */
	const META_SENT = 'seatlayer_last_sent';

	/** Where to go after signing in, for sign-in pages that ignore `redirect_to`. */
	const COOKIE     = 'seatlayer_back';
	const COOKIE_TTL = 1800;

	/** The longest a sign-in on the ticket site lasts, in seconds. */
	const SESSION_TTL = 43200;

	const NAME_MAX = 200;

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'wp_loaded', array( __CLASS__, 'route' ) );
		add_action( 'template_redirect', array( __CLASS__, 'return_after_sign_in' ), 1 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 20, 3 );
		add_action( 'password_reset', array( __CLASS__, 'password_was_reset' ) );
		add_action( 'wp_logout', array( __CLASS__, 'sign_out' ) );
		add_action( 'delete_user', array( __CLASS__, 'sign_out' ) );
		add_action( 'set_user_role', array( __CLASS__, 'role_changed' ) );
		add_action( 'remove_user_role', array( __CLASS__, 'role_changed' ) );
	}

	/** The address the seat map asks for a pass. */
	public static function pass_url(): string {
		return add_query_arg( self::ROUTE, 'pass', home_url( '/' ) );
	}

	/**
	 * The address that opens an event on the ticket site.
	 *
	 * @param string $event Event key.
	 */
	public static function event_url( string $event ): string {
		return add_query_arg(
			array(
				self::ROUTE => 'event',
				'event'     => rawurlencode( $event ),
			),
			home_url( '/' )
		);
	}

	/**
	 * The address that signs someone in and brings them back.
	 *
	 * @param string $back A page of this site to come back to. Leave it out for the
	 *                     address saved in SeatLayer, which adds its own.
	 */
	public static function sign_in_url( string $back = '' ): string {
		$url = add_query_arg( self::ROUTE, 'sign-in', home_url( '/' ) );
		return '' === $back ? $url : add_query_arg( 'back', rawurlencode( $back ), $url );
	}

	/**
	 * Answer this plugin's own addresses.
	 */
	public static function route(): void {
		// Nothing here changes on the visitor's word alone, so there is no form token to check.
		$route = self::query( self::ROUTE );
		if ( '' === $route ) {
			return;
		}

		// A cached page can still carry these addresses after the switch is turned off.
		if ( 'pass' === $route ) {
			self::answer_pass();
		} elseif ( 'event' === $route ) {
			self::open_event();
		} elseif ( 'sign-in' === $route ) {
			self::sign_in();
		}
	}

	/**
	 * `?seatlayer=pass`
	 */
	private static function answer_pass(): void {
		self::no_cache();

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : '';
		if ( 'post' !== $method ) {
			header( 'Allow: POST' );
			status_header( 405 );
			exit;
		}

		$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? strtolower( esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) ) : '';
		if ( '' !== $origin && SeatLayer_Settings::site_origin() !== $origin ) {
			status_header( 403 );
			exit;
		}

		$user = wp_get_current_user();
		if ( ! SeatLayer_Settings::members_on() || ! $user->exists() || '' === $user->user_email ) {
			status_header( 401 );
			exit;
		}

		$who  = self::fields( $user );
		$made = SeatLayer_API::post( '/v1/customer-passes', array( 'origin' => SeatLayer_Settings::site_origin() ) + $who );
		if ( ! $made['ok'] || empty( $made['body']['pass'] ) ) {
			status_header( 503 );
			exit;
		}

		// Without a member ID, signing out ends every sign-in of the email address: only its owner may do that.
		if ( isset( $who['memberId'] ) || self::email_confirmed( $user ) ) {
			self::remember( $user, $who );
		}
		wp_send_json(
			array(
				'pass'   => (string) $made['body']['pass'],
				'member' => ! empty( $made['body']['member'] ),
				'email'  => $who['email'],
				'name'   => isset( $who['name'] ) ? $who['name'] : '',
			)
		);
	}

	/**
	 * `?seatlayer=event&event=KEY`
	 */
	private static function open_event(): void {
		self::no_cache();

		$event = self::query( 'event' );
		if ( 1 !== preg_match( '/^[A-Za-z0-9._-]{1,128}$/', $event ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		$page = SeatLayer_Settings::event_page( $event );
		$user = wp_get_current_user();
		if ( ! SeatLayer_Settings::members_on() || ! $user->exists() || ! self::email_confirmed( $user ) ) {
			self::leave( $page );
		}

		// Without a sign-in link the event still opens, and sells to a guest.
		$link = self::ticket_site_link( $user, '/' . $event );
		self::leave( '' === $link ? $page : $link );
	}

	/**
	 * `?seatlayer=sign-in`, with `seatlayer_return` from the ticket site or `back` from this one.
	 */
	private static function sign_in(): void {
		self::no_cache();
		if ( ! SeatLayer_Settings::members_on() ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		$return = self::address( 'seatlayer_return' );
		if ( '' !== $return && '/' === $return[0] ) {
			$here = add_query_arg( 'seatlayer_return', rawurlencode( $return ), self::sign_in_url() );
		} else {
			$return = '';
			$back   = self::address( 'back' );
			$back   = wp_validate_redirect( '' === $back ? (string) wp_get_referer() : $back, home_url( '/' ) );
			$here   = self::sign_in_url( $back );
		}

		$code = self::query( 'confirm' );
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			if ( '' !== $code ) {
				$here = add_query_arg( 'confirm', rawurlencode( $code ), $here );
			}
			self::set_cookie( $here );
			self::leave( SeatLayer_Settings::sign_in_page( $here ) );
		}

		self::set_cookie( '' );
		if ( '' === $return ) {
			wp_safe_redirect( $back );
			exit;
		}
		if ( ! self::email_confirmed( $user, $code ) ) {
			self::ask_to_confirm( $user, $here );
		}

		$link = self::ticket_site_link( $user, $return );
		if ( '' === $link ) {
			self::message(
				__( 'Tickets are not available right now', 'seatlayer-seating-charts' ),
				esc_html__( 'Please try again in a few minutes.', 'seatlayer-seating-charts' ),
				503
			);
		}
		self::leave( $link );
	}

	/**
	 * A one-time link that opens the ticket site with this user signed in, or an empty string.
	 *
	 * @param WP_User $user User.
	 * @param string  $path Path on the ticket site.
	 */
	private static function ticket_site_link( WP_User $user, string $path ): string {
		$who  = self::fields( $user );
		$made = SeatLayer_API::post( '/v1/customer-handoffs', array( 'returnPath' => $path ) + $who );
		if ( ! $made['ok'] || empty( $made['body']['url'] ) ) {
			return '';
		}
		self::remember( $user, $who );
		return (string) $made['body']['url'];
	}

	/**
	 * Who this user is to SeatLayer.
	 *
	 * @param WP_User $user User.
	 * @return array<string,string>
	 */
	public static function fields( WP_User $user ): array {
		$name = trim( $user->first_name . ' ' . $user->last_name );
		// Many plugins show the username until someone gives a name. That is no name for a ticket.
		if ( '' === $name && $user->display_name !== $user->user_login ) {
			$name = trim( $user->display_name );
		}
		$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, self::NAME_MAX ) : substr( $name, 0, self::NAME_MAX );

		$who = array( 'email' => $user->user_email );
		if ( '' !== $name ) {
			$who['name'] = $name;
		}

		$member_id = self::member_id( $user );
		if ( '' !== $member_id ) {
			$who['memberId'] = $member_id;
		}
		return $who;
	}

	/**
	 * This user's member ID, or an empty string for someone who is not a member.
	 *
	 * @param WP_User $user User.
	 */
	public static function member_id( WP_User $user ): string {
		$roles     = SeatLayer_Settings::member_roles();
		$is_member = array() === $roles || array() !== array_intersect( $roles, (array) $user->roles );

		/**
		 * Filters the member ID SeatLayer puts on this user's orders.
		 *
		 * Return an empty string for someone who is signed in but not a member: they can
		 * buy every event that is not for members only. An ID has 1 to 64 letters, digits
		 * or `. _ : @ -`, and should never change for a person.
		 *
		 * @param string  $member_id The WordPress user ID, or an empty string.
		 * @param WP_User $user      The signed-in user.
		 */
		$member_id = (string) apply_filters( 'seatlayer_member_id', $is_member ? (string) $user->ID : '', $user );
		return 1 === preg_match( '/^[A-Za-z0-9._:@-]{1,64}$/', $member_id ) ? $member_id : '';
	}

	/**
	 * Whether this user has proved that their current email address is theirs.
	 *
	 * @param WP_User $user User.
	 * @param string  $code The code from a confirmation link, if they just opened one.
	 */
	public static function email_confirmed( WP_User $user, string $code = '' ): bool {
		if ( '' === $user->user_email ) {
			return false;
		}
		if ( '' !== $code && hash_equals( self::code( $user ), $code ) ) {
			update_user_meta( $user->ID, self::META_CONFIRMED, $user->user_email );
		}

		$confirmed = SeatLayer_Settings::emails_are_checked()
			|| get_user_meta( $user->ID, self::META_CONFIRMED, true ) === $user->user_email;

		/**
		 * Filters whether a signed-in user's email address is known to be theirs.
		 *
		 * @param bool    $confirmed Whether it is confirmed.
		 * @param WP_User $user      The signed-in user.
		 */
		return (bool) apply_filters( 'seatlayer_email_confirmed', $confirmed, $user );
	}

	/**
	 * The code in the confirmation link for this user and this email address.
	 *
	 * @param WP_User $user User.
	 */
	private static function code( WP_User $user ): string {
		return hash_hmac( 'sha256', 'seatlayer|' . $user->ID . '|' . $user->user_email, wp_salt() );
	}

	/**
	 * Whoever sets a password through the link WordPress emails them has read that address's mail.
	 *
	 * @param WP_User $user User.
	 */
	public static function password_was_reset( $user ): void {
		if ( $user instanceof WP_User ) {
			update_user_meta( $user->ID, self::META_CONFIRMED, $user->user_email );
		}
	}

	/**
	 * Email the confirmation link, at most once in five minutes, and say so.
	 *
	 * @param WP_User $user User.
	 * @param string  $here The address the link comes back to.
	 */
	private static function ask_to_confirm( WP_User $user, string $here ): void {
		$waiting = 'seatlayer_confirm_' . $user->ID;
		if ( ! get_transient( $waiting ) ) {
			set_transient( $waiting, 1, 5 * MINUTE_IN_SECONDS );
			$link = add_query_arg( 'confirm', self::code( $user ), $here );
			wp_mail(
				$user->user_email,
				/* translators: %s: site name. */
				sprintf( __( '[%s] Confirm your email address', 'seatlayer-seating-charts' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				__( 'Open this link to confirm your email address and go on to your tickets:', 'seatlayer-seating-charts' ) . "\n\n" . $link
			);
		}

		$text = esc_html(
			sprintf(
				/* translators: %s: email address. */
				__( 'We sent an email to %s. Open the link in it to go on to your tickets. You do this only once.', 'seatlayer-seating-charts' ),
				$user->user_email
			)
		);
		self::message( __( 'Check your email', 'seatlayer-seating-charts' ), $text );
	}

	/**
	 * After signing in anywhere on this site, go on to where Sign in was pressed.
	 */
	public static function return_after_sign_in(): void {
		$target = self::cookie_target();
		if ( '' === $target || ! is_user_logged_in() ) {
			return;
		}
		self::no_cache();
		self::set_cookie( '' );
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * The same for wp-login.php, which would otherwise open the profile page.
	 *
	 * @param string           $redirect  Where WordPress would go.
	 * @param string           $requested The `redirect_to` it was given.
	 * @param WP_User|WP_Error $user      The user, or why the sign-in failed.
	 */
	public static function login_redirect( $redirect, $requested, $user ) {
		$target = self::cookie_target();
		return '' !== $target && $user instanceof WP_User ? $target : $redirect;
	}

	/**
	 * End this user's sign-in on the ticket site, and any pass that is still open.
	 *
	 * @param mixed $user_id User ID.
	 */
	public static function sign_out( $user_id ): void {
		$sent = get_user_meta( (int) $user_id, self::META_SENT, true );
		if ( ! is_array( $sent ) || empty( $sent['who'] ) ) {
			return;
		}
		delete_user_meta( (int) $user_id, self::META_SENT );
		if ( (int) $sent['at'] + self::SESSION_TTL > time() ) {
			SeatLayer_API::post( '/v1/customer-handoffs/revoke', (array) $sent['who'], 5 );
		}
	}

	/**
	 * A user who stops being a member is signed out of the ticket site.
	 *
	 * @param mixed $user_id User ID.
	 */
	public static function role_changed( $user_id ): void {
		$sent = get_user_meta( (int) $user_id, self::META_SENT, true );
		if ( ! is_array( $sent ) || empty( $sent['who']['memberId'] ) ) {
			return;
		}
		$user = get_userdata( (int) $user_id );
		if ( $user && '' === self::member_id( $user ) ) {
			self::sign_out( $user_id );
		}
	}

	/**
	 * Keep who SeatLayer was told this user is, so that signing out can end it.
	 *
	 * @param WP_User              $user User.
	 * @param array<string,string> $who  The fields that were sent.
	 */
	private static function remember( WP_User $user, array $who ): void {
		$who  = isset( $who['memberId'] ) ? array( 'memberId' => $who['memberId'] ) : array( 'email' => $who['email'] );
		$sent = get_user_meta( $user->ID, self::META_SENT, true );
		// A busy buyer asks for several passes: one write in ten minutes is enough.
		if ( is_array( $sent ) && isset( $sent['who'], $sent['at'] ) && $sent['who'] === $who && (int) $sent['at'] > time() - 600 ) {
			return;
		}
		update_user_meta(
			$user->ID,
			self::META_SENT,
			array(
				'who' => $who,
				'at'  => time(),
			)
		);
	}

	/**
	 * A text parameter of this request, or an empty string.
	 *
	 * @param string $name Parameter name.
	 */
	private static function query( string $name ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
	}

	/**
	 * The same for an address, which keeps its percent signs. Callers check where it leads.
	 *
	 * @param string $name Parameter name.
	 */
	private static function address( string $name ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? esc_url_raw( wp_unslash( $_GET[ $name ] ) ) : '';
	}

	/**
	 * Remember where to go after signing in, or forget it.
	 *
	 * @param string $target Address on this site, or an empty string.
	 */
	private static function set_cookie( string $target ): void {
		if ( '' === $target && ! isset( $_COOKIE[ self::COOKIE ] ) ) {
			return;
		}
		setcookie(
			self::COOKIE,
			$target,
			array(
				'expires'  => '' === $target ? 1 : time() + self::COOKIE_TTL,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		unset( $_COOKIE[ self::COOKIE ] );
	}

	/**
	 * The remembered address, only ever this plugin's own sign-in address.
	 */
	private static function cookie_target(): string {
		if ( empty( $_COOKIE[ self::COOKIE ] ) || ! is_string( $_COOKIE[ self::COOKIE ] ) || ! SeatLayer_Settings::members_on() ) {
			return '';
		}
		$target = esc_url_raw( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
		return 0 === strpos( $target, self::sign_in_url() ) ? $target : '';
	}

	/**
	 * No cache may keep an answer that depends on who is signed in.
	 */
	private static function no_cache(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// Read by the page cache plugins, so it carries their name and not ours.
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		nocache_headers();
		header( 'Cache-Control: no-store, private' );
	}

	/**
	 * Go to an address that may be on another site.
	 *
	 * @param string $url An address this plugin built or SeatLayer answered with.
	 */
	private static function leave( string $url ): void {
		wp_redirect( $url, 303 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * A short page with one message.
	 *
	 * @param string $title  Title.
	 * @param string $html   Escaped text.
	 * @param int    $status HTTP status.
	 */
	private static function message( string $title, string $html, int $status = 200 ): void {
		wp_die(
			'<h1>' . esc_html( $title ) . '</h1><p>' . $html . '</p>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $title ),
			array( 'response' => (int) $status )
		);
	}
}
