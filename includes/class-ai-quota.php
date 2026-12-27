<?php
/**
 * Shared AI usage quota and input caps.
 *
 * @package Hidden_Word_Bible_Lessons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HWBL_AI_Quota
 */
class HWBL_AI_Quota {

	const USER_LIMIT = 30;
	const IP_LIMIT   = 20;
	const WINDOW     = 3600;
	const MAX_INPUT  = 500;

	/**
	 * Enforce quota before a cache-miss generation.
	 *
	 * @param string $bucket Bucket name.
	 * @return true|WP_Error
	 */
	public static function consume( $bucket = 'ai' ) {
		$bucket = sanitize_key( (string) $bucket );
		$user   = get_current_user_id();
		$ip     = class_exists( 'HWBL_Rest_Rate_Limit' ) ? HWBL_Rest_Rate_Limit::get_client_ip() : '0.0.0.0';

		if ( $user > 0 && self::hit( $bucket . '_u_' . $user, self::USER_LIMIT ) ) {
			return new WP_Error(
				'hwbl_ai_rate_limit',
				__( 'Hourly AI limit reached. Please try again later.', 'hidden-word-bible-lessons' ),
				array( 'status' => 429 )
			);
		}

		if ( self::hit( $bucket . '_ip_' . $ip, self::IP_LIMIT ) ) {
			return new WP_Error(
				'hwbl_ai_rate_limit',
				__( 'Hourly AI limit reached. Please try again later.', 'hidden-word-bible-lessons' ),
				array( 'status' => 429 )
			);
		}

		return true;
	}

	/**
	 * Cap a user-supplied AI prompt fragment.
	 *
	 * @param string $text Input.
	 * @param int    $max  Max length.
	 * @return string
	 */
	public static function cap_input( $text, $max = self::MAX_INPUT ) {
		$text = trim( (string) $text );
		$max  = max( 1, (int) $max );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $max );
		}
		return substr( $text, 0, $max );
	}

	/**
	 * Increment a counter. Returns true when over the limit.
	 *
	 * @param string $key   Counter key.
	 * @param int    $limit Limit.
	 * @return bool
	 */
	private static function hit( $key, $limit ) {
		$transient = 'hwbl_aiq_' . md5( $key );
		$count     = (int) get_transient( $transient );
		if ( $count >= $limit ) {
			return true;
		}
		set_transient( $transient, $count + 1, self::WINDOW );
		return false;
	}
}
