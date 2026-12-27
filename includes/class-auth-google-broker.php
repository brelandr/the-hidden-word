<?php
/**
 * Hub broker for Google ID tokens.
 *
 * Google Sign-In cannot carry a church nonce, so participating churches do not
 * accept a raw Google token. The hub verifies the token and issues a short-lived
 * assertion bound to one church and one church-issued nonce.
 *
 * @package Hidden_Word_Bible_Lessons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HWBL_Auth_Google_Broker
 */
class HWBL_Auth_Google_Broker {

	const OPT_KEYS = 'hwbl_google_broker_keys';
	const TTL      = 180;

	/**
	 * Register routes.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Hub-only broker routes.
	 */
	public static function register_routes() {
		if ( ! class_exists( 'HWBL_Church_Network' ) || ! HWBL_Church_Network::is_hub() ) {
			return;
		}

		register_rest_route(
			'hwbl/v1',
			'/auth/google-broker',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_broker' ),
				// Public because the companion has no hub session. The Google
				// token is verified here; the assertion is bound to one church.
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'hwbl/v1',
			'/auth/google-broker/key',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_public_key' ),
				// Public hub verification key for participating churches.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Public key for churches.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_public_key() {
		$keys = self::keys();
		if ( is_wp_error( $keys ) ) {
			return $keys;
		}
		return rest_ensure_response(
			array(
				'alg'       => 'RS256',
				'publicKey' => $keys['public'],
				'issuer'    => untrailingslashit( home_url() ),
			)
		);
	}

	/**
	 * Verify a Google token and issue a church-bound assertion.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_broker( $request ) {
		if ( class_exists( 'HWBL_Rest_Rate_Limit' ) && HWBL_Rest_Rate_Limit::is_limited( 'google_broker', 20, 60 ) ) {
			return new WP_Error(
				'hwbl_rate_limited',
				__( 'Too many requests. Please wait a moment and try again.', 'hidden-word-bible-lessons' ),
				array( 'status' => 429 )
			);
		}

		if ( ! class_exists( 'HWBL_Auth_Google' ) ) {
			return new WP_Error( 'hwbl_google_unavailable', __( 'Google sign-in is not available.', 'hidden-word-bible-lessons' ), array( 'status' => 500 ) );
		}

		$params  = $request->get_json_params();
		$params  = is_array( $params ) ? $params : $request->get_params();
		$token   = HWBL_Auth_Google::sanitize_jwt( isset( $params['identityToken'] ) ? $params['identityToken'] : '' );
		$church  = isset( $params['church'] ) ? untrailingslashit( esc_url_raw( (string) $params['church'] ) ) : '';
		$nonce   = class_exists( 'HWBL_Auth_Nonce' ) ? HWBL_Auth_Nonce::sanitize( isset( $params['nonce'] ) ? $params['nonce'] : '' ) : '';

		if ( '' === $token || '' === $church || '' === $nonce ) {
			return new WP_Error( 'hwbl_google_broker_invalid', __( 'Google token, church, and nonce are required.', 'hidden-word-bible-lessons' ), array( 'status' => 400 ) );
		}
		if ( 0 !== strpos( strtolower( $church ), 'https://' ) ) {
			return new WP_Error( 'hwbl_google_broker_church', __( 'Google sign-in requires an HTTPS church site.', 'hidden-word-bible-lessons' ), array( 'status' => 400 ) );
		}
		if ( class_exists( 'HWBL_Church_Network' ) && ! HWBL_Church_Network::is_listed_church_url( $church ) ) {
			return new WP_Error( 'hwbl_google_broker_church', __( 'That church is not in the Hidden Word directory.', 'hidden-word-bible-lessons' ), array( 'status' => 403 ) );
		}

		$allowed = HWBL_Auth_Google::allowed_audiences();
		if ( array() === $allowed ) {
			return new WP_Error( 'hwbl_google_not_configured', __( 'Sign in with Google is not configured on this site.', 'hidden-word-bible-lessons' ), array( 'status' => 503 ) );
		}

		$claims = HWBL_Auth_Google::verify_identity_token( $token, $allowed );
		if ( is_wp_error( $claims ) ) {
			return $claims;
		}

		$assertion = self::sign_assertion( $claims, $church, $nonce );
		if ( is_wp_error( $assertion ) ) {
			return $assertion;
		}

		return rest_ensure_response(
			array(
				'assertion' => $assertion,
				'expires'   => self::TTL,
			)
		);
	}

	/**
	 * Verify a hub assertion for this church.
	 *
	 * @param string $jwt   Assertion JWT.
	 * @param string $nonce Church nonce.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function verify_assertion( $jwt, $nonce ) {
		$jwt   = HWBL_Auth_Google::sanitize_jwt( $jwt );
		$nonce = HWBL_Auth_Nonce::sanitize( $nonce );
		$parts = explode( '.', $jwt );
		if ( 3 !== count( $parts ) || '' === $nonce ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Invalid Google sign-in assertion.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}

		$payload = json_decode( HWBL_Auth_Google::b64url_decode( $parts[1] ), true );
		if ( ! is_array( $payload ) ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Invalid Google sign-in assertion.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}

		$pem = self::hub_public_key();
		if ( is_wp_error( $pem ) ) {
			return $pem;
		}

		$ok = openssl_verify( $parts[0] . '.' . $parts[1], HWBL_Auth_Google::b64url_decode( $parts[2] ), $pem, OPENSSL_ALGO_SHA256 );
		if ( 1 !== $ok ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Google sign-in assertion signature is invalid.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}

		$iss = isset( $payload['iss'] ) ? untrailingslashit( (string) $payload['iss'] ) : '';
		$aud = isset( $payload['aud'] ) ? untrailingslashit( (string) $payload['aud'] ) : '';
		$exp = isset( $payload['exp'] ) ? (int) $payload['exp'] : 0;
		if ( strtolower( $iss ) !== strtolower( HWBL_Church_Network::hub_url() ) ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Google sign-in assertion issuer mismatch.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}
		if ( strtolower( $aud ) !== strtolower( untrailingslashit( home_url() ) ) ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Google sign-in assertion is for a different church.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}
		if ( $exp < time() ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Google sign-in assertion expired.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}
		if ( empty( $payload['nonce'] ) || ! hash_equals( $nonce, (string) $payload['nonce'] ) ) {
			return new WP_Error( 'hwbl_google_assertion', __( 'Google sign-in assertion nonce mismatch.', 'hidden-word-bible-lessons' ), array( 'status' => 401 ) );
		}

		return $payload;
	}

	/**
	 * Sign an assertion for one church.
	 *
	 * @param array<string, mixed> $claims Google claims.
	 * @param string               $church Church URL.
	 * @param string               $nonce  Church nonce.
	 * @return string|WP_Error
	 */
	private static function sign_assertion( array $claims, $church, $nonce ) {
		$keys = self::keys();
		if ( is_wp_error( $keys ) ) {
			return $keys;
		}

		$header  = self::b64url( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$payload = self::b64url(
			wp_json_encode(
				array(
					'iss'            => untrailingslashit( home_url() ),
					'aud'            => $church,
					'sub'            => isset( $claims['sub'] ) ? (string) $claims['sub'] : '',
					'email'          => isset( $claims['email'] ) ? (string) $claims['email'] : '',
					'email_verified' => isset( $claims['email_verified'] ) ? $claims['email_verified'] : false,
					'given_name'     => isset( $claims['given_name'] ) ? (string) $claims['given_name'] : '',
					'family_name'    => isset( $claims['family_name'] ) ? (string) $claims['family_name'] : '',
					'name'           => isset( $claims['name'] ) ? (string) $claims['name'] : '',
					'nonce'          => $nonce,
					'iat'            => time(),
					'exp'            => time() + self::TTL,
				)
			)
		);
		$ok = openssl_sign( $header . '.' . $payload, $signature, $keys['private'], OPENSSL_ALGO_SHA256 );
		if ( ! $ok ) {
			return new WP_Error( 'hwbl_google_broker_sign', __( 'Could not sign the Google assertion.', 'hidden-word-bible-lessons' ), array( 'status' => 500 ) );
		}
		return $header . '.' . $payload . '.' . self::b64url( $signature );
	}

	/**
	 * Hub RSA keys.
	 *
	 * @return array{private:string,public:string}|WP_Error
	 */
	private static function keys() {
		$stored = get_option( self::OPT_KEYS, array() );
		if ( is_array( $stored ) && ! empty( $stored['private'] ) && ! empty( $stored['public'] ) ) {
			return $stored;
		}

		$res = openssl_pkey_new(
			array(
				'private_key_bits' => 2048,
				'private_key_type' => OPENSSL_KEYTYPE_RSA,
			)
		);
		if ( ! $res ) {
			return new WP_Error( 'hwbl_google_broker_key', __( 'Could not create the Google broker key.', 'hidden-word-bible-lessons' ), array( 'status' => 500 ) );
		}
		openssl_pkey_export( $res, $private );
		$details = openssl_pkey_get_details( $res );
		$public  = is_array( $details ) && ! empty( $details['key'] ) ? (string) $details['key'] : '';
		if ( ! $private || ! $public ) {
			return new WP_Error( 'hwbl_google_broker_key', __( 'Could not create the Google broker key.', 'hidden-word-bible-lessons' ), array( 'status' => 500 ) );
		}
		$keys = array(
			'private' => $private,
			'public'  => $public,
		);
		update_option( self::OPT_KEYS, $keys, false );
		return $keys;
	}

	/**
	 * Fetch the hub public key.
	 *
	 * @return string|WP_Error
	 */
	private static function hub_public_key() {
		if ( HWBL_Church_Network::is_hub() ) {
			$keys = self::keys();
			return is_wp_error( $keys ) ? $keys : $keys['public'];
		}

		$cached = get_transient( 'hwbl_google_broker_pubkey' );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$url      = HWBL_Church_Network::hub_url() . '/wp-json/hwbl/v1/auth/google-broker/key';
		$response = wp_remote_get( $url, array( 'timeout' => 10 ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'hwbl_google_broker_key', __( 'Could not load the Hidden Word Google sign-in key.', 'hidden-word-bible-lessons' ), array( 'status' => 503 ) );
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$key  = is_array( $body ) && ! empty( $body['publicKey'] ) ? (string) $body['publicKey'] : '';
		if ( '' === $key ) {
			return new WP_Error( 'hwbl_google_broker_key', __( 'Could not load the Hidden Word Google sign-in key.', 'hidden-word-bible-lessons' ), array( 'status' => 503 ) );
		}
		set_transient( 'hwbl_google_broker_pubkey', $key, HOUR_IN_SECONDS );
		return $key;
	}

	/**
	 * Base64url encode.
	 *
	 * @param string $data Data.
	 * @return string
	 */
	private static function b64url( $data ) {
		return rtrim( strtr( base64_encode( (string) $data ), '+/', '-_' ), '=' );
	}
}
