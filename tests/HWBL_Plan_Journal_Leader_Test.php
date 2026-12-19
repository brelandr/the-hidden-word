<?php
/**
 * Leader journal inbox permission tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

if ( ! class_exists( 'THW_Premium_Cohort' ) ) {
	/**
	 * Minimal cohort double for inbox permission tests.
	 */
	class THW_Premium_Cohort {
		const MEMBER_META = 'thw_cohort_id';

		/**
		 * @param int $cohort_id Cohort ID.
		 * @return int[]
		 */
		public static function get_member_user_ids( $cohort_id ) {
			unset( $cohort_id );
			return array();
		}
	}
}

require_once HWBL_PLUGIN_DIR . 'includes/class-plan-journal.php';

/**
 * Class HWBL_Plan_Journal_Leader_Test
 */
class HWBL_Plan_Journal_Leader_Test extends TestCase {

	/**
	 * Reset state.
	 */
	protected function setUp(): void {
		$GLOBALS['hwbl_test_user_id']    = 8;
		$GLOBALS['hwbl_test_caps']       = array( 'read' => true );
		$GLOBALS['hwbl_test_get_posts']  = array();
	}

	/**
	 * Clear capability map so other tests keep the default logged-in double.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['hwbl_test_caps'], $GLOBALS['hwbl_test_get_posts'] );
	}

	/**
	 * Contributor with edit_posts cannot open the leader inbox.
	 */
	public function test_contributor_cannot_view_shared() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'       => true,
			'edit_posts' => true,
		);
		$request = new WP_REST_Request( array( 'id' => 155 ) );
		$this->assertFalse( HWBL_Plan_Journal::can_view_shared( $request ) );
	}

	/**
	 * Author with edit_posts cannot open the leader inbox.
	 */
	public function test_author_cannot_view_shared() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'                   => true,
			'edit_posts'             => true,
			'edit_published_posts'   => true,
		);
		$request = new WP_REST_Request( array( 'id' => 155 ) );
		$this->assertFalse( HWBL_Plan_Journal::can_view_shared( $request ) );
	}

	/**
	 * Editor can open the leader inbox.
	 */
	public function test_editor_can_view_shared() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'               => true,
			'edit_posts'         => true,
			'edit_others_posts'  => true,
		);
		$request = new WP_REST_Request( array( 'id' => 155 ) );
		$this->assertTrue( HWBL_Plan_Journal::can_view_shared( $request ) );
	}

	/**
	 * Assigned cohort leader can open the inbox.
	 */
	public function test_assigned_leader_can_view_shared() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'             => true,
			'edit_thw_cohorts' => true,
		);
		$GLOBALS['hwbl_test_get_posts'] = array( 44 );
		$request = new WP_REST_Request( array( 'id' => 155 ) );
		$this->assertTrue( HWBL_Plan_Journal::can_view_shared( $request ) );
	}

	/**
	 * Group leader role without an assigned cohort cannot open the inbox.
	 */
	public function test_unassigned_leader_cannot_view_shared() {
		$GLOBALS['hwbl_test_caps'] = array(
			'read'             => true,
			'edit_thw_cohorts' => true,
		);
		$request = new WP_REST_Request( array( 'id' => 155 ) );
		$this->assertFalse( HWBL_Plan_Journal::can_view_shared( $request ) );
	}

	/**
	 * Subscriber cannot open the leader inbox.
	 */
	public function test_subscriber_cannot_view_shared() {
		$request = new WP_REST_Request( array( 'id' => 155 ) );
		$this->assertFalse( HWBL_Plan_Journal::can_view_shared( $request ) );
	}
}
