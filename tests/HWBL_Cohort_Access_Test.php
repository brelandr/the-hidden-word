<?php
/**
 * Cohort capability and roster scope tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

require_once HWBL_PLUGIN_DIR . 'premium/includes/class-cohort.php';
require_once HWBL_PLUGIN_DIR . 'includes/class-pastor-notes.php';

/**
 * Class HWBL_Cohort_Access_Test
 */
class HWBL_Cohort_Access_Test extends TestCase {

	/**
	 * Reset capability and meta stubs.
	 */
	protected function setUp(): void {
		$GLOBALS['hwbl_test_user_id']   = 8;
		$GLOBALS['hwbl_test_caps']      = array( 'read' => true );
		$GLOBALS['hwbl_test_post_meta'] = array();
	}

	/**
	 * Clear test globals.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['hwbl_test_caps'], $GLOBALS['hwbl_test_post_meta'] );
	}

	/**
	 * Cohort CPT does not use ordinary post capabilities.
	 */
	public function test_cohort_caps_are_not_post_caps() {
		$caps = THW_Premium_Cohort::post_type_capabilities();
		$this->assertSame( THW_Premium_Cohort::MANAGE_CAP, $caps['create_posts'] );
		$this->assertSame( THW_Premium_Cohort::MANAGE_CAP, $caps['edit_posts'] );
		$this->assertNotSame( 'edit_posts', $caps['create_posts'] );
	}

	/**
	 * Contributor cannot manage cohorts.
	 */
	public function test_contributor_cannot_manage_cohorts() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'       => true,
			'edit_posts' => true,
		);
		$this->assertFalse( THW_Premium_Cohort::can_manage_cohorts() );
	}

	/**
	 * Group Leader cap alone does not open every roster.
	 */
	public function test_group_leader_cannot_view_other_roster() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'             => true,
			'edit_thw_cohorts' => true,
		);
		$GLOBALS['hwbl_test_post_meta'][44]['_thw_leader_user_id'] = 99;
		$this->assertFalse( THW_Premium_Cohort::can_view_roster( 44 ) );
	}

	/**
	 * Assigned leader can view that cohort roster.
	 */
	public function test_assigned_leader_can_view_own_roster() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'             => true,
			'edit_thw_cohorts' => true,
		);
		$GLOBALS['hwbl_test_post_meta'][44]['_thw_leader_user_id'] = 8;
		$this->assertTrue( THW_Premium_Cohort::can_view_roster( 44 ) );
	}

	/**
	 * Editors can view any roster.
	 */
	public function test_editor_can_view_any_roster() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'              => true,
			'edit_others_posts' => true,
		);
		$GLOBALS['hwbl_test_post_meta'][44]['_thw_leader_user_id'] = 99;
		$this->assertTrue( THW_Premium_Cohort::can_view_roster( 44 ) );
	}

	/**
	 * Contributor cannot manage shared study notes.
	 */
	public function test_contributor_cannot_edit_pastor_notes() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'       => true,
			'edit_posts' => true,
		);
		$this->assertFalse( HWBL_Pastor_Notes::can_edit() );
	}

	/**
	 * Editor can manage shared study notes.
	 */
	public function test_editor_can_edit_pastor_notes() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'              => true,
			'edit_others_posts' => true,
		);
		$this->assertTrue( HWBL_Pastor_Notes::can_edit() );
	}
}
