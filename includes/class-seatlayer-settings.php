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

	/** Where people sign in: empty for nowhere, `wordpress`, or the ID of a page. */
	const OPTION_SIGN_IN = 'seatlayer_sign_in';
	const SIGN_IN_WP     = 'wordpress';

	/** What a button opens: `popup` or `page`. */
	const OPTION_OPEN    = 'seatlayer_open';
	const OPTION_ROLES   = 'seatlayer_member_roles';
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
	 * Where people sign in on this site: empty for nowhere, SIGN_IN_WP, or the ID of a page.
	 */
	private static function sign_in_place(): string {
		return (string) get_option( self::OPTION_SIGN_IN, '' );
	}

	/**
	 * Whether people sign in on this site, and then buy as themselves.
	 */
	public static function members_on(): bool {
		return '' !== self::sign_in_place();
	}

	/**
	 * What a button opens where the block or shortcode does not say: `popup` or `page`.
	 */
	public static function button_opens(): string {
		return self::sanitize_open( get_option( self::OPTION_OPEN, 'popup' ) );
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
		$page = (int) self::sign_in_place();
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

		$texts = array(
			self::OPTION_SIGN_IN => array( 'sanitize_sign_in', '' ),
			self::OPTION_OPEN    => array( 'sanitize_open', 'popup' ),
			self::OPTION_CHECKED => array( 'sanitize_switch', '' ),
		);
		foreach ( $texts as $option => list( $sanitizer, $default ) ) {
			register_setting(
				self::OPTION_GROUP,
				$option,
				array(
					'type'              => 'string',
					'sanitize_callback' => array( __CLASS__, $sanitizer ),
					'default'           => $default,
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

	}

	/**
	 * Keep only a place people can sign in.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public static function sanitize_sign_in( $value ): string {
		if ( self::SIGN_IN_WP === $value ) {
			return self::SIGN_IN_WP;
		}
		$page = is_scalar( $value ) ? (int) $value : 0;
		return $page > 0 ? (string) $page : '';
	}

	/**
	 * Keep only something a button can open.
	 *
	 * @param mixed $value Raw submitted value.
	 */
	public static function sanitize_open( $value ): string {
		return 'page' === $value ? 'page' : 'popup';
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
									'Optional. It lists your events in the editor, so you can pick one instead of pasting an event key. You need it when people sign in on this site. The buyer chart works without it.',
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

					<?php
					self::render_sign_in_row();
					self::render_open_row();
					self::render_addresses_row();
					?>
				</table>

				<?php
				self::render_advanced();
				submit_button();
				?>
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
			<p><code>[seatlayer_chart event="your-event-key" show="card"]</code></p>
			<p class="description" style="max-width:60em;">
				<?php
				esc_html_e(
					'A button in place of the map. show is card (the event with a button), button (the button alone) or look (the seat map to look at, with a button). open is popup or page (your ticket site), when this button should open something else than chosen above. button_text changes the words on it.',
					'seatlayer-seating-charts'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Where people sign in.
	 */
	private static function render_sign_in_row(): void {
		$place = self::sign_in_place();
		$pages = get_pages();
		?>
		<tr>
			<th scope="row">
				<label for="<?php echo esc_attr( self::OPTION_SIGN_IN ); ?>"><?php esc_html_e( 'Where do people sign in?', 'seatlayer-seating-charts' ); ?></label>
			</th>
			<td>
				<select id="<?php echo esc_attr( self::OPTION_SIGN_IN ); ?>" name="<?php echo esc_attr( self::OPTION_SIGN_IN ); ?>">
					<option value="" <?php selected( $place, '' ); ?>><?php esc_html_e( 'Nowhere. Everyone buys as a guest', 'seatlayer-seating-charts' ); ?></option>
					<option value="<?php echo esc_attr( self::SIGN_IN_WP ); ?>" <?php selected( $place, self::SIGN_IN_WP ); ?>><?php esc_html_e( 'The WordPress sign-in page', 'seatlayer-seating-charts' ); ?></option>
					<optgroup label="<?php esc_attr_e( 'One of your pages', 'seatlayer-seating-charts' ); ?>">
						<?php foreach ( $pages ? $pages : array() as $page ) : ?>
							<option value="<?php echo esc_attr( (string) $page->ID ); ?>" <?php selected( $place, (string) $page->ID ); ?>><?php echo esc_html( get_the_title( $page ) ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
				<p class="description" style="max-width:44em;">
					<?php
					esc_html_e(
						'Choose the page where your members sign in or register, such as the My account page of WooCommerce or the login page of your membership plugin. Whoever is signed in buys as themselves: name and email are filled in, and the order has their member ID. For an event that is for members only, everyone can look at the seat map and choose seats. Continue then asks them to sign in, and brings them back to the same seats.',
						'seatlayer-seating-charts'
					);
					?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * What a button opens.
	 */
	private static function render_open_row(): void {
		$choices = array(
			'popup' => __( 'The seat map in a popup, on this site', 'seatlayer-seating-charts' ),
			'page'  => __( 'The event on your ticket site', 'seatlayer-seating-charts' ),
		);
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'What does Book now open?', 'seatlayer-seating-charts' ); ?></th>
			<td>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'What does Book now open?', 'seatlayer-seating-charts' ); ?></legend>
					<?php foreach ( $choices as $value => $name ) : ?>
						<label style="display:block;margin-bottom:6px;">
							<input type="radio" name="<?php echo esc_attr( self::OPTION_OPEN ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( self::button_opens(), $value ); ?> />
							<?php echo esc_html( $name ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description" style="max-width:44em;">
					<?php esc_html_e( 'For every Book now button. You can choose differently for one block.', 'seatlayer-seating-charts' ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * The addresses of this site that SeatLayer has to know.
	 */
	private static function render_addresses_row(): void {
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Save these in SeatLayer', 'seatlayer-seating-charts' ); ?></th>
			<td>
				<p>
					<code><?php echo esc_html( self::site_origin() ); ?></code><br />
					<?php esc_html_e( 'In Developer > Embed, under Embed domains, exactly as shown. Buyers who pay on a gateway\'s own page then come back here.', 'seatlayer-seating-charts' ); ?>
				</p>
				<?php if ( self::members_on() ) : ?>
					<p>
						<code><?php echo esc_html( SeatLayer_Members::sign_in_url() ); ?></code><br />
						<?php esc_html_e( 'In Settings > Customer accounts, under Member login. Your ticket site then sends members here to sign in, and back to the event.', 'seatlayer-seating-charts' ); ?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * The settings most sites never open.
	 */
	private static function render_advanced(): void {
		$roles = self::member_roles();
		?>
		<details>
			<summary style="cursor:pointer;"><?php esc_html_e( 'More settings', 'seatlayer-seating-charts' ); ?></summary>
			<table class="form-table" role="presentation">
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
							<?php esc_html_e( 'Choose the roles your membership plugin gives to members. Only they can buy events for members only, and only their orders have a member ID. With none chosen, everyone who is signed in is a member.', 'seatlayer-seating-charts' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Email addresses', 'seatlayer-seating-charts' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_CHECKED ); ?>" value="1" <?php checked( self::emails_are_checked() ); ?> />
							<?php esc_html_e( 'Nobody can use an account here before opening a link sent to its email address', 'seatlayer-seating-charts' ); ?>
						</label>
						<p class="description" style="max-width:44em;">
							<?php esc_html_e( 'On your ticket site, signing in also opens the tickets bought with that email address. So while this is off, members open such a link once before they are signed in there, and Book now takes them there as a guest until then. The seat map on this site never asks for it.', 'seatlayer-seating-charts' ); ?>
						</p>
					</td>
				</tr>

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
		</details>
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
