---
name: north-star
description: Owner decision 2026-12-23 — docs/north-star.md holds mission, vision, five principles, refusals and one test question; it wins over other documents; brand.md, the tagline, the readme's and README's opening lines and the banners follow it since PQM-15 and PQM-14 (2026-12-23); the site's tagline, the rest of the listing, the screens and the prompts wait for their tickets
metadata:
  type: project
---

Decided 2026-12-23 (owner, chore `north-star`): `docs/north-star.md` is the one page of mission, vision, five principles (author first, inspire never monitor, voice stays the author's, suggestions lead and the score follows, house rules stay light), what the project refuses and the test "after this, will the author want to write more, or less?". It wins where another document disagrees; `AGENTS.md` tells agents to read it before any product, UX or copy decision, and the README's Vision line points to it.

The first feedback it comes from is quoted on the page; its source is kept in the owner's private records, not named on the public page (recommended option, open to change in the pull request).

Brought in line on 2026-12-23: `docs/brand.md`'s audience, voice, value proposition, copy rules and order of messages (PQM-15); the tagline everywhere in this repository (`docs/brand.md`, `readme.txt`, the plugin header, the two banners), the readme's first paragraph, Review and Dashboard lines and the README's opening and "Why this exists" (PQM-14). The listing's last Description paragraph, Installation and FAQ were reviewed sentence by sentence against the code (PQM-13: the page's button is Set up n8n, the FAQ says what n8n is and what Rewrite does to a post). Still waiting for their tickets: postquality.com's tagline (`_config.yml`, the sharing card) and its two Review sentences, in a site pull request after the release that ships the new readme (PQM-14); the site's restatements of the listing's changed sentences, in a site pull request after that release (PQM-13); the screens and the AI prompts (PQM-11). `tests/harness/release-header-harness.php` checks that the readme's short description is `docs/brand.md`'s tagline row, verbatim.

Related: [[user-paths]], [[voice-layers]].
