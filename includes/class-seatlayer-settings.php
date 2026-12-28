<?php
/**
 * Settings screen and stored options.
 *
 * @package SeatLayer
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings.
 *
 * Only ONE setting is a secret, and it is optional: a SeatLayer secret key that
 * lists the site's events in the block editor and, once the site sells to its
 * members, says who is signed in. The buyer widget itself is keyless (the event
 * key is the credential), so a site that sells to guests and is happy typing
 * event keys by hand never needs to store a credential here at all.
 *
 * The key is stored in wp_options, unless wp-config.php defines
 * SEATLAYER_SECRET_KEY. That is worth being honest about rather than implying more
 * protection than exists: anyone who can read the database or has admin access can
 * read it. It is therefore never sent to the browser, never rendered back into the
 * settings field, and the screen says plainly what the key can do.
 */
class SeatLayer_Settings {

	const OPTION_GROUP  = 'seatlayer_settings';
	const OPTION_KEY    = 'seatlayer_secret_key';
	const OPTION_API    = 'seatlayer_api_base';
	const DEFAULT_API   = 'https://api.seatlayer.io';
	const DEFAULT_APP   = 'https://app.seatlayer.io';

	const OPTION_MEMBERS = 'seatlayer_members';
	const OPTION_ROLES   = 'seatlayer_member_roles';
	const OPTION_SIGN_IN = 'seatlayer_sign_in_page';
	const OPTION_CHECKED = 'seatlayer_emails_checked';

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Whether wp-config.php sets the secret key, in place of the settings screen.
	 */
	public static function key_in_config(): bool {
		return defined( 'SEATLAYER_SECRET_KEY' ) && is_string( SEATLAYER_SECRET_KEY ) && '' !== trim( SEATLAYER_SECRET_KEY );
	}

	/**
	 * The secret key, or an empty string.
	 */
	public static function secret_key(): string {
		if ( self::key_in_config() ) {
			return trim( SEATLAYER_SECRET_KEY );
		}
		return self::saved_key();
	}

	/**
	 * The key saved on the settings screen, or an empty string.
	 */
	private static function saved_key(): string {
		$value = get_option( self::OPTION_KEY, '' );
		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * API base URL. Overridable for self-hosted or staging deployments.
	 */
	public static function api_base(): string {
		$value = get_option( self::OPTION_API, self::DEFAULT_API );
		$value = is_string( $value ) && '' !== trim( $value ) ? trim( $value ) : self::DEFAULT_API;
		return untrailingslashit( $value );
	}

	/**
	 * Where SeatLayer's own event pages and the button script are.
	 */
	public static function app_base(): string {
		/**
		 * Filters the address of SeatLayer's event pages. Only a SeatLayer test
		 * environment, with its own API URL, needs another one.
		 *
		 * @param string $app_base Address with no path.
		 */
		return untrailingslashit( (string) apply_filters( 'seatlayer_app_base', self::DEFAULT_APP ) );
	}

	/**
	 * An event's own page. It opens on the organizer's ticket site when they have one.
	 *
	 * @param string $event Event key.
	 */
	public static function event_page( string $event ): string {
		return self::app_base() . '/e/' . rawurlencode( $event ) . '?via=embed';
	}

	/**
	 * Whether signed-in visitors buy as themselves.
	 */
	public static function members_on(): bool {
		return '1' === (string) get_option( self::OPTION_MEMBERS, '' );
	}

	/**
	 * The roles that count as a member. None means everyone who is signed in.
	 *
	 * @return string[]
	 */
	public static function member_roles(): array {
		$roles = get_option( self::OPTION_ROLES, array() );
		return is_array( $roles ) ? array_values( array_filter( $roles, 'is_string' ) ) : array();
	}

	/**
	 * Whether this site checks every email address itself.
	 */
	public static function emails_are_checked(): bool {
		return '1' === (string) get_option( self::OPTION_CHECKED, '' );
	}

	/**
	 * This site's sign-in page.
	 *
	 * @param string $back Where to go afterwards.
	 */
	public static function sign_in_page( string $back ): string {
		$page = (int) get_option( self::OPTION_SIGN_IN, 0 );
		$url  = $page > 0 && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : false;
		return $url ? add_query_arg( 'redirect_to', rawurlencode( $back ), $url ) : wp_login_url( $back );
	}

	/**
	 * This site's origin, in the exact shape SeatLayer stores embed domains in:
	 * `scheme://host[:port]`, lowercased, no path.
	 *
	 * Built by hand from the parsed parts rather than by trimming `home_url()`,
	 * because a site installed in a subdirectory has a path that must not survive
	 * — `https://example.com/blog` and `https://example.com` are one origin, and
	 * an admin copying the wrong one gets a silent non-match at payment time.
	 */
	public static function site_origin(): string {
		$parts = wp_parse_url( home_url() );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$origin = strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] );

		// Default ports are elided on the server side, so including them here
		// would produce a string that never matches.
		if ( ! empty( $parts['port'] ) ) {
			$port = (int) $parts['port'];
			$is_default = ( 'https' === strtolower( $parts['scheme'] ) && 443 === $port )
				|| ( 'http' === strtolower( $parts['scheme'] ) && 80 === $port );
			if ( ! $is_default ) {
				$origin .= ':' . $port;
			}
		}

		return $origin;
	}

	/**
	 * Add the settings page under Settings.
	 */
	public static function add_menu(): void {
		add_options_page(
			__( 'SeatLayer', 'seatlayer-seating-charts' ),
			__( 'SeatLayer', 'seatlayer-seating-charts' ),
			'manage_options',
			'seatlayer',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register the options with sanitizers.
	 */
	public static function register(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_KEY,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_secret_key' ),
				'default'           => '',
				// Never expose a credential through the REST options endpoint.
				'show_in_rest'      => false,
			)
		);

		register_setting(
			self::OPTION_GROUP,
			self::OPTION_API,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_base_url' ),
				'default'           => self::DEFAULT_API,
				'show_in_rest'      => false,
			)
		);

		foreach ( array( self::OPTION_MEMBERS, self::OPTION_CHECKED ) as $switch ) {
			register_setting(
				self::OPTION_GROUP,
				$switch,
				array(
					'type'              => 'string',
					'sanitize_callback' => array( __CLASS__, 'sanitize_switch' ),
					'default'           => '',
					'show_in_rest'      => false,
				)
			);
		}

		register_setting(
			self::OPTION_GROUP,
			self::OPTION_ROLES,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_roles' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);

		register_setting(
			self::OPTION_GROUP,
			self::OPTION_SIGN_IN,
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize a checkbox.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public static function sanitize_switch( $value ): string {
		return '1' === $value || 1 === $value || true === $value ? '1' : '';
	}

	/**
	 * Keep only roles this site has.
	 *
	 * @param mixed $value Raw submitted value.
	 * @return string[]
	 */
	public static function sanitize_roles( $value ): array {
		return is_array( $value ) ? array_values( array_intersect( array_keys( wp_roles()->roles ), $value ) ) : array();
	}

	/**
	 * Sanitize a submitted secret key.
	 *
	 * An empty submission KEEPS the existing key rather than clearing it, because
	 * the field is rendered empty on every load (we never echo a stored secret).
	 * Without this, simply saving the page would wipe a working key. Clearing is
	 * an explicit action via the Remove button.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public static function sanitize_secret_key( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';

		if ( '' === $value ) {
			return self::saved_key();
		}

		if ( '__remove__' === $value ) {
			return '';
		}

		// Only shape is validated here; whether the key actually works is proven
		// by the connection test, which is a far more useful signal than a regex.
		if ( 1 !== preg_match( '/^sk_(live|test)_[A-Za-z0-9]{16,}$/', $value ) ) {
			add_settings_error(
				self::OPTION_KEY,
				'seatlayer_bad_key',
				__( 'That does not look like a SeatLayer secret key. It starts with sk_live_ or sk_test_. Your previous key was kept.', 'seatlayer-seating-charts' ),
				'error'
			);
			return self::saved_key();
		}

		return $value;
	}

	/**
	 * Sanitize a base URL, refusing anything that is not http(s).
	 *
	 * Plain http is accepted only for a server on this machine.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public static function sanitize_base_url( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value ) {
			return '';
		}
		$clean = esc_url_raw( $value, array( 'http', 'https' ) );

		$scheme = strtolower( (string) wp_parse_url( $clean, PHP_URL_SCHEME ) );
		$host   = strtolower( (string) wp_parse_url( $clean, PHP_URL_HOST ) );
		if ( 'http' === $scheme && ! in_array( $host, array( 'localhost', '127.0.0.1', '[::1]' ), true ) ) {
			add_settings_error(
				self::OPTION_API,
				'seatlayer_insecure_api',
				__( 'The API URL must start with https://. Your previous address was kept.', 'seatlayer-seating-charts' ),
				'error'
			);
			return self::api_base();
		}

		return untrailingslashit( $clean );
	}

	/**
	 * Render the settings screen.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$in_config = self::key_in_config();
		$has_key   = '' !== self::secret_key();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SeatLayer', 'seatlayer-seating-charts' ); ?></h1>

			<p style="max-width:60em;">
				<?php
				esc_html_e(
					'Add a seating chart to any page with the SeatLayer block or the [seatlayer_chart] shortcode. Buyers pick seats on your site and pay through your own payment gateway. Connect it in your SeatLayer dashboard under Payments.',
					'seatlayer-seating-charts'
				);
				?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( self::OPTION_GROUP ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="seatlayer_secret_key"><?php esc_html_e( 'Secret key', 'seatlayer-seating-charts' ); ?></label>
						</th>
						<td>
							<input
								type="password"
								id="seatlayer_secret_key"
								name="<?php echo esc_attr( self::OPTION_KEY ); ?>"
								value=""
								class="regular-text"
								autocomplete="off"
								placeholder="<?php echo $has_key ? esc_attr__( 'Saved. Leave blank to keep', 'seatlayer-seating-charts' ) : esc_attr( 'sk_live_…' ); ?>"
								<?php disabled( $in_config ); ?>
							/>
							<?php if ( $in_config ) : ?>
								<p class="description"><?php esc_html_e( 'Set in wp-config.php as SEATLAYER_SECRET_KEY.', 'seatlayer-seating-charts' ); ?></p>
							<?php endif; ?>
							<p class="description" style="max-width:44em;">
								<?php
								esc_html_e(
									'Optional. It lists your events in the editor, so you can pick one instead of pasting an event key. Selling to your members, below, needs it. The buyer chart works without it.',
									'seatlayer-seating-charts'
								);
								?>
								<br />
								<strong><?php esc_html_e( 'Note:', 'seatlayer-seating-charts' ); ?></strong>
								<?php
								esc_html_e(
									'This key is stored in your WordPress database, and anyone with database or administrator access can read it. In SeatLayer, make a Custom key that can only Read events and Sign customers in. You can also set it in wp-config.php as SEATLAYER_SECRET_KEY instead.',
									'seatlayer-seating-charts'
								);
								?>
							</p>
							<?php if ( $has_key && ! $in_config ) : ?>
								<p>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>" value="__remove__" />
										<?php esc_html_e( 'Remove the saved key', 'seatlayer-seating-charts' ); ?>
									</label>
								</p>
							<?php endif; ?>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Checkout', 'seatlayer-seating-charts' ); ?></th>
						<td>
							<p class="description" style="max-width:44em;">
								<?php
								esc_html_e(
									'Some gateways collect payment entirely on this page, so the buyer never leaves. Card gateways that open their own page bring the buyer back to this exact page afterwards instead of finishing on SeatLayer. That return needs the one step below.',
									'seatlayer-seating-charts'
								);
								?>
							</p>

							<p class="description" style="max-width:44em;">
								<strong><?php esc_html_e( 'Do this, or the return is ignored:', 'seatlayer-seating-charts' ); ?></strong>
								<?php
								esc_html_e(
									'In your SeatLayer dashboard, open Developer > Embed and add this site under Embed domains, exactly as shown:',
									'seatlayer-seating-charts'
								);
								?>
								<br />
								<code><?php echo esc_html( self::site_origin() ); ?></code>
								<br />
								<?php
								esc_html_e(
									'Copy the whole line. The match is exact: no wildcards, and http and https count as different entries.',
									'seatlayer-seating-charts'
								);
								?>
							</p>

							<p class="description" style="max-width:44em;">
								<?php
								esc_html_e(
									'Skipping it costs you nothing but the return trip. SeatLayer ignores a return address it was not told about rather than refusing the payment, so the buyer still pays, the seats are still sold, and the tickets are still emailed. They just finish on SeatLayer\'s page instead of back here.',
									'seatlayer-seating-charts'
								);
								?>
							</p>
						</td>
					</tr>

					<?php self::render_members_rows(); ?>

					<tr>
						<th scope="row">
							<label for="seatlayer_api_base"><?php esc_html_e( 'API URL', 'seatlayer-seating-charts' ); ?></label>
						</th>
						<td>
							<input
								type="url"
								id="seatlayer_api_base"
								name="<?php echo esc_attr( self::OPTION_API ); ?>"
								value="<?php echo esc_attr( self::api_base() ); ?>"
								class="regular-text code"
							/>
							<p class="description">
								<?php esc_html_e( 'Leave as-is unless SeatLayer told you otherwise.', 'seatlayer-seating-charts' ); ?>
							</p>
						</td>
					</tr>

				</table>

				<?php submit_button(); ?>
			</form>

			<?php self::render_check(); ?>

			<h2><?php esc_html_e( 'Shortcode', 'seatlayer-seating-charts' ); ?></h2>
			<p><code>[seatlayer_chart event="your-event-key"]</code></p>
			<p class="description" style="max-width:60em;">
				<?php
				esc_html_e(
					'The seat map on the page. Optional attributes: height (default 640), max_selection (default 10), locale, currency. Example: [seatlayer_chart event="summer-fest" height="720" max_selection="4"]',
					'seatlayer-seating-charts'
				);
				?>
			</p>
			<p><code>[seatlayer_chart event="your-event-key" show="card" open="popup"]</code></p>
			<p class="description" style="max-width:60em;">
				<?php
				esc_html_e(
					'A button in place of the map. show is card (the event with a button) or button (the button alone). open is popup (the seat map over your page) or page (the event on your ticket site, in a new tab). button_text changes the words on it.',
					'seatlayer-seating-charts'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * The settings for selling to signed-in members.
	 */
	private static function render_members_rows(): void {
		$roles = self::member_roles();
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Members', 'seatlayer-seating-charts' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::OPTION_MEMBERS ); ?>" value="1" <?php checked( self::members_on() ); ?> />
					<?php esc_html_e( 'People who are signed in on this site buy as themselves', 'seatlayer-seating-charts' ); ?>
				</label>
				<p class="description" style="max-width:44em;">
					<?php
					esc_html_e(
						'Their name and email are filled in, each order has their member ID, and they can buy events that are for members only. Everyone else still buys as a guest. It needs a secret key that can Sign customers in, and this site under Embed domains, as described under Checkout.',
						'seatlayer-seating-charts'
					);
					?>
				</p>
			</td>
		</tr>

		<tr>
			<th scope="row"><?php esc_html_e( 'Who is a member', 'seatlayer-seating-charts' ); ?></th>
			<td>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Who is a member', 'seatlayer-seating-charts' ); ?></legend>
					<?php foreach ( wp_roles()->get_names() as $role => $name ) : ?>
						<label style="display:inline-block;margin:0 16px 6px 0;">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_ROLES ); ?>[]" value="<?php echo esc_attr( $role ); ?>" <?php checked( in_array( (string) $role, $roles, true ) ); ?> />
							<?php echo esc_html( translate_user_role( $name ) ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description" style="max-width:44em;">
					<?php esc_html_e( 'Choose the roles your membership plugin gives to members. With none chosen, everyone who is signed in is a member.', 'seatlayer-seating-charts' ); ?>
				</p>
			</td>
		</tr>

		<tr>
			<th scope="row">
				<label for="<?php echo esc_attr( self::OPTION_SIGN_IN ); ?>"><?php esc_html_e( 'Sign-in page', 'seatlayer-seating-charts' ); ?></label>
			</th>
			<td>
				<?php
				wp_dropdown_pages(
					array(
						'name'              => esc_attr( self::OPTION_SIGN_IN ),
						'id'                => esc_attr( self::OPTION_SIGN_IN ),
						'selected'          => (int) get_option( self::OPTION_SIGN_IN, 0 ),
						'show_option_none'  => esc_html__( 'The WordPress sign-in page', 'seatlayer-seating-charts' ),
						'option_none_value' => '0',
					)
				);
				?>
				<p class="description" style="max-width:44em;">
					<?php esc_html_e( 'Where people sign in or register, such as the My account page of WooCommerce or the login page of your membership plugin. Afterwards they come back to the event.', 'seatlayer-seating-charts' ); ?>
				</p>
			</td>
		</tr>

		<tr>
			<th scope="row"><?php esc_html_e( 'Email addresses', 'seatlayer-seating-charts' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::OPTION_CHECKED ); ?>" value="1" <?php checked( self::emails_are_checked() ); ?> />
					<?php esc_html_e( 'This site already checks that an email address belongs to the person', 'seatlayer-seating-charts' ); ?>
				</label>
				<p class="description" style="max-width:44em;">
					<?php esc_html_e( 'Leave this off unless nobody can use an account before opening a link sent to its email address. While it is off, each member opens such a link once, before they first buy as a member. Setting a password by email counts.', 'seatlayer-seating-charts' ); ?>
				</p>
			</td>
		</tr>

		<tr>
			<th scope="row"><?php esc_html_e( 'Member login page', 'seatlayer-seating-charts' ); ?></th>
			<td>
				<code><?php echo esc_html( SeatLayer_Members::sign_in_url() ); ?></code>
				<p class="description" style="max-width:44em;">
					<?php esc_html_e( 'In your SeatLayer dashboard, open Settings > Customer accounts and save this address under Member login. An event for members only then sends people here to sign in, and back to the event.', 'seatlayer-seating-charts' ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * A button that asks SeatLayer for a pass, and says in words what is missing.
	 */
	private static function render_check(): void {
		if ( ! self::members_on() ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'Check selling to members', 'seatlayer-seating-charts' ); ?></h2>
		<form method="post">
			<?php wp_nonce_field( 'seatlayer_check', 'seatlayer_check' ); ?>
			<p><?php esc_html_e( 'Asks SeatLayer for a pass for you, as the seat map does for a member. Nothing is booked.', 'seatlayer-seating-charts' ); ?></p>
			<?php submit_button( __( 'Check now', 'seatlayer-seating-charts' ), 'secondary', 'seatlayer_check_now', false ); ?>
		</form>
		<?php
		if ( ! isset( $_POST['seatlayer_check'] ) || ! wp_verify_nonce( sanitize_key( $_POST['seatlayer_check'] ), 'seatlayer_check' ) ) {
			return;
		}

		$made = SeatLayer_API::post(
			'/v1/customer-passes',
			array( 'origin' => self::site_origin() ) + SeatLayer_Members::fields( wp_get_current_user() )
		);
		printf(
			'<div class="notice notice-%1$s inline"><p>%2$s</p></div>',
			$made['ok'] ? 'success' : 'error',
			esc_html( self::check_result( $made ) )
		);
	}

	/**
	 * What the answer to the check means, and what to do about it.
	 *
	 * @param array{ok:bool,status:int,code:string,body:array<string,mixed>} $made Answer.
	 */
	public static function check_result( array $made ): string {
		if ( $made['ok'] ) {
			return 0 === strpos( self::secret_key(), 'sk_test_' )
				? __( 'It works, for test events. Your ticket site signs in people with a live key only, so use a sk_live_ key before you sell.', 'seatlayer-seating-charts' )
				: __( 'It works. Signed-in members can buy as themselves.', 'seatlayer-seating-charts' );
		}
		if ( 'no_key' === $made['code'] ) {
			return __( 'No secret key is saved. Add one above.', 'seatlayer-seating-charts' );
		}
		if ( 'unreachable' === $made['code'] ) {
			return __( 'This site could not reach SeatLayer. Ask your host whether it can open connections to api.seatlayer.io.', 'seatlayer-seating-charts' );
		}
		if ( 'insufficient_scope' === $made['code'] ) {
			return __( 'This secret key is not allowed to sign people in. In SeatLayer, open Developer > API keys and make a Custom key with Read events and Sign customers in.', 'seatlayer-seating-charts' );
		}
		if ( 'origin_not_allowed' === $made['code'] ) {
			return sprintf(
				/* translators: %s: this site's address. */
				__( 'SeatLayer does not know this site yet. Open Developer > Embed there and add %s under Embed domains.', 'seatlayer-seating-charts' ),
				self::site_origin()
			);
		}
		if ( 401 === $made['status'] ) {
			return __( 'SeatLayer rejected the secret key. Check it above.', 'seatlayer-seating-charts' );
		}
		return sprintf(
			/* translators: %d: HTTP status code. */
			__( 'SeatLayer returned an unexpected response (HTTP %d).', 'seatlayer-seating-charts' ),
			$made['status']
		);
	}
}
