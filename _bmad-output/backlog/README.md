# The backlog moved to Jira

On 2026-12-23 the open backlog moved to the Jira space `PQM`. This folder keeps the done and dropped tickets and the plans as the archive; new tickets are created in Jira, not here. The Jira site's address is in the private workspace's Jira page (`connectors/jira.md`), not in this repository. BMad's ticket store is set to Jira in `_bmad/custom/ticketing-store-config.toml`.

## Epics

| Key | Epic |
|---|---|
| `PQM-1` | Review loop |
| `PQM-2` | Setup and workflow |
| `PQM-3` | Website and listing |
| `PQM-4` | Author voice |
| `PQM-5` | Models and settings |
| `PQM-7` | Release and quality |

`PQM-6` was merged into `PQM-4` and sits in Rejected.

## Tickets whose file was removed (40)

| Old number | Old file | Jira key | Summary | Epic |
|---|---|---|---|---|
| 4 | `story-chat-provider-contract-doc.md` | `PQM-38` | Any chat tool can drive the workflow from a documented webhook contract | `PQM-2` |
| 22 | `story-n8n-workflow-generator-review.md` | `PQM-39` | The n8n workflow generator is reviewed end to end with the plugin | `PQM-2` |
| 25 | `story-ai-model-provider-and-model-picker.md` | `PQM-22` | The AI Model section picks a provider, then a model, across Anthropic, OpenAI and Google | `PQM-5` |
| 28 | `story-settings-tabs-ux-review.md` | `PQM-23` | The tabbed Settings page passes a full UX and behavior review | `PQM-5` |
| 29 | `story-usage-and-cost-tab.md` | `PQM-24` | A Settings tab shows AI usage and limits what model calls may consume | `PQM-5` |
| 30 | `story-free-models.md` | `PQM-28` | The AI Model section can use free models | `PQM-5` |
| 37 | `story-author-voice-on-profile.md` | `PQM-29` | Each author writes in their own voice, within the editorial standards | `PQM-4` |
| 39 | `story-scores-by-author.md` | `PQM-30` | An author sees which of their own posts to strengthen next (reframed on 2026-12-23 to follow the North Star; first "An Administrator sees scores by author and spots who needs help") | `PQM-4` |
| 53 | `story-value-messaging-kpis.md` | `PQM-43` | The promotional wording states the plugin's added value in measured KPIs | `PQM-3` |
| 60 | `story-copywriting-skill-one-messaging-source.md` | `PQM-44` | A copywriting skill writes every public surface from one messaging source | `PQM-3` |
| 61 | `story-in-plugin-nudges-free-to-pro.md` | `PQM-45` | The plugin's upgrade and engagement moments nudge an interested user without nagging | `PQM-3` |
| 62 | `story-freemius-surfaces-carry-the-brand-copy.md` | `PQM-49` | The Freemius surfaces a buyer meets carry the brand's copy | `PQM-3` |
| 63 | `story-interest-capture-and-follow-up.md` | `PQM-50` | An interested visitor who is not ready can leave an email and hears from us again | `PQM-3` |
| 69 | `story-danger-zone-deletes-plugin-data.md` | `PQM-16` | A Danger Zone on Settings lets an Administrator delete the plugin's data without uninstalling | `PQM-7` |
| 81 | `chore-secrets-cleanup-at-end-of-development.md` | `PQM-8` | No secret handed to an agent outlives the plugin's development | `PQM-7` |
| 83 | `story-image-prompt-agent.md` | `PQM-34` | An Image Prompt agent turns a post into an image-generation prompt in the blog's visual style | `PQM-1` |
| 110 | `spike-hosted-workflow-plan.md` | `PQM-51` | Decide whether PostQuality should offer a hosted workflow plan for sites without their own n8n | `PQM-2` |
| 119 | `story-template-proven-on-n8n-3.md` | `PQM-10` | The workflow template is proven on n8n 3's first stable release | `PQM-2` |
| 123 | `story-claude-fable-5-2-gets-a-usable-result.md` | `PQM-35` | A model entered as a Custom model ID gets a usable result from every agent | `PQM-5` |
| 126 | `story-local-walk-works-from-an-agent-shell-on-a-clean-pinned-site.md` | `PQM-17` | The local verification walk works from an agent's shell on a clean site kept at an old WordPress | `PQM-7` |
| 127 | `story-privacy-policy-says-what-deletion-leaves-of-the-freemius-sdk.md` | `PQM-18` | The privacy policy says what deleting the plugin leaves of Freemius's record | `PQM-7` |
| 133 | `story-score-trend-gives-each-week-s-value-to-keyboard-and-screen-reader-users.md` | `PQM-19` | The Dashboard's score trend gives each week's value to keyboard and screen-reader users | `PQM-7` |
| 134 | `story-an-author-s-voice-is-drafted-from-their-published-posts.md` | `PQM-36` | An author's voice is drafted from their published posts | `PQM-4` |
| 145 | `bug-result-tabs-show-stored-keys-and-the-review-status-for-other.md` | `PQM-20` | Result tabs show stored keys and the Review status for other agents | `PQM-7` |
| 146 | `bug-post-reviews-and-the-dashboard-break-at-800-px-in-rtl-and-on.md` | `PQM-21` | Post Reviews and the Dashboard break at 800 px, in RTL and on translated sites | `PQM-7` |
| 147 | `bug-admin-copy-names-fields-steps-and-n8n-labels-the-user-does-n.md` | `PQM-25` | Admin copy names fields, steps and n8n labels the user does not see | `PQM-7` |
| 148 | `bug-deleting-the-pro-build-and-opening-its-pricing-page-write-ph.md` | `PQM-26` | Deleting the Pro build and opening its pricing page write PHP warnings to debug.log | `PQM-7` |
| 149 | `bug-an-in-place-update-leaves-the-stored-database-version-at-the.md` | `PQM-9` | An in-place update leaves the stored database version at the old release | `PQM-7` |
| 150 | `story-the-terms-the-readme-changelog-and-the-site-copy-match-the-p.md` | `PQM-57` | The Terms, the readme Changelog and the site copy match the plugin; vendor scan scope decided | `PQM-3` |
| 152 | `story-a-categories-action-proposes-a-category-for-each-published-post.md` | `PQM-40` | A Categories action proposes a category per published post; a person accepts each proposal | `PQM-1` |
| 158 | `chore-the-shipped-links-name-the-renamed-github-repository.md` | `PQM-27` | The shipped links name the renamed GitHub repository | `PQM-7` |
| 175 | `chore-the-anthropic-key-is-sent-in-the-header-the-docs-recommend.md` | `PQM-41` | The Anthropic key is sent in the header the docs recommend | `PQM-5` |
| 185 | `story-the-model-list-names-opus-5-6-and-sonnet-5-6.md` | `PQM-42` | The model list names Opus 5.6 and Sonnet 5.6, and the default is reviewed | `PQM-5` |
| 186 | `story-build-tooling-wordpress-scripts-38-and-eslint-plugin-30.md` | `PQM-31` | The build tooling moves to @wordpress/scripts 38 and @wordpress/eslint-plugin 30 | `PQM-7` |
| 187 | `story-a-workflow-fix-reaches-existing-sites-without-a-forced-re-import.md` | `PQM-58` | A workflow fix reaches existing sites without a forced re-import | `PQM-2` |
| 188 | `chore-accepted-plugin-check-warnings-carry-their-reason.md` | `PQM-32` | Accepted Plugin Check warnings carry their reason at the line | `PQM-7` |
| 189 | `story-the-update-preview-shows-what-changed.md` | `PQM-59` | The update preview shows what changed | `PQM-3` |
| 190 | `story-the-wordpress-org-listing-copy-is-reviewed.md` | `PQM-13` | The WordPress.org listing's copy is reviewed | `PQM-3` |
| 191 | `story-a-writer-runs-commands-on-a-post-that-is-still-a-draft.md` | `PQM-46` | A writer runs commands on a post that is still a draft | `PQM-1` |
| 192 | `bug-the-privacy-policy-says-the-workflow-reads-the-post-through-the-rest-api-and-it-does-not.md` | `PQM-33` | The privacy policy says the workflow reads the post through the REST API, and it does not | `PQM-7` |

## Tickets that had no file on `main`

Filed on a branch (pull request #161) that was closed in favour of Jira, so there was nothing to remove:

| Old number | Jira key | Summary | Epic |
|---|---|---|---|
| 193 | `PQM-14` | The public wording leads with what to do next, not with the score | `PQM-3` |
| 194 | `PQM-15` | docs/brand.md follows the North Star | `PQM-3` |
| 195 | `PQM-11` | Do the screens and the AI prompts keep the North Star's five principles? | `PQM-4` |
| 196 | `PQM-37` | The GitHub settings found on 2026-12-23 are decided and tidied | `PQM-7` |

## Not migrated

- 184, `bug-a-post-with-an-empty-title-shows-as-blank-on-post-reviews-and-the-dashboard.md`: its fix merged on 2026-12-22 (PR #150), so it has no Jira item and its file stays here; the owner marked it done on 2026-12-23.

## New stories added in Jira on 2026-12-23

These have no old number.

| Jira key | Summary | Epic |
|---|---|---|
| `PQM-47` | A writer filters Post Reviews by author and date | `PQM-1` |
| `PQM-48` | A writer chooses which columns Post Reviews shows | `PQM-1` |
| `PQM-52` | A writer deletes or hides a post's review results | `PQM-1` |
| `PQM-53` | A writer shows or hides the PostQuality box in the post editor | `PQM-1` |
| `PQM-56` | A writer sees up to 100 posts at once on Post Reviews | `PQM-1` |
| `PQM-54` | An expert edits the scoring criteria of the generated n8n workflow | `PQM-2` |
| `PQM-12` | Every price on the site shows its currency | `PQM-3` |
| `PQM-55` | A release no longer needs a hand edit of version numbers on the site | `PQM-3` |
| `PQM-60` | The website's content is reviewed against the North Star and says what the product is for | `PQM-3` |

One more new story, "A writer runs a review on a post that is still a draft", has no Jira key of its own in the migration record; ticket 191 (`PQM-46`) covers the same ground.
