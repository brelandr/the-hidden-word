<?php
/**
 * Crisis guard phrase detection tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

/**
 * Class HWBL_Crisis_Guard_Test
 */
class HWBL_Crisis_Guard_Test extends TestCase {

	/**
	 * Load the crisis guard class.
	 */
	public static function setUpBeforeClass(): void {
		if ( ! function_exists( 'esc_html_e' ) ) {
			/**
			 * @param string $text Text.
			 */
			function esc_html_e( $text ) {
				echo htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
			}
		}
		require_once dirname( __DIR__ ) . '/includes/class-crisis-guard.php';
	}

	/**
	 * Crisis phrases are detected.
	 */
	public function test_detects_crisis_phrases() {
		$this->assertTrue( HWBL_Crisis_Guard::is_crisis( 'I want to kill myself tonight' ) );
		$this->assertTrue( HWBL_Crisis_Guard::is_crisis( 'thinking about suicide' ) );
	}

	/**
	 * Ordinary anxiety is not treated as a crisis.
	 */
	public function test_ignores_ordinary_anxiety() {
		$this->assertFalse( HWBL_Crisis_Guard::is_crisis( 'I feel anxious about work' ) );
	}

	/**
	 * Helpline copy includes 988 and IASP.
	 */
	public function test_helpline_copy() {
		$this->assertNotFalse( strpos( HWBL_Crisis_Guard::helpline_plain(), '988' ) );
		$this->assertNotFalse( strpos( HWBL_Crisis_Guard::helpline_html(), 'iasp.info' ) );
	}
}
