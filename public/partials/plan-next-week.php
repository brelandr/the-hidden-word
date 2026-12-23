<?php
/**
 * Continue / start the next week in a reading-plan series.
 *
 * @package Hidden_Word_Bible_Lessons
 *
 * @var array $next_plan Next week payload.
 * @var bool  $logged_in Whether the reader is signed in.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Included from plan-day.php, so these locals belong to that template scope.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( empty( $next_plan['url'] ) || empty( $next_plan['title'] ) ) {
	return;
}

$next_title = (string) $next_plan['title'];
$button     = $logged_in
	? sprintf(
		/* translators: %s: next plan title */
		__( 'Start %s', 'hidden-word-bible-lessons' ),
		$next_title
	)
	: sprintf(
		/* translators: %s: next plan title */
		__( 'Open %s', 'hidden-word-bible-lessons' ),
		$next_title
	);
?>
<section class="hwbl-plan__next-week" aria-label="<?php esc_attr_e( 'Next week in this series', 'hidden-word-bible-lessons' ); ?>">
	<h2 class="hwbl-plan__next-week-title"><?php esc_html_e( 'Continue to the next week', 'hidden-word-bible-lessons' ); ?></h2>
	<p class="hwbl-plan__next-week-copy"><?php esc_html_e( 'You do not have to search for the next week. Open it here, and pick up where this series continues.', 'hidden-word-bible-lessons' ); ?></p>
	<p class="hwbl-plan__next-week-action">
		<a class="hwbl-btn" href="<?php echo esc_url( (string) $next_plan['url'] ); ?>"><?php echo esc_html( $button ); ?></a>
	</p>
	<?php if ( empty( $logged_in ) ) : ?>
		<p class="hwbl-plan__next-week-hint"><?php esc_html_e( 'Sign in to save your place as you go.', 'hidden-word-bible-lessons' ); ?></p>
	<?php endif; ?>
</section>
