<?php
/**
 * The visitor's cookie choice, for the ticket site.
 *
 * @package SeatLayer
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets a ticket site on the same domain follow the cookie choice made on this site.
 *
 * Only for a site whose buttons open the ticket site, and whose consent plugin works with
 * the WP Consent API. The script runs on every page of such a site: a visitor can change
 * their mind on any of them.
 */
class SeatLayer_Consent {

	const HANDLE = 'seatlayer-consent';

	/** The WP Consent API's own script. */
	const HANDLE_API = 'wp-consent-api';

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		// Tells the WP Consent API that this plugin follows it.
		add_filter( 'wp_consent_api_registered_' . plugin_basename( SEATLAYER_PLUGIN_FILE ), '__return_true' );
	}

	/**
	 * Load the script where there is a choice to hand over.
	 */
	public static function enqueue(): void {
		if ( ! function_exists( 'wp_has_consent' ) || 'page' !== SeatLayer_Settings::button_opens() ) {
			return;
		}
		wp_enqueue_script(
			self::HANDLE,
			SEATLAYER_PLUGIN_URL . 'assets/js/consent.js',
			array( self::HANDLE_API ),
			SEATLAYER_VERSION,
			true
		);
	}
}
