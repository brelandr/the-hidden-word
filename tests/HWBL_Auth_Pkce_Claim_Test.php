<?php
/**
 * Website-connect PKCE claim tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

/**
 * Class HWBL_Auth_Pkce_Claim_Test
 */
class HWBL_Auth_Pkce_Claim_Test extends TestCase {

	/**
	 * Reset stubs.
	 */
	protected function setUp(): void {
		HWBL_Test_Options::$options          = array();
		HWBL_Test_User_Meta::$meta           = array();
		WP_Application_Passwords::$passwords = array();
		WP_Application_Passwords::$revoked   = array();
		$GLOBALS['hwbl_test_home']           = 'https://grace.example';
		$_GET                                = array();
		$_POST                               = array();
		$_SERVER['REMOTE_ADDR']              = '203.0.113.10';
	}

	/**
	 * A stored challenge requires the matching verifier.
	 */
	public function test_claim_requires_pkce_verifier() {
		$verifier  = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
		$challenge = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';
		$_GET['code_challenge'] = $challenge;
		$_GET['state']          = 'abc123statevalue';

		$issued = HWBL_App_Connect::issue_auth_code_for_user( 7 );
		$this->assertIsArray( $issued );
		$this->assertStringContainsString( 'state=abc123statevalue', $issued['deepLink'] );

		$bad = HWBL_App_Connect::rest_claim_auth_code(
			new WP_REST_Request(
				array(
					'code'         => $issued['code'],
					'codeVerifier' => 'wrong-verifier-wrong-verifier-wrong-verifie',
				)
			)
		);
		$this->assertInstanceOf( WP_Error::class, $bad );
		$this->assertSame( 'hwbl_pkce_mismatch', $bad->get_error_code() );

		$ok = HWBL_App_Connect::rest_claim_auth_code(
			new WP_REST_Request(
				array(
					'code'         => $issued['code'],
					'codeVerifier' => $verifier,
				)
			)
		);
		$this->assertInstanceOf( WP_REST_Response::class, $ok );
		$this->assertSame( 'user7', $ok->data['username'] );
	}
}
