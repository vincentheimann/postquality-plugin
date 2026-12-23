# Contributing

Thanks for taking an interest in PostQuality Content Review Manager.

## Issues

Bug reports and feature requests are welcome as GitHub issues; the templates ask for what a fix needs (versions, steps, the WP_DEBUG output). Security problems go through [SECURITY.md](SECURITY.md), never a public issue.

## Pull requests

Pull requests from outside are accepted by prior agreement: open an issue first, say what you want to change and why, and wait for a go before writing code. This keeps the work aligned with the product's priorities ([docs/user-paths.md](docs/user-paths.md)) and avoids wasted effort.

Once agreed:

- Branch from `main` as `feat/…`, `fix/…` or `chore/…`; commit with [Conventional Commits](https://www.conventionalcommits.org/) (`fix(rest): refuse unknown commands`). Releases are cut from those messages by release-please, so the type and scope matter.
- Never bump the version: the `Version:` header, `POSTQUALITY_VERSION` and `package.json` belong to release-please.
- Before pushing, run what CI runs (the harness loop runs the files at the top of `tests/harness/` only; shared includes live in `tests/harness/lib/` and are never run alone):

  ```sh
  php -l <each touched PHP file>
  for f in tests/harness/*.php; do php "$f" || break; done
  npm run lint:js && npm run test:unit && npm run build
  ```

- To try a branch on a WordPress site, commit it, run `npm run zip` and install `dist/postquality-<branch>.zip` with Plugins → Add New → Upload Plugin → Replace current with uploaded. WordPress swaps the whole folder, so removed files go and the plugin stays active. Staying active means the activation code does not run: after a branch that changes the reviews table, deactivate and reactivate the plugin (safe, the uninstall runs only on Delete). Never use the Plugins screen's Delete link on a copy of the plugin while no other copy of it is active: it runs the uninstall, which drops the reviews table and the settings. A site on a 4.0.x build keeps the plugin in `post-quality-manager/`, where an upload adds a second plugin instead of replacing it: switch it first by [docs/local-verification.md](docs/local-verification.md#switching-from-a-40x-build), "Switching from a 4.0.x build".

- Follow [AGENTS.md](AGENTS.md): `PostQuality_` / `postquality_` / `POSTQUALITY_` prefixes on every name the plugin defines in code (stored names too since story 91, 2026-10-26; the old `pqm_` names live only in `PostQuality_Activator::LEGACY_NAMES`), WordPress APIs over raw SQL, sanitize and escape everything, nonces on forms and AJAX, a `permission_callback` on every REST route, native WP admin components. The Definition of Done there is the pull-request checklist.
- A change existing sites meet without being told (a new default, a new permission, a removed screen, a workflow re-import) adds one line, as a new file of its own in `docs/release-notes/unreleased/` (`pqm-<nn>-<short-slug>.md`), in the same pull request; never edit a shared notes file. The note's first line says its section: a fix starts with `## Fixed`, a change to something that already existed with `## What changed`, a step the site owner must take after updating with `## Upgrading from an earlier version`; only a note about something new starts straight with its bold first sentence (it goes under What's new). Example of a fix note, `docs/release-notes/unreleased/pqm-<nn>-pricing-page-title.md`:

  ```markdown
  ## Fixed

  **On Pro, the Pricing page has a title.** The Pricing page that a renewal link opens had no browser tab title. It now has the title "PostQuality – Pricing".
  ```
- When a REST route or the webhook payload changes, change `postquality/templates/n8n-workflow.json` to match, with `__PQM_*__` placeholders and no site-specific values.

Pull requests are merged by rebase, so keep every commit meaningful on its own.

## License

By contributing you agree that your contribution is licensed under GPL-2.0-or-later, like the plugin.
