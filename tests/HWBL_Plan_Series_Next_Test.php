<?php
/**
 * Series week parsing, next-week targets, and Next Chapter seed shape.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

/**
 * Class HWBL_Plan_Series_Next_Test
 */
class HWBL_Plan_Series_Next_Test extends TestCase {

	/**
	 * Load plan helpers.
	 */
	public static function setUpBeforeClass(): void {
		require_once HWBL_PLUGIN_DIR . 'includes/class-cpt-plan.php';
	}

	/**
	 * Divorce Recovery weeks parse from titles.
	 */
	public function test_divorce_recovery_week_parse() {
		$parsed = HWBL_CPT_Plan::parse_series_week( 'Week 3: Carrying the Family Forward (7 days)', 'divorce-recovery' );
		$this->assertSame( 'divorce-recovery-weeks', $parsed['series'] );
		$this->assertSame( 3, $parsed['week'] );
	}

	/**
	 * Companion weeks parse from titles.
	 */
	public function test_next_chapter_week_parse() {
		$parsed = HWBL_CPT_Plan::parse_series_week( 'The Next Chapter — Week 2: What Am I Really Looking For? (7 days)', 'divorce-recovery' );
		$this->assertSame( 'next-chapter', $parsed['series'] );
		$this->assertSame( 2, $parsed['week'] );
	}

	/**
	 * Week 5 of Divorce Recovery continues into The Next Chapter.
	 */
	public function test_week_five_continues_into_next_chapter() {
		$target = HWBL_CPT_Plan::next_series_target(
			array(
				'series' => 'divorce-recovery-weeks',
				'week'   => 5,
			)
		);
		$this->assertSame( 'next-chapter', $target['series'] );
		$this->assertSame( 1, $target['week'] );
	}

	/**
	 * Mid-series weeks advance by one.
	 */
	public function test_mid_series_advances_one_week() {
		$target = HWBL_CPT_Plan::next_series_target(
			array(
				'series' => 'next-chapter',
				'week'   => 2,
			)
		);
		$this->assertSame( 'next-chapter', $target['series'] );
		$this->assertSame( 3, $target['week'] );
	}

	/**
	 * List order keeps Divorce Recovery weeks, then The Next Chapter.
	 */
	public function test_list_sort_keeps_series_order() {
		$plans = array(
			array(
				'title' => 'The Next Chapter — Week 1: Am I Ready? (7 days)',
				'topic' => 'divorce-recovery',
			),
			array(
				'title' => 'Week 2: The Honest Ache (7 days)',
				'topic' => 'divorce-recovery',
			),
			array(
				'title' => 'Week 1: When the Ground Gives Way (7 days)',
				'topic' => 'divorce-recovery',
			),
			array(
				'title' => 'The Next Chapter — Week 2: What Am I Really Looking For? (7 days)',
				'topic' => 'divorce-recovery',
			),
		);
		usort( $plans, array( 'HWBL_CPT_Plan', 'compare_list_order' ) );
		$this->assertSame( 'Week 1: When the Ground Gives Way (7 days)', $plans[0]['title'] );
		$this->assertSame( 'Week 2: The Honest Ache (7 days)', $plans[1]['title'] );
		$this->assertSame( 'The Next Chapter — Week 1: Am I Ready? (7 days)', $plans[2]['title'] );
		$this->assertSame( 'The Next Chapter — Week 2: What Am I Really Looking For? (7 days)', $plans[3]['title'] );
	}

	/**
	 * Phase 21 seed keeps all 35 days and the recommended pastoral edits.
	 */
	public function test_phase21_seed_keeps_full_study_and_edits() {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', true );
		}
		require_once HWBL_PLUGIN_DIR . 'includes/data/plan-seed-phase21.php';
		$plans = hwbl_plan_seed_phase21_definitions();
		$this->assertCount( 5, $plans );
		$day_count = 0;
		foreach ( $plans as $plan ) {
			$this->assertSame( 'divorce-recovery', $plan['topic'] );
			$this->assertCount( 7, $plan['days'] );
			$day_count += count( $plan['days'] );
			$this->assertNotSame( '', $plan['content'] );
		}
		$this->assertSame( 35, $day_count );
		$this->assertStringContainsString( 'not a guarantee of another spouse', $plans[0]['days'][0]['body'] );
		$this->assertStringContainsString( '1 Corinthians 7:10', $plans[0]['days'][4]['body'] );
		$this->assertStringContainsString( 'mutual and agreed', $plans[2]['days'][2]['body'] );
		$this->assertStringContainsString( 'counsel to take to your pastor', $plans[3]['days'][0]['body'] );
		$this->assertStringContainsString( 'counsel, not a law', $plans[3]['days'][1]['body'] );
		$this->assertStringContainsString( 'earliest manuscripts differ', $plans[3]['days'][2]['body'] );
		$this->assertStringContainsString( 'gathered church', $plans[3]['days'][4]['body'] );
		$this->assertStringContainsString( 'whether your spouse left, you filed', $plans[0]['content'] );
		$this->assertStringContainsString( '50 Questions to Ask Before You Marry Again', $plans[4]['content'] );
		$this->assertStringContainsString( 'mutually agreed transparency', $plans[4]['content'] );
		$this->assertStringNotContainsString( 'A note before you post', $plans[0]['content'] );
	}
}
