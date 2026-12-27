<?php
/**
 * Auth nonce and PKCE tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

/**
 * Class HWBL_Auth_Nonce_Test
 */
class HWBL_Auth_Nonce_Test extends TestCase {

	/**
	 * Reset stubs.
	 */
	protected function setUp(): void {
		HWBL_Test_Options::$options = array();
	}

	/**
	 * A nonce can be consumed once.
	 */
	public function test_nonce_is_single_use() {
		$nonce = HWBL_Auth_Nonce::issue();
		$this->assertNotSame( '', $nonce );
		$this->assertTrue( HWBL_Auth_Nonce::consume( $nonce ) );
		$this->assertFalse( HWBL_Auth_Nonce::consume( $nonce ) );
	}

	/**
	 * PKCE S256 matches the RFC 7636 example.
	 */
	public function test_pkce_s256() {
		$verifier  = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
		$challenge = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';
		$this->assertTrue( HWBL_Auth_Nonce::pkce_matches( $verifier, $challenge ) );
		$this->assertFalse( HWBL_Auth_Nonce::pkce_matches( $verifier . 'x', $challenge ) );
	}

	/**
	 * Apple nonce hash is SHA-256 hex.
	 */
	public function test_apple_nonce_hash() {
		$this->assertSame( hash( 'sha256', 'abc' ), HWBL_Auth_Nonce::apple_nonce_hash( 'abc' ) );
	}
}
