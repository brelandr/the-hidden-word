# Security acknowledgment — Google / Apple sign-in (December 2026)

Thank you **kta1kri** for responsibly reporting that Sign in with Google could trust an unverified `email` claim and link WordPress accounts by email instead of by the stable provider `sub`. The issue was reproduced in a local lab only; we appreciate the clear write-up and the fix guidance (`email_verified` + sub-only linking).

**Fixed in Hidden Word Bible Lessons 2.5.0** ([WordPress.org](https://wordpress.org/plugins/hidden-word-bible-lessons/)). The same check shipped in 2.4.0; 2.5.0 is the security update whose public changelog thanks you by name.

We applied the same hardening across our other companion OAuth integrations (NewsWK App API, Vicksburg App API, Wedding Party RSVP Pro, Trade Dispatch Pro).

If you need a contact address for future reports, please use the plugin security policy on thehiddenword.org once `security.txt` delivery is corrected (support@thehiddenword.org has bounced).