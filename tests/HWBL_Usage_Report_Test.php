<?php
/**
 * Usage report helper tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/includes/class-usage-report.php';

/**
 * Class HWBL_Usage_Report_Test
 */
class HWBL_Usage_Report_Test extends TestCase {

	/**
	 * Reset in-memory user meta.
	 */
	protected function setUp(): void {
		if ( class_exists( 'HWBL_Test_User_Meta' ) ) {
			HWBL_Test_User_Meta::$meta = array();
		}
	}

	/**
	 * Daily / weekly / monthly / yearly buckets.
	 */
	public function test_summarize_signups_buckets() {
		$dates = array(
			'2026-10-28 09:00:00',
			'2026-10-28 18:00:00',
			'2026-10-27 12:00:00',
			'2026-10-01 00:00:00',
			'2026-01-15 00:00:00',
			'2025-12-31 23:00:00',
		);
		$out   = HWBL_Usage_Report::summarize_signups( $dates, '2026-10-28' );

		$this->assertSame( 2, $out['today'] );
		$this->assertSame( 3, $out['week'] );
		$this->assertSame( 4, $out['month'] );
		$this->assertSame( 5, $out['year'] );
		$this->assertSame( 6, $out['all'] );
		$this->assertSame( 2, $out['by_day']['2026-10-28'] );
		$this->assertSame( 1, $out['by_day']['2026-10-27'] );
		$this->assertSame( 0, $out['by_day']['2026-10-20'] );
		$this->assertSame( 4, $out['by_month']['2026-10'] );
		$this->assertSame( 1, $out['by_month']['2026-01'] );
		$this->assertArrayHasKey( '2025-11', $out['by_month'] );
	}

	/**
	 * Stamped source wins over inferred flags.
	 */
	public function test_infer_source_prefers_stamp() {
		$this->assertSame( 'web', HWBL_Usage_Report::infer_source( 'web', true, true, '0' ) );
		$this->assertSame( 'google', HWBL_Usage_Report::infer_source( '', true, false, '' ) );
		$this->assertSame( 'apple', HWBL_Usage_Report::infer_source( '', false, true, '' ) );
		$this->assertSame( 'web', HWBL_Usage_Report::infer_source( '', false, false, '0' ) );
		$this->assertSame( 'web', HWBL_Usage_Report::infer_source( '', false, false, '1' ) );
		$this->assertSame( 'admin', HWBL_Usage_Report::infer_source( '', false, false, '' ) );
		$this->assertSame( 'admin', HWBL_Usage_Report::infer_source( 'bogus', false, false, '' ) );
	}

	/**
	 * Stamp accepts only known channels.
	 */
	public function test_stamp_source() {
		$this->assertTrue( HWBL_Usage_Report::stamp_source( 9, 'google' ) );
		$this->assertSame( 'google', get_user_meta( 9, HWBL_Usage_Report::META_SIGNUP_SOURCE, true ) );
		$this->assertFalse( HWBL_Usage_Report::stamp_source( 9, 'facebook' ) );
		$this->assertFalse( HWBL_Usage_Report::stamp_source( 0, 'web' ) );
	}

	/**
	 * Plan progress completion uses completed_days vs length.
	 */
	public function test_plan_progress_and_completion() {
		$raw = array(
			'current_day'      => 7,
			'started_at'       => '2026-10-01T00:00:00+00:00',
			'last_advanced_at' => '2026-10-07T00:00:00+00:00',
			'completed_days'   => array( 1, 2, 3, 4, 5, 6, 7 ),
		);
		$p   = HWBL_Usage_Report::normalize_plan_progress( $raw );
		$this->assertTrue( $p['started'] );
		$this->assertTrue( HWBL_Usage_Report::plan_is_complete( $p, 7 ) );
		$this->assertFalse( HWBL_Usage_Report::plan_is_complete( $p, 8 ) );

		$empty = HWBL_Usage_Report::normalize_plan_progress( array() );
		$this->assertFalse( $empty['started'] );
		$this->assertFalse( HWBL_Usage_Report::plan_is_complete( $empty, 7 ) );
	}

	/**
	 * user_register default is admin only when unset.
	 */
	public function test_on_user_register_defaults_to_admin() {
		HWBL_Usage_Report::on_user_register( 4 );
		$this->assertSame( 'admin', get_user_meta( 4, HWBL_Usage_Report::META_SIGNUP_SOURCE, true ) );
		HWBL_Usage_Report::stamp_source( 5, 'apple' );
		HWBL_Usage_Report::on_user_register( 5 );
		$this->assertSame( 'apple', get_user_meta( 5, HWBL_Usage_Report::META_SIGNUP_SOURCE, true ) );
	}

	/**
	 * Source and progress labels.
	 */
	public function test_source_and_progress_labels() {
		$this->assertSame( 'Google', HWBL_Usage_Report::source_label( 'google' ) );
		$progress = HWBL_Usage_Report::normalize_plan_progress(
			array(
				'current_day'    => 3,
				'started_at'     => '2026-10-01T00:00:00+00:00',
				'completed_days' => array( 1, 2 ),
			)
		);
		$this->assertSame( 'Day 3 of 7 (2 done)', HWBL_Usage_Report::plan_progress_label( $progress, 7 ) );
		$done = HWBL_Usage_Report::normalize_plan_progress(
			array(
				'current_day'    => 7,
				'started_at'     => '2026-10-01T00:00:00+00:00',
				'completed_days' => array( 1, 2, 3, 4, 5, 6, 7 ),
			)
		);
		$this->assertSame( 'Complete', HWBL_Usage_Report::plan_progress_label( $done, 7 ) );
	}

	/**
	 * Signup window filter.
	 */
	public function test_registered_in_window() {
		require_once dirname( __DIR__ ) . '/includes/class-usage-report-detail.php';
		$this->assertTrue( HWBL_Usage_Report_Detail::registered_in_window( '2026-10-28 09:00:00', 'today', '2026-10-28' ) );
		$this->assertFalse( HWBL_Usage_Report_Detail::registered_in_window( '2026-10-27 09:00:00', 'today', '2026-10-28' ) );
		$this->assertTrue( HWBL_Usage_Report_Detail::registered_in_window( '2026-10-22 00:00:00', 'week', '2026-10-28' ) );
		$this->assertFalse( HWBL_Usage_Report_Detail::registered_in_window( '2026-10-21 00:00:00', 'week', '2026-10-28' ) );
		$this->assertTrue( HWBL_Usage_Report_Detail::registered_in_window( '2026-01-01 00:00:00', 'year', '2026-10-28' ) );
		$this->assertFalse( HWBL_Usage_Report_Detail::registered_in_window( '2025-12-31 00:00:00', 'year', '2026-10-28' ) );
		$this->assertTrue( HWBL_Usage_Report_Detail::registered_in_window( '2020-01-01 00:00:00', '', '2026-10-28' ) );
	}
}
