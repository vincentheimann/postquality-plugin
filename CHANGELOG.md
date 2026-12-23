# Changelog

## [4.4.0](https://github.com/vincentheimann/postquality-plugin/compare/v4.3.0...v4.4.0) (2026-12-23)


### Features

* **cron:** scheduled reviews skip a post nobody changed since its latest result ([16faa63](https://github.com/vincentheimann/postquality-plugin/commit/16faa6388e8bde34b09c62b2624ed592ba10efba))
* **meta-box:** delete a post's results from the post editor ([d64551a](https://github.com/vincentheimann/postquality-plugin/commit/d64551a96cc75f46a42681aaf24ec06d9ba5a182))
* reviews: a writer who may not edit others' posts sees only their own posts' scores ([e301466](https://github.com/vincentheimann/postquality-plugin/commit/e30146601d213ab4b82d05d61d2f0de4eebc7e5a))


### Bug Fixes

* **cron:** a Settings save re-times scheduled reviews only when the schedule changed ([4cf24f4](https://github.com/vincentheimann/postquality-plugin/commit/4cf24f4e022105a9bc02328fb5680fccba59c17c))
* **cron:** an unchanged Settings save still mends a missing or stray schedule ([783bb13](https://github.com/vincentheimann/postquality-plugin/commit/783bb1381ee66acaaaef4080b832cfd5db7bfaa8))
* **cron:** every word on which posts a run picks says "updated since" ([1c88edc](https://github.com/vincentheimann/postquality-plugin/commit/1c88edc6a86f82a9118bc73cd40f53be97245901))
* **danger-zone:** delete only this site's data on a multisite network ([bf3092f](https://github.com/vincentheimann/postquality-plugin/commit/bf3092f45fc3720d94b61d344acba71ad7027ecc))
* **danger-zone:** say on a network which per-user data stays ([544b7d0](https://github.com/vincentheimann/postquality-plugin/commit/544b7d032004b4fafba9e6bbe294f40efb7065da))
* **meta-box:** the post title reaches the delete confirmation decoded and safe in its script ([18d8812](https://github.com/vincentheimann/postquality-plugin/commit/18d8812d608b79f90de594d0c82e478d365f72b9))
* **release:** the notes join keeps the notes when its file cannot be written ([bbb968b](https://github.com/vincentheimann/postquality-plugin/commit/bbb968b9fa3f34360159f372eaf7f6dc7867031a))
* **reviews:** a co-author reads the results of a post they may edit, and no user counts nothing ([c06ba34](https://github.com/vincentheimann/postquality-plugin/commit/c06ba340b1d4da26f48ac1fe148c63e7c77c4d63))
* **settings:** a model change says nothing about locked agent controls ([d42494e](https://github.com/vincentheimann/postquality-plugin/commit/d42494eb775e378ae414ce37ef992f4a8d18755a))
* **settings:** a page no role can change says so, never "an Administrator" ([a4999ec](https://github.com/vincentheimann/postquality-plugin/commit/a4999ec1fd4b8d7cb37e9a6217483077339a99ed))
* **settings:** a page with nothing to change says so and never shows no panel ([ee1d5b8](https://github.com/vincentheimann/postquality-plugin/commit/ee1d5b844233a435f33f975d3204a6d9751c9178))
* **settings:** every panel shows in every browser when the page's script does not run ([7b7d57b](https://github.com/vincentheimann/postquality-plugin/commit/7b7d57bfba4285180fe2191709fd629a4d329680))
* **settings:** say it when a saved value was corrected or refused ([7c1b044](https://github.com/vincentheimann/postquality-plugin/commit/7c1b044023be00dfc867d50a4c319436ca868d94))
* **settings:** screen readers get the Custom model hint, the locks and their changes ([cb4ea7d](https://github.com/vincentheimann/postquality-plugin/commit/cb4ea7db37e39a66c0804d850e84bd4375ed95a6))
* **settings:** the page's own words say what they mean ([00d4e16](https://github.com/vincentheimann/postquality-plugin/commit/00d4e169db2b087d3259aff15959d52eb46e9bb9))
* **uninstall:** clear the scheduled event that sends the next post of a batch ([a0e245b](https://github.com/vincentheimann/postquality-plugin/commit/a0e245b4d2400784e76cfedc3bbe236b5922e950))

## [4.3.0](https://github.com/vincentheimann/postquality-plugin/compare/v4.2.0...v4.3.0) (2026-12-23)


### Features

* **admin:** a review says how it moved since the previous one (PQM-62) ([e4722f0](https://github.com/vincentheimann/postquality-plugin/commit/e4722f0bc8a1e9e76f99c85084588e2094ca8ca0))
* **admin:** a review shows what would make the post stronger before the score (PQM-61) ([5bc19dc](https://github.com/vincentheimann/postquality-plugin/commit/5bc19dc03a37cbf1658cac01633efd2514ecf534))
* **admin:** Post Reviews page size (20, 50, 100) and a column choice ([c8dc852](https://github.com/vincentheimann/postquality-plugin/commit/c8dc8527adb50800b901e0b2e7c3c3514ea2b338))
* **admin:** PQM-47: Post Reviews filters by author and by update date ([e3034ba](https://github.com/vincentheimann/postquality-plugin/commit/e3034baa9be2d2d2f24be1b27a25ea0b2a9cdd56))
* **admin:** the Pro lines say what Pro gives, one link each (PQM-45) ([0cc109c](https://github.com/vincentheimann/postquality-plugin/commit/0cc109cb607d52827eee63488649228a4378278a))
* **categories:** a Categories pass proposes categories from the names a site gives each category ([926624f](https://github.com/vincentheimann/postquality-plugin/commit/926624f805de2ce393591f1b56e0a2fdf423f9b3))
* **dashboard:** PQM-30: a "Your posts" card shows each author their own posts to strengthen next ([810148f](https://github.com/vincentheimann/postquality-plugin/commit/810148f156d8ab2a9a3de819d6bdcf0404b913c8))
* **models:** a Custom model ID not in the list gets room for the model's thinking (PQM-35) ([f2cfb19](https://github.com/vincentheimann/postquality-plugin/commit/f2cfb19d0292a6966a1e1bb84c07ec914e266795))
* **models:** PQM-42 list Claude Opus 5.6 and Sonnet 5.6, move the 5.5 pair to Earlier models ([38e684e](https://github.com/vincentheimann/postquality-plugin/commit/38e684e71e3d77d1df4d8c7434a74d6003b2600b))
* **n8n:** a workflow fix reaches existing sites as an optional update ([a07d0bf](https://github.com/vincentheimann/postquality-plugin/commit/a07d0bf10d82375369aeaf3192cad69006bbb196))
* review: Review runs on a draft from the editor box ([97cc758](https://github.com/vincentheimann/postquality-plugin/commit/97cc75881b1c87adbdb1ed79ff1945f5d82cacfd))
* **reviews:** PQM-52: a writer deletes a post's review results ([5beadcc](https://github.com/vincentheimann/postquality-plugin/commit/5beadcc321792077820d375569f8ff38585ec614))
* **settings:** PQM-16: a Danger Zone tab lets an Administrator delete plugin data without uninstalling ([ed49939](https://github.com/vincentheimann/postquality-plugin/commit/ed4993926da0ea3245ea72923476b90d465d4fa4))


### Bug Fixes

* **activator:** PQM-9 review patches: assert the dropped write, add the retry row, state the known limits ([b430048](https://github.com/vincentheimann/postquality-plugin/commit/b4300484fa4e70a8e300a86562eb43fa7a1d37a5))
* **activator:** record the database version on the upgrade path (PQM-9) ([0aab901](https://github.com/vincentheimann/postquality-plugin/commit/0aab901d674a222e868b9e7eb664847acf5dfff4))
* **admin:** give the SDK's hidden pricing page a title on PHP 8.1 (PQM-26) ([c557c64](https://github.com/vincentheimann/postquality-plugin/commit/c557c64c210d2cc3d6a9753a855e879f29f17708))
* **admin:** result tabs show labels, and the review status only for Review and Audit (PQM-20) ([2e1f362](https://github.com/vincentheimann/postquality-plugin/commit/2e1f3626cb2479ffdbd88d70929373917f39f130))
* **admin:** the first-review line is one translatable string; order tests name the Score heading (PQM-61) ([fcd52c6](https://github.com/vincentheimann/postquality-plugin/commit/fcd52c6a5f48495fa83c107063f7e1ddadd4b217))
* **admin:** the review movement's plan, pillar grid, release and tests (PQM-62) ([576c397](https://github.com/vincentheimann/postquality-plugin/commit/576c39763f1e62185706e85f780a87985f9dd6c5))
* audit: count the cut of the HTML the way the workflow does ([6fab259](https://github.com/vincentheimann/postquality-plugin/commit/6fab259c4bd6aac22a3051bff5ed3911b949a82c))
* **categories:** "Run again" re-reads every post not read, a batch at a time ([0c17181](https://github.com/vincentheimann/postquality-plugin/commit/0c171817c490f73757fac92122eef321fad32388))
* **categories:** a combining mark belongs to the word a name must match whole ([b58987b](https://github.com/vincentheimann/postquality-plugin/commit/b58987b3e7e3790d8b212686bcb11122e15eae22))
* **categories:** the Categories page loads none of the Settings page's assets ([90f6291](https://github.com/vincentheimann/postquality-plugin/commit/90f6291c593bc388a5e6cde98964ec00d36a2fa7))
* **categories:** the names field needs Pro, and every build's uninstall deletes the names ([2f4aa42](https://github.com/vincentheimann/postquality-plugin/commit/2f4aa421fb08399bf0123995b1aa8de4735db5fd))
* **dashboard:** PQM-30: the card's words say only what holds ([c2e680c](https://github.com/vincentheimann/postquality-plugin/commit/c2e680c16b9f3b6bc02bc0d9126c8d3c76700270))
* **dashboard:** the score trend gives each week's value to keyboard and screen-reader users (PQM-19) ([b10adfb](https://github.com/vincentheimann/postquality-plugin/commit/b10adfbf3bb83a99ce5f9b3dc97ecc9c240d7d1a))
* **dashboard:** the score trend leaves modifier keys to the browser (PQM-19) ([6964129](https://github.com/vincentheimann/postquality-plugin/commit/6964129fb1199fa3cba8e1d302b46f0b8a9eacd2))
* **links:** PQM-27 the shipped links name the renamed GitHub repository ([c5c9b68](https://github.com/vincentheimann/postquality-plugin/commit/c5c9b68acd515b50ce721e1509a36d0506ae3dd1))
* **n8n:** a forged workflow revision can no longer fail a ping or a callback ([0e7d8bf](https://github.com/vincentheimann/postquality-plugin/commit/0e7d8bf4c7a7e727d8248577af3805dffb6fb37d))
* **post-reviews:** give the batch time sentence its plural forms ([3b36f43](https://github.com/vincentheimann/postquality-plugin/commit/3b36f4396db495ee4af1bb1adde906962db9fcb3))
* **post-reviews:** PQM-47: keep the Updated filter through a reload, name the author filter plainly ([ca7c490](https://github.com/vincentheimann/postquality-plugin/commit/ca7c4907e8fcfd22172a126744ef879413e3f6f2))
* **post-reviews:** show Published when the columns kept leave it room ([78a0c4a](https://github.com/vincentheimann/postquality-plugin/commit/78a0c4a4506e3554e46f6b700d24ca3013c24500))
* **privacy:** the policy says the post travels in the webhook call (PQM-33) ([9f81586](https://github.com/vincentheimann/postquality-plugin/commit/9f8158629fd4b38a5551d58c33efa8daf49cc1a1))
* **rest:** a long post is never shortened by Rewrite, and a result says when its agent read only the start ([5e537b9](https://github.com/vincentheimann/postquality-plugin/commit/5e537b92f4d7be2fc013fd66763d272c7d9d704d))
* **rest:** PQM-30: give a next step only for an own post the viewer may read today ([113fb9b](https://github.com/vincentheimann/postquality-plugin/commit/113fb9b19c945e704521e872c55c18d284e7aec9))
* review: no notification for a draft, and say why an empty new post is not saved ([614e324](https://github.com/vincentheimann/postquality-plugin/commit/614e324b22444b9fd91fba232380b9bb9f2297b1))
* **reviews:** PQM-52: keep focus in the panel after deleting results ([e460365](https://github.com/vincentheimann/postquality-plugin/commit/e460365c28836e4764a0fa39fb33642bffd27358))
* **reviews:** starts sent in a row are spaced 10 seconds apart (PQM-67) ([ff553af](https://github.com/vincentheimann/postquality-plugin/commit/ff553afe352b817e3ab090f6e9b66921852b6a8b))
* **settings:** PQM-23: hold saved values to their fields and fix four review findings ([2207be1](https://github.com/vincentheimann/postquality-plugin/commit/2207be1879722068799f1e77c2be54b90a2b71f0))
* **settings:** the Danger Zone refuses a typed confirmation that is not text ([8766294](https://github.com/vincentheimann/postquality-plugin/commit/8766294cb9dbdce77d26c019d7f2388fdd514944))
* **uninstall:** read only the users whose preferences name the Post Reviews scope ([72790c6](https://github.com/vincentheimann/postquality-plugin/commit/72790c628c8961141e26aa63f85457bcea1fe81d))
* **workflow:** a provider rate limit says so in plain words (PQM-67) ([fc882f3](https://github.com/vincentheimann/postquality-plugin/commit/fc882f37127675259c2dfca110cfb26167e596ba))
* **workflow:** the Parse nodes say why an answer cannot be saved, workflow v12 (PQM-65) ([d3f4243](https://github.com/vincentheimann/postquality-plugin/commit/d3f424341d95a0fd87efd7f1484593a3edcab4b6))

## [4.2.0](https://github.com/vincentheimann/postquality-plugin/compare/v4.1.0...v4.2.0) (2026-12-22)


### Features

* **admin:** Yoast's scores outlast the Updated column on Post Reviews (story 182) ([5c48308](https://github.com/vincentheimann/postquality-plugin/commit/5c483082272e5768cbde1536c6d3c3c1a3caf691))
* **n8n:** Start over dialog reads at a glance, n8n box starts unticked ([06be807](https://github.com/vincentheimann/postquality-plugin/commit/06be80727e53382df995edae4d9f1829f518327a))
* **n8n:** the Anthropic credential in n8n names its site (story 168) ([8c06a71](https://github.com/vincentheimann/postquality-plugin/commit/8c06a719f92bb78fa0aa15f602ecc1d617b46925))
* **n8n:** the n8n API key hint names the scopes the setup needs (story 169) ([1c81179](https://github.com/vincentheimann/postquality-plugin/commit/1c811795fb791bcbd2c140034f916d1a1795b18a))
* **post-reviews:** a missing Yoast score says why and what to do (story 173) ([8e77eb8](https://github.com/vincentheimann/postquality-plugin/commit/8e77eb8b8e01812d91fa7d14b822f14b69de35a2))
* **post-reviews:** show each post's date and author (story 176) ([cd7e388](https://github.com/vincentheimann/postquality-plugin/commit/cd7e388ce8cde278717310a770e4dc226dbb1845))
* **setup:** skipping the first review is announced to screen readers (story 180) ([dadcc71](https://github.com/vincentheimann/postquality-plugin/commit/dadcc71a7e74f1c8b85ec2bf7066ee58ce35bd8e))
* **setup:** the Anthropic key hint says which Console options to choose (story 170) ([24bcdab](https://github.com/vincentheimann/postquality-plugin/commit/24bcdabcfe5d03181135d4f623eadba0f80f4124))
* **setup:** the first review can be skipped in the setup guide (story 172) ([f9907bf](https://github.com/vincentheimann/postquality-plugin/commit/f9907bfbb92b8768a767816e4393e6adb9c75f0f))
* **setup:** the first-review picker finds any post and shows its date (story 171) ([69c2428](https://github.com/vincentheimann/postquality-plugin/commit/69c2428dbfe937f06e75217112a2c77f6745a91e))


### Bug Fixes

* **admin:** a post with an empty title reads "(no title)" on Post Reviews and the Dashboard (bug 184) ([1404661](https://github.com/vincentheimann/postquality-plugin/commit/1404661df03060f1401938898db1ff59ea251159))
* **admin:** leaving Settings with unsaved changes asks first (bug 174) ([45cd6b1](https://github.com/vincentheimann/postquality-plugin/commit/45cd6b17cb5e6c0744edaca1aed01ffef1467615))
* **admin:** notices show inside the window instead of off its corner (bug 183) ([6a87537](https://github.com/vincentheimann/postquality-plugin/commit/6a87537a3083714c87cdd4481c3c2a3cd7258786))
* **admin:** the Updated date stays on one line and the picker's highlighted row is readable ([ba24786](https://github.com/vincentheimann/postquality-plugin/commit/ba2478627080c34d9b891c20625d0002f561934e))
* **gate:** a Pro site on the Free workflow is told, and its paid commands wait (bug 177) ([e0f10ed](https://github.com/vincentheimann/postquality-plugin/commit/e0f10ed724c848da353d5f0a3c30b5bd3566f7c9))
* **post-reviews:** every sort ends on the post ID, so a post sits on one page only (bug 179) ([a2d997e](https://github.com/vincentheimann/postquality-plugin/commit/a2d997e3ba4747b12a15da9b550f34f5b050a915))
* **rest:** a save-review call without a result answers 400 instead of crashing (bug 155) ([9dad719](https://github.com/vincentheimann/postquality-plugin/commit/9dad7191f27dc59f114834efac71a387f01fdb51))
* **reviews:** a run that never reports back ends as failed after 15 minutes, and History lists each run once (bug 142) ([046394b](https://github.com/vincentheimann/postquality-plugin/commit/046394b2f112581fe3de19c1c8b5c88aa7b0b1b3))
* **setup:** n8n connection errors point to "Set up by hand", the section the page shows (bug 124) ([cc4d5f5](https://github.com/vincentheimann/postquality-plugin/commit/cc4d5f5a53779687889208a33ecf89f5f5ed5adc))
* **workflow:** a command the workflow has no step for reports back instead of leaving its row running (bug 178) ([9dd5dcd](https://github.com/vincentheimann/postquality-plugin/commit/9dd5dcd1b39a1b23cf0cae60a32ac1c97c79c768))
* **workflow:** the score report shows a dash for a missing score, and a failure without details says to run again (bug 165) ([d7821ab](https://github.com/vincentheimann/postquality-plugin/commit/d7821abe883149defd055ec51edf0593876a6ed7))

## [4.1.0](https://github.com/vincentheimann/postquality-plugin/compare/v4.0.9...v4.1.0) (2026-12-10)


### Features

* **models:** list Claude Fable 5.2 first under Current models (164) ([27573c1](https://github.com/vincentheimann/postquality-plugin/commit/27573c157d0c3c3b69d3e6425ba8ac31047ba1f8))
* **n8n:** the n8n names read PostQuality (163) ([39fbc12](https://github.com/vincentheimann/postquality-plugin/commit/39fbc12df2d27a8624164cde1f02016412ea50dd))


### Bug Fixes

* **n8n:** the n8n Workflow page states what holds after Forget key, Start over or a deleted workflow (143) ([897224d](https://github.com/vincentheimann/postquality-plugin/commit/897224d0ff9cb10eb05a6c84d96ac048f82e2bf9))
* **reviews:** a failed run counts, ranks first and says why in plain words (141) ([2ef5462](https://github.com/vincentheimann/postquality-plugin/commit/2ef54621ae68574727c83fa253620b1227f11f2f))
* **setup:** the setup guide and first-run notices follow what is set up (144) ([2e08b8d](https://github.com/vincentheimann/postquality-plugin/commit/2e08b8dd815438fb73d04626bf62a7f1522d5409))

## [4.0.9](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.8...v4.0.9) (2026-12-07)


### Bug Fixes

* **admin:** no outcome toast or run invitation on posts the viewer cannot use ([53affbd](https://github.com/vincentheimann/post-quality-manager/commit/53affbdd6c6b0c45169260395da36799f2eb1396))
* **admin:** the plugin names itself PostQuality in WP Admin ([b027ed1](https://github.com/vincentheimann/post-quality-manager/commit/b027ed1ce318a59179d05427234520ef3bdcedcd))
* **admin:** the workflow download is named postquality-workflow-&lt;host&gt;.json ([e1c7e1b](https://github.com/vincentheimann/post-quality-manager/commit/e1c7e1b791d30a543b832f6353baa322ec236efa))
* **plugin:** the plugin is PostQuality Content Review Manager, with the slug and text domain postquality ([2f0331f](https://github.com/vincentheimann/post-quality-manager/commit/2f0331fd407e738c0b74320b3bac507aab3d55da))
* **rest:** every route that takes a post checks the user's rights on it ([1456d99](https://github.com/vincentheimann/post-quality-manager/commit/1456d99ec67f4a0041926103a8976b891114042d))

## [4.0.8](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.7...v4.0.8) (2026-11-24)


### Bug Fixes

* **plugin:** give the Author URI the owner's WordPress.org profile ([4cfa558](https://github.com/vincentheimann/post-quality-manager/commit/4cfa55829c27f9290b7a66fb1afac01d324f791e))

## [4.0.7](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.6...v4.0.7) (2026-11-19)


### Bug Fixes

* **readme:** the n8n line reads as a sentence and caption 1 matches its screenshot ([19056e1](https://github.com/vincentheimann/post-quality-manager/commit/19056e128115e72a8ce75e8d9c29fe1ae822907d))

## [4.0.6](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.5...v4.0.6) (2026-11-19)


### Bug Fixes

* **build:** the migration's meta query stays suppressed in the Free build ([56d8f55](https://github.com/vincentheimann/post-quality-manager/commit/56d8f555d7f2b8af94ea06ad5d6607dcddb4a549))
* **n8n:** a late callback right after a publish is retried, not a failure ([bd8a665](https://github.com/vincentheimann/post-quality-manager/commit/bd8a6650691a401d526f03f6f42efc053fec8c03))

## [4.0.5](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.4...v4.0.5) (2026-11-18)


### Bug Fixes

* **reviews:** a run that fails within a second shows its result, not Processing ([9e1af92](https://github.com/vincentheimann/post-quality-manager/commit/9e1af924b7ceb0a2ac0340285a2f4a8ccab60c10))

## [4.0.4](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.3...v4.0.4) (2026-11-17)


### Bug Fixes

* **license:** keep a Communication opt-out when the plugin is activated again ([4887b0a](https://github.com/vincentheimann/post-quality-manager/commit/4887b0a4f2699b0f2b2434756ed4f6d5225c06e8))

## [4.0.3](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.2...v4.0.3) (2026-11-17)


### Bug Fixes

* **post-reviews:** draw the Details tabs' focus ring around the label ([89659ee](https://github.com/vincentheimann/post-quality-manager/commit/89659eeea3989f653261c2f7a87e4c6cb49829d9))

## [4.0.2](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.1...v4.0.2) (2026-11-16)


### Bug Fixes

* **admin:** space the radio labels, fit the status box to its dividers, keep model ids whole ([54d1673](https://github.com/vincentheimann/post-quality-manager/commit/54d1673e14f30dac7440373da24765a376af6d48))
* **admin:** the welcome notice names the next step once a webhook URL is saved ([9e04c26](https://github.com/vincentheimann/post-quality-manager/commit/9e04c26d5b6d91efc95ce2a37b98338e8376f016))
* **dashboard:** show Processing in the queue only while a review runs ([264f08a](https://github.com/vincentheimann/post-quality-manager/commit/264f08af2d33becfb463be707d06c8a4d885c90b))

## [4.0.1](https://github.com/vincentheimann/post-quality-manager/compare/v4.0.0...v4.0.1) (2026-11-16)


### Bug Fixes

* keep translator notes and escapes through Freemius's Free build re-print ([9c2120d](https://github.com/vincentheimann/post-quality-manager/commit/9c2120de0ce3fc8ead2867d2afb89bae7e4c0265))

## [4.0.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.13.3...v4.0.0) (2026-11-11)


### Features

* **dashboard:** link the public issue tracker from the feedback card ([e073a18](https://github.com/vincentheimann/post-quality-manager/commit/e073a181942fc6985535ebb953d9023157e2686d))

## [3.13.3](https://github.com/vincentheimann/post-quality-manager/compare/v3.13.2...v3.13.3) (2026-11-10)


### Bug Fixes

* **admin:** step 1 places the n8n workflow menu right after the workflow's name (bug 120) ([2b4a5f2](https://github.com/vincentheimann/post-quality-manager/commit/2b4a5f250f8025189498f4980c4ab43a7fd65b57))

## [3.13.2](https://github.com/vincentheimann/post-quality-manager/compare/v3.13.1...v3.13.2) (2026-11-10)


### Bug Fixes

* **workflow:** a reply without results is stored as an error and always reports back (bug 121) ([bd08a95](https://github.com/vincentheimann/post-quality-manager/commit/bd08a95a41fd843603953c264cab897067f92736))

## [3.13.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.13.0...v3.13.1) (2026-11-09)


### Bug Fixes

* **admin:** Set up by hand imports the workflow from a file, for n8n 2 and n8n 3 ([086a013](https://github.com/vincentheimann/post-quality-manager/commit/086a013d6c6f2b5a3cddd4207e95321adbdf8b56))

## [3.13.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.12.4...v3.13.0) (2026-11-09)


### Features

* **admin:** a Post Quality meta box shows the post's review and runs a new one ([d5725d2](https://github.com/vincentheimann/post-quality-manager/commit/d5725d20eafc4d824fe27bd2515ab15e605a1dbf))

## [3.12.4](https://github.com/vincentheimann/post-quality-manager/compare/v3.12.3...v3.12.4) (2026-11-06)


### Bug Fixes

* **admin:** the hidden Custom model ID field stays hidden on phones ([879b8d9](https://github.com/vincentheimann/post-quality-manager/commit/879b8d95dad317a8fd15065630227f943e60ecd2))
* **admin:** the Roles scroll frame is a focusable region, its findings in memory ([bc53696](https://github.com/vincentheimann/post-quality-manager/commit/bc536963ae7db3d143d94e2b97181467e9f7d6ba))
* **admin:** the Roles table scrolls inside its own frame on phones ([480d53e](https://github.com/vincentheimann/post-quality-manager/commit/480d53efcd8773bd83900accff2ddf77f95c751b))
* **setup:** the Set up the workflow button lines up with the Anthropic key field ([ad25a84](https://github.com/vincentheimann/post-quality-manager/commit/ad25a84bf897c171be07b08e53063efe3149897f))

## [3.12.3](https://github.com/vincentheimann/post-quality-manager/compare/v3.12.2...v3.12.3) (2026-11-06)


### Bug Fixes

* **n8n:** the Parse nodes read Claude's JSON answer out of the reply around it ([5032ed6](https://github.com/vincentheimann/post-quality-manager/commit/5032ed644c543ef7490c7b5a5024ea0300daa141))

## [3.12.2](https://github.com/vincentheimann/post-quality-manager/compare/v3.12.1...v3.12.2) (2026-11-06)


### Bug Fixes

* **admin:** the model selects show the selected model's label whole ([55d1d00](https://github.com/vincentheimann/post-quality-manager/commit/55d1d00ab1e9f3e81a9c19ef9456a30840b30e0c))

## [3.12.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.12.0...v3.12.1) (2026-11-05)


### Bug Fixes

* **n8n:** after Update workflow the page shows the new version, or says n8n is still switching ([43d9657](https://github.com/vincentheimann/post-quality-manager/commit/43d9657a756cda22d4c1322af844927591751858))

## [3.12.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.11.2...v3.12.0) (2026-11-05)


### Features

* **setup:** a blogger who chose to set up n8n by hand can go back to the guided setup ([eb888d4](https://github.com/vincentheimann/post-quality-manager/commit/eb888d41141b6ad0e100fa0c89542d61eaed1c40))


### Bug Fixes

* **setup:** the page's "Use the guided setup instead" opens the dialog on Connect your n8n at once ([f42d81d](https://github.com/vincentheimann/post-quality-manager/commit/f42d81d1038d3f4b99ed18fa93665695a4ccd94e))

## [3.11.2](https://github.com/vincentheimann/post-quality-manager/compare/v3.11.1...v3.11.2) (2026-11-04)


### Bug Fixes

* **n8n:** a failed or removed setup leaves nothing behind in n8n, or says what it left ([ee0689f](https://github.com/vincentheimann/post-quality-manager/commit/ee0689fa4d056b30c395a7a56362b02f072e01fc))

## [3.11.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.11.0...v3.11.1) (2026-11-04)


### Bug Fixes

* **n8n:** Update workflow connects Rewrite on a site set up without a WordPress credential ([b77f4ed](https://github.com/vincentheimann/post-quality-manager/commit/b77f4ede04856d4706ea4528b0b4902b3bd60ce5))

## [3.11.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.10.2...v3.11.0) (2026-11-04)


### Features

* **models:** offer Claude's current models, with Sonnet 5.5 as the default ([a0f139b](https://github.com/vincentheimann/post-quality-manager/commit/a0f139b19b7dec66e36723903149e5c12ef7b644))


### Bug Fixes

* **n8n:** workflow version 9 gives thinking models and long posts room ([065e9c2](https://github.com/vincentheimann/post-quality-manager/commit/065e9c2530466359b3d387b224b2b1ca62201d0a))

## [3.10.2](https://github.com/vincentheimann/post-quality-manager/compare/v3.10.1...v3.10.2) (2026-11-03)


### Bug Fixes

* **release:** a re-run finds its version on Freemius through the latest deployment (story 58) ([7f523ce](https://github.com/vincentheimann/post-quality-manager/commit/7f523ce6659ddd0b607aeb6040dfac2f6a1d3288))

## [3.10.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.10.0...v3.10.1) (2026-11-02)


### Bug Fixes

* **release:** read an empty close/open tag pair as Freemius prints it (story 58) ([f5c8fd5](https://github.com/vincentheimann/post-quality-manager/commit/f5c8fd509c89391f2abc50c6a07ca1e1176478bc))

## [3.10.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.9.0...v3.10.0) (2026-11-02)


### Features

* **admin:** the n8n Workflow page offers the setup steps still open ([9e59772](https://github.com/vincentheimann/post-quality-manager/commit/9e5977263fc9c525757508821cc2126c08876ba6))
* **admin:** the n8n Workflow page shows one next step for the site's state ([7c7550a](https://github.com/vincentheimann/post-quality-manager/commit/7c7550a2f40f7cf439143cd92e396505015bd7bd))
* **admin:** the update notice carries the one primary action, Re-import the workflow ([d131f1c](https://github.com/vincentheimann/post-quality-manager/commit/d131f1c21f94f89e8bf97fed07ebd532411adde9))
* **brand:** the WordPress.org banners and screenshots, the outlined lockup, the imagery direction (story 41) ([d4b0316](https://github.com/vincentheimann/post-quality-manager/commit/d4b03167ac61972adf346d0523f38d71dee85826))
* **dashboard:** a feedback card opens a prefilled email to hello@postquality.com (story 79) ([7c30d5a](https://github.com/vincentheimann/post-quality-manager/commit/7c30d5a37efc0d3d6a1ca48c31dc68c563163eda))
* every stored name carries the postquality prefix, and existing sites keep their data (story 91) ([7446e5f](https://github.com/vincentheimann/post-quality-manager/commit/7446e5f591a45fcb16cc24c10c130d76afa51c64))
* **i18n:** translations come from WordPress.org language packs; privacy guide text (story 95) ([e6098fe](https://github.com/vincentheimann/post-quality-manager/commit/e6098fe344e95337d4fff37725b72fb61253cef8))
* **launch:** the measured cost example, the readme FAQ and screenshots, the launch plan (story 49) ([853d218](https://github.com/vincentheimann/post-quality-manager/commit/853d2184348b7da89c72a7828e3843e40e5be0c2))
* **n8n:** an Administrator adopts an existing manual setup ([663369c](https://github.com/vincentheimann/post-quality-manager/commit/663369cf921a448de1462e08664515b42fd2a356))
* **n8n:** an Administrator rotates the webhook token from the plugin ([576b68b](https://github.com/vincentheimann/post-quality-manager/commit/576b68b0a85aceabfb02a0267fb2ba7df87108fd))
* **n8n:** one click updates the workflow to the bundled template ([b0f7a6f](https://github.com/vincentheimann/post-quality-manager/commit/b0f7a6fda3144811cf3365b9825990c138223f43))
* **n8n:** Start over on the setup, and a setup map that remembers its instance ([94f74b6](https://github.com/vincentheimann/post-quality-manager/commit/94f74b68dbbda9665d43b238878bd859a146c359))
* **n8n:** the connection state tells the truth after the fact (story 74) ([3ec41d5](https://github.com/vincentheimann/post-quality-manager/commit/3ec41d5091f083ccbb3e4721cd2e7ce07f69519a))
* **n8n:** the handshake reports a mis-wired workflow in one sentence ([46ebb81](https://github.com/vincentheimann/post-quality-manager/commit/46ebb814dffa0b4ed29ce4c7464b25846da767c5))
* **n8n:** the stored n8n API key shows its last four characters ([ab5f6fb](https://github.com/vincentheimann/post-quality-manager/commit/ab5f6fb0bc14857d65cd5aed55ad700892a9152c))
* **n8n:** the test ping proves the round trip, template v7 calls the site back (story 2) ([49d8fa4](https://github.com/vincentheimann/post-quality-manager/commit/49d8fa45fd908975bcdb509821843efa0dae8529))
* **n8n:** Update workflow asks before replacing an adopted workflow (story 76) ([5342179](https://github.com/vincentheimann/post-quality-manager/commit/53421798b4a10ea2938df036ec35176ad2baef0c))
* **readme:** a complete readme for the WordPress.org directory, under 10 KB (story 95) ([577f14f](https://github.com/vincentheimann/post-quality-manager/commit/577f14f81af215595d34a5378ddbc9177ececb1e))
* **setup:** the first review gives up on time and says why nothing came back (story 2, goal b) ([ed06a8b](https://github.com/vincentheimann/post-quality-manager/commit/ed06a8b1de95d083e8cd07eb6a4af90449f3b95c))
* **site:** story 85, the policies and records behind postquality.com's hygiene slice ([e7c63c0](https://github.com/vincentheimann/post-quality-manager/commit/e7c63c051f3a108d8ae3f42dd1b51c1cca8a2860))
* **site:** story 86 build 1, the policy edits and records behind the Navy and check site ([4143206](https://github.com/vincentheimann/post-quality-manager/commit/4143206991da83e87cfc664f99132dac8441610c))
* **site:** story 86 build 2 records; Pro support answered within 5 business days ([718e19c](https://github.com/vincentheimann/post-quality-manager/commit/718e19c71080d6a42c3b44998d16b50c08437acc))


### Bug Fixes

* **admin:** the plugin calls itself Post Quality, never Content Quality ([21ff51e](https://github.com/vincentheimann/post-quality-manager/commit/21ff51e875e0a1846f603156dd98323f84ce143e))
* **freemius:** a site that opted out of usage data sees no deactivation form and sends no stored answer at deletion (bug 90) ([2eb523d](https://github.com/vincentheimann/post-quality-manager/commit/2eb523de00c0a56b9715557d90109e17ea9f49f6))
* **freemius:** a site that skipped the opt-in sends nothing when it is deactivated and deleted (bug 90) ([4c3dd70](https://github.com/vincentheimann/post-quality-manager/commit/4c3dd70e15bbf430808363681e71a4f261c54ebe))
* **freemius:** every Upgrade link the SDK renders opens the public pricing page (bug 59) ([33a3d01](https://github.com/vincentheimann/post-quality-manager/commit/33a3d016479ce071374db66c971e972a04f358c5))
* **freemius:** Pro waiting for its license asks for it, and a leftover opt-in notice goes (story 65) ([d97a8b7](https://github.com/vincentheimann/post-quality-manager/commit/d97a8b78307a97b139fa3a00a5d9582ee493f33b))
* **license:** a lapsed Pro license says so, with a link to renew (bug 93) ([2733cc4](https://github.com/vincentheimann/post-quality-manager/commit/2733cc4562a1aedaeda430711be4ca631013b715))
* **n8n:** claim the provisioning lock atomically at the database ([0bd6833](https://github.com/vincentheimann/post-quality-manager/commit/0bd6833370d652add6a414ad2af7cce646a5e5eb))
* **n8n:** one provisioning run at a time, a revoked Application Password, honest activation and ping sentences ([526a8bf](https://github.com/vincentheimann/post-quality-manager/commit/526a8bf82eaa7894e71f4e87cfeeac49622f32f5))
* **n8n:** the n8n Instance section shows one state at a time ([08b7c06](https://github.com/vincentheimann/post-quality-manager/commit/08b7c06aa4ea805f19f53d76213683b657910c1d))
* **n8n:** the Notification URL gets each command's report (bug 97) ([37e9f86](https://github.com/vincentheimann/post-quality-manager/commit/37e9f8672402a1ce9f359283ceb6b902c780086d))
* **n8n:** Update workflow retries the 404 of n8n's publication window (bug 84) ([2f311d0](https://github.com/vincentheimann/post-quality-manager/commit/2f311d0a1e505207915eb8b3e847c154a712690b))
* **post-reviews:** keep a space after the check mark on done detail tabs ([9dc0f87](https://github.com/vincentheimann/post-quality-manager/commit/9dc0f87f48ec7c49aeb21db43cc4859639c55948))
* **setup:** the setup guide points a site without n8n to self-hosting ([e5b9727](https://github.com/vincentheimann/post-quality-manager/commit/e5b9727dc299593159de8f20aa76dd909d68a0d8))
* **setup:** the wizard ticks only what the plugin did; a hand-made site takes the manual path ([4bf25c8](https://github.com/vincentheimann/post-quality-manager/commit/4bf25c839670933000d48ec9d20b8c8f612cfde3))
* **upgrade:** the first plugin page after the stored-names upgrade opens for an administrator (bug 94) ([dcccc35](https://github.com/vincentheimann/post-quality-manager/commit/dcccc357e4d5be644d602efa3588fdb93359e266))

## [3.9.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.8.0...v3.9.0) (2026-10-15)


### Features

* **n8n:** roll back a failed provisioning (entry 6.5) ([234a28c](https://github.com/vincentheimann/post-quality-manager/commit/234a28c8ad19f1e91fe34e2714175dee3c536acc))
* **n8n:** the setup wizard connects and provisions n8n, or hands over to the manual path (entry 6.6) ([9ff4cbc](https://github.com/vincentheimann/post-quality-manager/commit/9ff4cbc05b54104f5819cd38cf2f2a8eaf243a15))


### Bug Fixes

* **release:** write the variable property as Freemius prints it (story 58) ([b7c1ee4](https://github.com/vincentheimann/post-quality-manager/commit/b7c1ee446f040aafa9973d34e3c069e59d03f74b))

## [3.8.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.7.0...v3.8.0) (2026-10-14)


### Features

* **n8n:** provision credentials and the workflow server-side (entry 6.4) ([32dbce5](https://github.com/vincentheimann/post-quality-manager/commit/32dbce53e392ef11419cc5698e808282f0b062fe))

## [3.7.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.6.0...v3.7.0) (2026-10-14)


### Features

* **workflow:** the Workflow File section guides a manual setup step by step (provisioning entry 2) ([a33a836](https://github.com/vincentheimann/post-quality-manager/commit/a33a8368fbac1e052f416e65a1466658703bf881))


### Bug Fixes

* **workflow:** n8n 2.42.3 labels and credential order in the Workflow File section ([f09492d](https://github.com/vincentheimann/post-quality-manager/commit/f09492d9903b86ded6acecae032e4d1d45e99627))

## [3.6.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.5.1...v3.6.0) (2026-10-13)


### Features

* **n8n:** connect an n8n instance by API key (provisioning entry 1) ([7195534](https://github.com/vincentheimann/post-quality-manager/commit/71955348a91d30e7205d15183f6c10f72497d4e7))
* **release:** deploy each release to Freemius and check its Free build (story 58) ([46fb4c3](https://github.com/vincentheimann/post-quality-manager/commit/46fb4c34f2fcde9d1ab9c1aa29f6631cc97cd0a3))
* **workflow:** give each site its own n8n webhook path (provisioning entry 3) ([a601c8e](https://github.com/vincentheimann/post-quality-manager/commit/a601c8e0b63f9341355cf7251571dae5d9a7e0e1))


### Bug Fixes

* **n8n:** probe shapes as n8n 2.42.3 answers them ([a79fc0b](https://github.com/vincentheimann/post-quality-manager/commit/a79fc0baeb23d03e3be0c62a8d4e79f7d852bf68))

## [3.5.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.5.0...v3.5.1) (2026-10-13)


### Bug Fixes

* **release:** ship a readme.txt so Freemius accepts the zip ([56cc766](https://github.com/vincentheimann/post-quality-manager/commit/56cc766ef6912f161a3460f7b72e014d1ac80b13))

## [3.5.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.4.0...v3.5.0) (2026-10-12)


### Features

* **admin:** add the plugin icon (story 51) ([56515c1](https://github.com/vincentheimann/post-quality-manager/commit/56515c1a75dff16329eeec31ac4c1ab53ac36bb3))
* **build:** the Free build contains no Pro code (story 54) ([5c4b1b9](https://github.com/vincentheimann/post-quality-manager/commit/5c4b1b999beb4076d149dee12c6c38c2e0c99692))
* **setup:** the setup guide continues into Blog Profile, Editorial Standards and schedule (story 55) ([99fdbdf](https://github.com/vincentheimann/post-quality-manager/commit/99fdbdf6400fe6e484f030702325c0971fe8d99e))

## [3.4.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.3.0...v3.4.0) (2026-10-09)


### Features

* **license:** a real Freemius license unlocks Pro (story 44) ([b3858fb](https://github.com/vincentheimann/post-quality-manager/commit/b3858fbd9051ec71691b0854a24484e873f1d418))

## [3.3.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.2.0...v3.3.0) (2026-10-09)


### Features

* **plugin:** point Plugin URI and Author URI at postquality.com (story 45) ([c5e93c6](https://github.com/vincentheimann/post-quality-manager/commit/c5e93c6ce35a9a3491421d66a40f234b5620017c))

## [3.2.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.1.1...v3.2.0) (2026-10-08)


### Features

* **roles:** set each role's plugin rights on a Settings Roles tab; retire View as ([357c931](https://github.com/vincentheimann/post-quality-manager/commit/357c931ddedbc1ba9394e1c0975c894fea564b60))

## [3.1.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.1.0...v3.1.1) (2026-10-08)


### Bug Fixes

* **release:** publish as a pre-release while the config says so ([f24067f](https://github.com/vincentheimann/post-quality-manager/commit/f24067fd98e657a09062cf614ff5a497b6a3d7db))

## [3.1.0](https://github.com/vincentheimann/post-quality-manager/compare/v3.0.1...v3.1.0) (2026-10-08)


### Features

* **i18n:** load translations from the plugin's languages folder ([15cbbb1](https://github.com/vincentheimann/post-quality-manager/commit/15cbbb183e37f1426d4747c3c870aa059f914f56))

## [3.0.1](https://github.com/vincentheimann/post-quality-manager/compare/v3.0.0...v3.0.1) (2026-10-08)


### Bug Fixes

* **workflow:** version status the user can trust without running a command ([ef31ce9](https://github.com/vincentheimann/post-quality-manager/commit/ef31ce93d6252aa03a0ccf62c856149d068b1873))

## 3.0.0 (2026-10-08)


### Features

* **release:** release PR and a CI-built plugin zip ([489de6c](https://github.com/vincentheimann/post-quality-manager/commit/489de6c06d9f21ad2e46e67aba8c663471af4a23))
