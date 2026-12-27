<?php
/**
 * Single-use auth nonces and PKCE helpers for companion sign-in.
 *
 * @package Hidden_Word_Bible_Lessons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HWBL_Auth_Nonce
 */
class HWBL_Auth_Nonce {

	const TTL = 300;

	/**
	 * Register the public nonce route.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * POST /hwbl/v1/auth/nonce
	 */
	public static function register_routes() {
		register_rest_route(
			'hwbl/v1',
			'/auth/nonce',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_issue' ),
				// Public because the companion has no session yet. The nonce is
				// single-use, short-lived, and bound to this site.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Issue a site-bound nonce.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_issue() {
		if ( class_exists( 'HWBL_Rest_Rate_Limit' ) && HWBL_Rest_Rate_Limit::is_limited( 'auth_nonce', 20, 60 ) ) {
			return new WP_Error(
				'hwbl_rate_limited',
				__( 'Too many requests. Please wait a moment and try again.', 'hidden-word-bible-lessons' ),
				array( 'status' => 429 )
			);
		}

		$nonce = self::issue();
		return rest_ensure_response(
			array(
				'nonce'   => $nonce,
				'expires' => self::TTL,
				'siteUrl' => untrailingslashit( home_url() ),
			)
		);
	}

	/**
	 * Create and store a nonce.
	 *
	 * @return string
	 */
	public static function issue() {
		$nonce = strtolower( wp_generate_password( 32, false, false ) );
		set_transient( self::key( $nonce ), 1, self::TTL );
		return $nonce;
	}

	/**
	 * Consume a nonce issued by this site.
	 *
	 * @param string $nonce Nonce.
	 * @return bool
	 */
	public static function consume( $nonce ) {
		$nonce = self::sanitize( $nonce );
		if ( '' === $nonce ) {
			return false;
		}
		$key = self::key( $nonce );
		if ( ! get_transient( $key ) ) {
			return false;
		}
		delete_transient( $key );
		return true;
	}

	/**
	 * Sanitize a nonce or PKCE value.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize( $value ) {
		$value = strtolower( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value ) );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * SHA-256 hex of an Apple nonce. Apple stores this hash in the token.
	 *
	 * @param string $nonce Raw nonce.
	 * @return string
	 */
	public static function apple_nonce_hash( $nonce ) {
		return hash( 'sha256', (string) $nonce );
	}

	/**
	 * Whether a PKCE verifier matches the stored S256 challenge.
	 *
	 * @param string $verifier  Code verifier.
	 * @param string $challenge Stored challenge.
	 * @return bool
	 */
	public static function pkce_matches( $verifier, $challenge ) {
		$verifier  = (string) $verifier;
		$challenge = (string) $challenge;
		if ( strlen( $verifier ) < 43 || '' === $challenge ) {
			return false;
		}
		$expect = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );
		return hash_equals( $challenge, $expect );
	}

	/**
	 * Transient key.
	 *
	 * @param string $nonce Nonce.
	 * @return string
	 */
	private static function key( $nonce ) {
		return 'hwbl_auth_nonce_' . hash( 'sha256', $nonce );
	}
}
