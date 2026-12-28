<?php
/**
 * Shortcode + shared frontend rendering.
 *
 * @package SeatLayer
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the buyer chart, or a button that opens it, for both the `[seatlayer_chart]` shortcode and the
 * block (the block's server-side render calls straight through to `markup()`, so
 * the two can never drift).
 *
 * The widget script is enqueued only on pages that actually contain a chart.
 * SeatLayer's bundle is not small, and loading a renderer on every page of a site
 * because one page embeds a chart is the kind of thing that gets a plugin
 * uninstalled.
 */
class SeatLayer_Render {

	const HANDLE_SDK      = 'seatlayer-sdk';
	const HANDLE_FRONTEND = 'seatlayer-frontend';
	const HANDLE_BUTTON   = 'seatlayer-event-button';

	/** Bounds for the container height attribute, in CSS pixels. */
	const MIN_HEIGHT = 320;
	const MAX_HEIGHT = 2000;

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_shortcode( 'seatlayer_chart', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'add_api_address' ), 10, 2 );
	}

	/**
	 * The CDN URL for the pinned SDK release.
	 */
	public static function sdk_url(): string {
		return 'https://cdn.seatlayer.io/seatlayer-js@' . SEATLAYER_SDK_VERSION . '/seatlayer.js';
	}

	/**
	 * Register (but do not enqueue) the frontend assets.
	 */
	public static function register_assets(): void {
		/*
		 * `null` version, deliberately: the version is already IN the CDN path
		 * (`seatlayer-js@1.9.0/`), and appending `?ver=` to a third-party URL we do
		 * not control only risks splitting its cache for no benefit. Plugin Check
		 * flags a missing version as a warning; this is the case it warns about
		 * not applying to.
		 */
		wp_register_script( self::HANDLE_SDK, self::sdk_url(), array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion

		wp_register_script(
			self::HANDLE_FRONTEND,
			SEATLAYER_PLUGIN_URL . 'assets/js/frontend.js',
			array( self::HANDLE_SDK ),
			SEATLAYER_VERSION,
			true
		);

		// SeatLayer's event card and button, and what tells the page's ad tags of a sale. Its address names a major
		// version, so it gets fixes without a plugin release. Nothing on the page waits for it.
		wp_register_script( // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			self::HANDLE_BUTTON,
			SeatLayer_Settings::app_base() . '/sl-event-widget@0.js',
			array(),
			null,
			array(
				'strategy'  => 'async',
				'in_footer' => true,
			)
		);

		wp_register_style(
			self::HANDLE_FRONTEND,
			SEATLAYER_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			SEATLAYER_VERSION
		);
	}

	/**
	 * Put the configured API address on the frontend script's own tag.
	 *
	 * The address is a site setting, the same for every chart on the page. A data
	 * attribute keeps the plugin free of inline JavaScript.
	 *
	 * @param string $tag    The `<script>` tag WordPress is about to print.
	 * @param string $handle The script's handle.
	 */
	public static function add_api_address( $tag, $handle ) {
		if ( self::HANDLE_FRONTEND !== $handle || ! is_string( $tag ) ) {
			return $tag;
		}

		$html = new WP_HTML_Tag_Processor( $tag );
		while ( $html->next_tag( 'script' ) ) {
			// Skip an inline script another plugin attached before or after ours.
			if ( null !== $html->get_attribute( 'src' ) ) {
				$html->set_attribute( 'data-seatlayer-api', SeatLayer_Settings::api_base() );
				break;
			}
		}

		return $html->get_updated_html();
	}

	/**
	 * Enqueue on demand — called only when a chart is actually rendered.
	 */
	private static function enqueue(): void {
		wp_enqueue_script( self::HANDLE_SDK );
		wp_enqueue_script( self::HANDLE_FRONTEND );
		wp_enqueue_script( self::HANDLE_BUTTON );
		wp_enqueue_style( self::HANDLE_FRONTEND );
	}

	/**
	 * Normalize shortcode/block attributes into render config.
	 *
	 * @param array<string,mixed> $atts Raw attributes.
	 * @return array<string,mixed>
	 */
	public static function normalize( array $atts ): array {
		$event = isset( $atts['event'] ) ? sanitize_text_field( (string) $atts['event'] ) : '';

		$height = isset( $atts['height'] ) ? absint( $atts['height'] ) : 640;
		$height = max( self::MIN_HEIGHT, min( self::MAX_HEIGHT, $height ) );

		$max_selection = isset( $atts['max_selection'] ) ? absint( $atts['max_selection'] ) : 10;
		// 0 would mean "cannot select anything", which is never what an author
		// meant to type.
		$max_selection = max( 1, min( 50, $max_selection ) );

		/*
		 * THE `returnUrl` IS NOT BUILT HERE — frontend.js reads
		 * `window.location.href` at mount time instead. That is a correctness
		 * choice rather than a stylistic one.
		 *
		 * This markup is CACHEABLE. A page cache, a CDN, or any static-HTML plugin
		 * serves one rendered copy of this container to every visitor, so a URL
		 * baked in at render time is whatever address the page had when the cache
		 * was warmed — the wrong page for anyone who arrives on a paginated
		 * permalink, a query string, or any variant of it. Read in the browser, it
		 * is always the page the buyer is actually standing on.
		 *
		 * (Building it from `home_url()` plus `$_SERVER['REQUEST_URI']` would also
		 * mean feeding a request header into a URL that a payment later redirects
		 * to. The server ignores anything outside the account's declared origins,
		 * so it is not exploitable — but it buys nothing over reading it client
		 * side, and it is not a habit worth forming.)
		 */
		return array(
			'event'          => $event,
			'height'         => $height,
			'maxSelection'   => $max_selection,
			'locale'         => isset( $atts['locale'] ) ? sanitize_text_field( (string) $atts['locale'] ) : '',
			'currency'       => isset( $atts['currency'] ) ? strtoupper( sanitize_text_field( (string) $atts['currency'] ) ) : '',
			'show'           => isset( $atts['show'] ) && in_array( $atts['show'], array( 'look', 'card', 'button' ), true ) ? $atts['show'] : 'map',
			'open'           => isset( $atts['open'] ) && in_array( $atts['open'], array( 'popup', 'page' ), true ) ? $atts['open'] : SeatLayer_Settings::button_opens(),
			'buttonText'     => isset( $atts['button_text'] ) ? sanitize_text_field( (string) $atts['button_text'] ) : '',
			/*
			 * Buyer-facing strings are translated HERE and travel with the config,
			 * rather than being hardcoded in frontend.js. That keeps every string
			 * the plugin can show translatable without adding `wp-i18n` (and a JSON
			 * translation file per locale) to a script that loads on public pages.
			 */
			'i18n'           => array(
				'sdkUnreachable' => __( 'Seating chart could not load. Check that cdn.seatlayer.io is reachable from this page.', 'seatlayer-seating-charts' ),
				'chartFailed'    => __( 'This seating chart is unavailable right now.', 'seatlayer-seating-charts' ),
			),
		);
	}

	/**
	 * Build the chart markup.
	 *
	 * Config rides on a `data-` attribute as JSON rather than an inline script, so
	 * the plugin adds no inline JavaScript and stays compatible with sites running
	 * a strict Content-Security-Policy.
	 *
	 * The API address is on the script tag; see add_api_address().
	 *
	 * @param array<string,mixed> $atts Raw attributes.
	 */
	public static function markup( array $atts ): string {
		$config = self::normalize( $atts );

		if ( '' === $config['event'] ) {
			// Authors see the problem; visitors see nothing. A broken embed should
			// not put plugin diagnostics on a public page.
			if ( current_user_can( 'edit_posts' ) ) {
				return '<div class="seatlayer-notice">'
					. esc_html__( 'SeatLayer: no event selected for this chart.', 'seatlayer-seating-charts' )
					. '</div>';
			}
			return '';
		}

		if ( 'look' === $config['show'] ) {
			// The map's own button opens a page. A popup also has to come back from a payment, which only a button of its own can.
			return 'page' === $config['open']
				? self::look_markup( $config )
				: self::look_markup( $config )
					. '<div style="margin-top:16px">' . self::button_markup( array( 'show' => 'button' ) + $config ) . '</div>';
		}
		if ( 'map' !== $config['show'] ) {
			return self::button_markup( $config );
		}
		unset( $config['show'], $config['open'], $config['buttonText'] );

		if ( SeatLayer_Settings::members_on() ) {
			$config['passUrl']   = SeatLayer_Members::pass_url();
			$config['signInUrl'] = SeatLayer_Members::sign_in_url();
		}

		self::enqueue();

		// The HEX flags write quotes, ampersands and angle brackets as \u escapes, so
		// every value reads back from the attribute exactly as given.
		$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		if ( false === $json ) {
			return '';
		}

		return sprintf(
			'<div class="seatlayer-chart" style="height:%1$dpx" data-seatlayer="%2$s"></div>',
			(int) $config['height'],
			esc_attr( $json )
		);
	}

	/**
	 * The seat map to look at: live seats and prices, and nothing to choose or pay. Its Book now, when that opens the
	 * event's page, is in the map's own panel.
	 *
	 * @param array<string,mixed> $config Normalized attributes.
	 */
	private static function look_markup( array $config ): string {
		wp_enqueue_script( self::HANDLE_BUTTON );

		$attributes = array(
			'data-seatlayer-event' => $config['event'],
			'data-view-only'       => 'true',
			'data-height'          => (string) $config['height'],
		) + self::shared_attributes( $config );
		if ( 'page' === $config['open'] ) {
			$attributes['data-buy-url'] = self::event_page( $config['event'] );
			if ( '' !== $config['buttonText'] ) {
				$attributes['data-button-text'] = $config['buttonText'];
			}
		}

		return sprintf( '<div class="seatlayer-event"%s></div>', self::attributes( $attributes ) );
	}

	/**
	 * The event on the ticket site. With members on, the link signs them in there.
	 *
	 * @param string $event Event key.
	 */
	private static function event_page( string $event ): string {
		return SeatLayer_Settings::members_on() ? SeatLayer_Members::event_url( $event ) : SeatLayer_Settings::event_page( $event );
	}

	/**
	 * What every tag of SeatLayer's own script needs.
	 *
	 * @param array<string,mixed> $config Normalized attributes.
	 * @return array<string,string>
	 */
	private static function shared_attributes( array $config ): array {
		$shared = array();
		if ( '' !== $config['locale'] ) {
			$shared['data-locale'] = $config['locale'];
		}
		if ( SeatLayer_Settings::DEFAULT_API !== SeatLayer_Settings::api_base() ) {
			$shared['data-api'] = SeatLayer_Settings::api_base();
		}
		return $shared;
	}

	/**
	 * HTML attributes, escaped, each with a space before it.
	 *
	 * @param array<string,string> $attributes Names and values.
	 */
	private static function attributes( array $attributes ): string {
		$html = '';
		foreach ( $attributes as $name => $value ) {
			$html .= sprintf( ' %s="%s"', $name, esc_attr( $value ) );
		}
		return $html;
	}

	/**
	 * The event card or the button alone, drawn by SeatLayer's own script.
	 *
	 * The link inside works without JavaScript too. Nothing here depends on who is
	 * looking at the page, so it can be cached.
	 *
	 * @param array<string,mixed> $config Normalized attributes.
	 */
	private static function button_markup( array $config ): string {
		wp_enqueue_script( self::HANDLE_BUTTON );

		$members    = SeatLayer_Settings::members_on();
		$page       = self::event_page( $config['event'] );
		$attributes = array(
			'data-seatlayer-event' => $config['event'],
			'data-layout'          => $config['show'],
			'data-checkout'        => 'hosted',
			'data-return-url'      => 'page',
			'data-fallback-url'    => $page,
		) + self::shared_attributes( $config );
		if ( 'page' === $config['open'] ) {
			$attributes['data-mode'] = 'link';
		} else {
			$attributes['data-track-sales'] = ''; // A sale in the popup reaches the ad tags of this page.
		}
		if ( '' !== $config['buttonText'] ) {
			$attributes['data-button-text'] = $config['buttonText'];
		}
		if ( $members ) {
			$back                                = is_singular() ? get_permalink( get_queried_object_id() ) : false;
			$attributes['data-customer-pass-url'] = SeatLayer_Members::pass_url();
			$attributes['data-login-url']         = SeatLayer_Members::sign_in_url( $back ? $back : '' );
		}

		return sprintf(
			'<div class="seatlayer-event"%1$s><a href="%2$s">%3$s</a></div>',
			self::attributes( $attributes ),
			esc_url( $page ),
			esc_html( '' === $config['buttonText'] ? __( 'Book now', 'seatlayer-seating-charts' ) : $config['buttonText'] )
		);
	}

	/**
	 * `[seatlayer_chart event="…"]`
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'event'         => '',
				'height'        => 640,
				'max_selection' => 10,
				'locale'        => '',
				'currency'      => '',
				'show'          => 'map',
				'open'          => '',
				'button_text'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'seatlayer_chart'
		);

		return self::markup( $atts );
	}
}
