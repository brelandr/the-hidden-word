<?php
/**
 * Disposable email blocking tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/includes/class-disposable-email.php';

/**
 * Class HWBL_Disposable_Email_Test
 */
class HWBL_Disposable_Email_Test extends TestCase {

	/**
	 * Known throwaway families are blocked, including subdomains.
	 */
	public function test_blocks_fckmail_and_searchmail() {
		$this->assertTrue( HWBL_Disposable_Email::is_disposable( 'abigail.abigail@pipaya.fckmail.online' ) );
		$this->assertTrue( HWBL_Disposable_Email::is_disposable( 'adelaide.adelaide30@gugizo.searchmail.club' ) );
		$this->assertTrue( HWBL_Disposable_Email::is_disposable( 'bot@mailinator.com' ) );
	}

	/**
	 * Real mailboxes used on this site stay allowed.
	 */
	public function test_allows_real_domains() {
		$this->assertFalse( HWBL_Disposable_Email::is_disposable( 'jaynjen@themyricks.com' ) );
		$this->assertFalse( HWBL_Disposable_Email::is_disposable( 'hhjhaver@juno.com' ) );
		$this->assertFalse( HWBL_Disposable_Email::is_disposable( 'brelandr@gmail.com' ) );
		$this->assertFalse( HWBL_Disposable_Email::is_disposable( 'r4f7f76f8y@privaterelay.appleid.com' ) );
	}

	/**
	 * Companion signup rejects disposable addresses.
	 */
	public function test_register_member_rejects_disposable() {
		update_option( 'hwbl_companion_self_signup', true );
		$result = HWBL_App_Connect::register_member( 'abigailg79', 'abigail.abigail@pipaya.fckmail.online', 'password123' );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'hwbl_disposable_email', $result->get_error_code() );
	}
}
