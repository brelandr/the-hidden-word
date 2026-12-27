<?php
/**
 * Publication checks for lesson and plan helpers.
 *
 * @package Hidden_Word_Bible_Lessons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class HWBL_Content_Access
 */
class HWBL_Content_Access {

	/**
	 * Whether the current user may read a lesson through public/study APIs.
	 *
	 * @param int $lesson_id Lesson ID.
	 * @return bool
	 */
	public static function can_read_lesson( $lesson_id ) {
		$lesson_id = (int) $lesson_id;
		$post      = get_post( $lesson_id );
		if ( ! $post || ! class_exists( 'HWBL_CPT_Lesson' ) || ! HWBL_CPT_Lesson::is_lesson_post_type( $post->post_type ) ) {
			return false;
		}
		return 'publish' === $post->post_status || current_user_can( 'read_post', $lesson_id );
	}

	/**
	 * Whether the current user may read a plan through public/study APIs.
	 *
	 * @param int $plan_id Plan ID.
	 * @return bool
	 */
	public static function can_read_plan( $plan_id ) {
		$plan_id = (int) $plan_id;
		$post    = get_post( $plan_id );
		if ( ! $post || ! class_exists( 'HWBL_CPT_Plan' ) || HWBL_CPT_Plan::POST_TYPE !== $post->post_type ) {
			return false;
		}
		return 'publish' === $post->post_status || current_user_can( 'read_post', $plan_id );
	}
}
