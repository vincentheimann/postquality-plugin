## What and why

<!-- One paragraph. Name the issue or the Jira key (PQM-n), and the plan in _bmad-output/ when there is one. -->

## Definition of Done

- [ ] KISS: the smallest change that solves the problem
- [ ] `php -l` on every touched PHP file and `node --check` on every touched JS file are clean
- [ ] Every harness in `tests/harness/` and `npm run test:unit` are green
- [ ] No WordPress debug errors or warnings
- [ ] REST endpoints answer correctly and every route has a `permission_callback`
- [ ] UI loading and error states handled
- [ ] A change existing sites meet without being told adds one line as a new file `docs/release-notes/unreleased/pqm-<nn>-<short-slug>.md`
- [ ] A REST or payload change is mirrored in `postquality/templates/n8n-workflow.json`, placeholders only
- [ ] Durable facts updated in `memory/`; significant decisions recorded in `docs/adr/`
- [ ] The version was not bumped by hand (release-please owns it)
