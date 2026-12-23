---
name: copywriting
description: Write or review the text of one public surface of PostQuality Content Review Manager (the WordPress.org listing, the banners, the README, release notes, the GitHub About text, a postquality.com page, a Freemius text, a Pro line or other admin copy) from one canon, so the surfaces keep saying the same thing the North Star's way. Use when the user asks to write, rewrite, shorten or review public copy, a tagline, a description or a listing, or asks where a text lives.
---

# Copywriting Checklist

The skill writes or reviews one named surface at a time. It proposes text; it never edits the canon (`docs/north-star.md`, `docs/brand.md`, `docs/messaging.md`, `docs/policies/`) and never publishes a surface itself: the change goes through that surface's own item and pull request.

1. **Read the canon, in this order:** `docs/north-star.md` (its test question included), `docs/brand.md` § Voice & Tone, Value Proposition, Copy Rules and Naming, `docs/messaging.md` (PQM-43; while it does not exist, the value proposition of `docs/brand.md` and the lines of `postquality/readme.txt` are the only benefits you may state), the **Persona** line of `docs/user-paths.md`. Where two disagree, the North Star wins.
2. **Find the surface** in `docs/copy-surfaces.md`: its owning file or field, its limits and the statements it carries. A surface the page does not list: add its row first, in the same change.
3. **Write within its limits.** Count before you hand over: characters for the short description (150), bytes for `postquality/readme.txt` (under 10,240, read its size from the file first), the banner's and the sharing card's two lines. Use the full name at first mention, then "PostQuality" (§ Naming). Next step first, the score follows (North Star principle 4).
4. **Check each sentence against a source:** a feature against the code or `readme.txt`; a figure against `docs/cost-example.md` with its basis next to it ("measured 4 November 2026 on fictional posts…"); a price, plan or guarantee against ADR 0013, copied, never reworded; a policy sentence against `docs/policies/`, copied. A sentence with no source is cut or marked `[VERIFY]`. Then ask the test question: after this, will the author want to write more, or less?
5. **Per-surface rules:** the listing follows WordPress.org's readme conventions and keeps third-party trademarks out of the name, short description and imagery; admin copy is translatable in the text domain `postquality`, with a `/* translators: */` comment wherever a placeholder is used; the website's restated sentences change only after the plugin's (the site's `README.md` § Documentation drift), and `docs.md` and `features.md` quote the plugin word for word.
6. **Review, when asked to review:** return one row per sentence that breaks the North Star, the Copy Rules, the Naming rules or the messaging: the sentence, the rule it breaks, the rewrite, the reason. Change nothing; the owner decides.
7. **Hand over:** the text, its count against the limit, the source of each claim, and the list of surfaces that restate it and must follow (from `docs/copy-surfaces.md`'s Carries column: the site, the banners, the sharing card, the GitHub About text, Freemius).
8. **Write corrections back:** when the owner corrects the output, put the correction into this skill or propose it for the canon file it belongs to; never leave it in the chat.

## Refusals

- No claim, benefit or name the canon does not carry; no invented figure, and no figure without its measurement (value, basis, date). An unmeasured figure is never written, not even as an estimate.
- No name of a private person, no customer or tester, no site address but postquality.com and the WordPress.org and GitHub addresses of the project.
- Nothing that promises what the plugin does not do: a claim must be true of the whole product and of the build the surface sells (Free or Pro).
- No ranking or comparing of authors, no copy about a person instead of a post, no "required", "must" or "fails" for Editorial Standards (North Star, What we refuse; `docs/brand.md` § Copy Rules).
- No competitor named, no third-party trademark in a claim.
