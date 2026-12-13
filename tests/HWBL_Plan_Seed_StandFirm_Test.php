<?php
/**
 * Stand Firm plan seed tests.
 *
 * @package Hidden_Word_Bible_Lessons
 */

use PHPUnit\Framework\TestCase;

/**
 * Class HWBL_Plan_Seed_StandFirm_Test
 */
class HWBL_Plan_Seed_StandFirm_Test extends TestCase {

	/**
	 * Expected day => verse_ref (NIV edition anchors).
	 *
	 * @var array<int, string>
	 */
	private static $anchors = array(
		1  => '1 Corinthians 16:13–14',
		2  => 'James 1:19–20',
		3  => '2 Timothy 3:16–17',
		4  => 'Job 31:1',
		5  => 'Psalm 50:14–15',
		6  => 'Luke 15:17–20',
		7  => '2 Corinthians 1:3–4',
		8  => 'Proverbs 27:17',
		9  => 'Matthew 18:15',
		10 => 'Colossians 3:23–24',
		11 => '1 Timothy 5:8',
		12 => 'Micah 6:8',
		13 => 'Galatians 6:1–2',
		14 => 'Malachi 2:14–15',
		15 => 'Joel 2:25',
		16 => 'Luke 18:1–8',
	);

	/**
	 * Reset in-memory posts/meta.
	 */
	protected function setUp(): void {
		$GLOBALS['hwbl_test_posts']         = array();
		$GLOBALS['hwbl_test_post_meta']     = array();
		$GLOBALS['hwbl_test_next_post_id']  = 5000;
		HWBL_Test_Options::$options         = array();
	}

	/**
	 * Seed Stand Firm and assert day shape + full bodies.
	 */
	public function test_stand_firm_seed_has_sixteen_full_days() {
		if ( ! function_exists( 'get_posts' ) ) {
			/**
			 * @param array $args Args.
			 * @return array
			 */
			function get_posts( $args = array() ) { // phpcs:ignore
				unset( $args );
				return array();
			}
		}
		if ( ! function_exists( 'wp_update_post' ) ) {
			/**
			 * @param array $postarr Post.
			 * @param bool  $wp_error Error flag.
			 * @return int|WP_Error
			 */
			function wp_update_post( $postarr, $wp_error = false ) {
				$id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
				if ( $id > 0 ) {
					$GLOBALS['hwbl_test_posts'][ $id ] = array_merge(
						(array) ( $GLOBALS['hwbl_test_posts'][ $id ] ?? array() ),
						$postarr
					);
				}
				return $id > 0 ? $id : ( $wp_error ? new WP_Error( 'missing', 'missing' ) : 0 );
			}
		}
		if ( ! function_exists( 'get_post' ) ) {
			/**
			 * @param int $id Post ID.
			 * @return object|null
			 */
			function get_post( $id ) {
				$row = $GLOBALS['hwbl_test_posts'][ (int) $id ] ?? null;
				if ( ! $row ) {
					return null;
				}
				return (object) array(
					'ID'           => (int) $id,
					'post_title'   => (string) ( $row['post_title'] ?? '' ),
					'post_content' => (string) ( $row['post_content'] ?? '' ),
					'post_status'  => (string) ( $row['post_status'] ?? '' ),
					'post_type'    => (string) ( $row['post_type'] ?? '' ),
				);
			}
		}
		if ( ! function_exists( 'get_the_title' ) ) {
			/**
			 * @param int $id Post ID.
			 * @return string
			 */
			function get_the_title( $id = 0 ) {
				$p = get_post( $id );
				return $p ? (string) $p->post_title : '';
			}
		}

		require_once HWBL_PLUGIN_DIR . 'includes/class-cpt-plan.php';
		require_once HWBL_PLUGIN_DIR . 'includes/class-plan-seed.php';

		HWBL_Plan_Seed::seed_stand_firm_plan();

		$this->assertNotEmpty( $GLOBALS['hwbl_test_posts'] );
		$plan_id = (int) array_key_last( $GLOBALS['hwbl_test_posts'] );
		$post    = $GLOBALS['hwbl_test_posts'][ $plan_id ];
		$this->assertSame( 'publish', $post['post_status'] );
		$this->assertStringContainsString( 'New International Version', (string) $post['post_content'] );
		$this->assertStringContainsString( 'Leader\'s Guide', (string) $post['post_content'] );

		$days = $GLOBALS['hwbl_test_post_meta'][ $plan_id ][ HWBL_CPT_Plan::META_DAYS ] ?? array();
		$this->assertCount( 16, $days );

		foreach ( $days as $i => $day ) {
			$n = $i + 1;
			$this->assertSame( $n, (int) $day['day'] );
			$this->assertNotSame( '', trim( (string) $day['title'] ) );
			$this->assertSame( self::$anchors[ $n ], (string) $day['verse_ref'] );
			$body  = (string) $day['body'];
			$plain = wp_strip_all_tags( $body );
			// Day 2 is ~989 words after markdown markers are not counted as words.
			$this->assertGreaterThanOrEqual( 900, str_word_count( $plain ), "Day {$n} too short" );
			$this->assertStringNotContainsString( '**', $body );
			$this->assertStringNotContainsString( '##', $body );
			$this->assertStringNotContainsString( 'Anchor:', $body );
		}

		$this->assertSame( 'men', (string) ( $GLOBALS['hwbl_test_post_meta'][ $plan_id ][ HWBL_CPT_Plan::META_TOPIC ] ?? '' ) );
	}
}
