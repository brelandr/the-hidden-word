# Security acknowledgment — Google / Apple sign-in (December 2026)

Thank you **kta1kri** for responsibly reporting that Sign in with Google could trust an unverified `email` claim and link WordPress accounts by email instead of by the stable provider `sub`. The issue was reproduced in a local lab only; we appreciate the clear write-up and the fix guidance (`email_verified` + sub-only linking).

**Fixed in Hidden Word Bible Lessons 2.5.0** ([WordPress.org](https://wordpress.org/plugins/hidden-word-bible-lessons/)). The same check shipped in 2.4.0; 2.5.0 is the security update whose public changelog thanks you by name.

We applied the same hardening across our other companion OAuth integrations (NewsWK App API, Vicksburg App API, Wedding Party RSVP Pro, Trade Dispatch Pro).

Thank you again for the prayer-request reports. 2.5.1 limited each cohort wall to that cohort’s members. 2.5.2 limits the wp-admin Prayer Requests list to people who can edit others’ posts, and stops storing the prayer text in the post title.

Thank you for the app-connect report. 2.5.3 rejects a return link that already has a query string, so a second `site` cannot be placed ahead of the church that issued the one-time code.

Thank you for the reading-plan journal report. 2.5.5 limits the leader inbox to people who can edit others' posts, or to a leader of a cohort, and a leader sees only members of the cohorts they lead. Contributors and Authors can no longer read those shared reflections.

Thank you for the church-directory report. Hub registration now requires a one-time challenge from the church site, keeps listing updates pending for hub review, and refuses private or redirected verification fetches. That fix is in 2.5.7 on WordPress.org.

The public readme thanks you once, and names every report you sent.

If you need a contact address for future reports, please use the plugin security policy on thehiddenword.org once `security.txt` delivery is corrected (support@thehiddenword.org has bounced).