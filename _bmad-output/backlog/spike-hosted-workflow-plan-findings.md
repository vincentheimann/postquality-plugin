# Spike PQM-51 — findings: a hosted workflow plan for sites without their own n8n

Research run on 2026-12-23 by one orchestrating agent (Claude Opus 5.5) and two research agents (Claude Sonnet) that read the public sources listed in section 7, each read that day. The orchestrator read this repository and re-read the two load-bearing outside texts itself (n8n's licence FAQ, Anthropic's usage policy). Quotes from the research agents come through a fetch tool that summarises pages: re-check the wording at the source before quoting it in public. The verdict below was accepted on 2026-12-23 by the lead session under the project's "recommended option" rule, which the owner can overturn. It is recorded as [ADR 0020](../../docs/adr/0020-no-hosted-workflow-plan-demand-tested-first.md) (criterion 5); section 6 is the draft it was written from.

**How to read the figures.** Every input is marked:
- **Fact** — read from a named source (section 7, or a file of this repository) on 2026-12-23.
- **Assumed** — an input chosen for the forecast because no source gives it. The owner may replace it.
- **Estimate** — arithmetic on facts and assumptions, shown.
- **[VERIFY]** — a page did not state it, or the reading is uncertain.

EUR and USD are added at par in the forecast (1 EUR = 1 USD, **Assumed**) to keep the arithmetic readable; the real rate moves the totals by a few percent and changes no conclusion.

## Verdict (proposed, then accepted on 2026-12-23: ADR 0020)

**No-go on a hosted plan now.** Run a demand test first, and if demand shows, study a "no n8n" mode in which the plugin calls the AI provider directly with the site's own key, before any hosted option.

- **There is no demand to read yet.** The 12 GitHub releases have 64 downloads in total (**Fact**, GitHub API, 2026-12-23), and the WordPress.org listing was approved on 2026-12-10 but shows only after the first SVN deploy (**Fact**, `docs/distribution.md`). No site's A4 drop-off has been observed (`docs/user-paths.md` A4: "the first review landing on a fresh site is not walked yet").
- **The owner's time, not tokens or servers, is the cost that decides.** With the base assumptions, a shared hosted n8n is cash-positive from about 4 paying sites (**Estimate**, section 3), but it needs 11.5 hours of the owner's time a month at month 12 and 26.5 at month 24 (**Estimate**). Counted at an assumed 50 an hour, the plan loses money in every scenario at a 99-a-year price; it would need about 43 a month per paying site (**Estimate**).
- **Hosting makes the owner a processor of unpublished drafts.** A data processing agreement with every customer, a sub-processor list, transfer safeguards for Anthropic in the US, retention rules for n8n's execution data, and an availability promise a private person's "5 business days" support (ADR 0013 D9) cannot carry.
- **The direct mode removes the wall without any of that.** The workflow mostly relays (ADR 0009: "The workflow still spreads what the plugin sends and never decides"), although the review's prompt text is assembled in the template's `Build Review Body` node (`docs/cost-example.md`) and would move into the plugin. Without n8n, a site types one value (its AI key) instead of three, its drafts go only to the AI provider it chose, and the owner runs nothing. It costs a build and a policy change (the key would be stored in WordPress), which a separate spike should size.

## 1. The options compared

The item's options are (a) to (d); the task added a hosted n8n per customer and a partner referral. "Status quo" is the baseline.

| | Status quo | (a) Shared n8n run by the owner | Hosted n8n per customer | (b) (a) under a commercial n8n licence | (c1) Hosted proxy, no n8n | (c2) Plugin calls the provider directly | (d) Guidance and partner referral |
|---|---|---|---|---|---|---|---|
| **What the author gains** | nothing new; three values to type and an n8n to run (A4) | no n8n; one paid plan, with free use | no n8n; an isolated instance | as (a), with a settled legal base | no n8n; fewer moving parts than (a) | no n8n and no hosted service: one value (the AI key) | a clearer path to n8n Cloud or self-hosting |
| **What leaves the site, to whom** | post → the site's n8n → the site's AI provider (privacy policy § 1) | post → the owner's n8n → the AI provider on the owner's key (or the site's key held on the owner's n8n) | post → an instance the owner runs → the AI provider | as (a) | post → the owner's service → the AI provider | post → the site's AI provider only | as status quo |
| **Owner's legal role** | none for post content (privacy policy: "the plugin's author receives nothing from your site") | processor for every hosted site | processor | processor | processor | none | none (a referral link adds a disclosure) |
| **Licence** | n8n's Sustainable Use License, on the site's own instance | allowed by the FAQ's examples as read, still grey (section 2) [VERIFY with license@n8n.io] | needs a licence: hosting n8n "as a service" (n8n support article) | price not public [VERIFY] | none from n8n; Anthropic's resale and "proxy" clauses apply (section 2) | none new | none |
| **Running cost to the owner per site per month** | 0 | hosting about €15 a month shared (**Assumed**, section 3) + AI tokens 0.20 per free site, 0.80 per paid site (**Estimate**) | at least €5.49 excl. VAT per instance (**Fact**, Hetzner CPX02) + licence [VERIFY] + tokens | as (a) + licence [VERIFY] | as (a), a small server or function [VERIFY] | 0 | 0 |
| **Cost to the author per month** | n8n (Cloud Starter €20, billed yearly, **Fact**) + AI 0.58 to 2.85 for 20 to 80 posts (**Fact**, `docs/cost-example.md`) | the plan's price | the plan's price | the plan's price | the plan's price | AI only, 0.58 to 2.85 for 20 to 80 posts | as status quo |
| **Owner's operating load** | none | server, n8n upgrades (n8n 3 runs only as a Docker image: **Fact** as recorded in the Jira item from `memory/n8n-provisioning.md`, not re-read), backups, incidents, support: 4 h a month fixed + per site (**Assumed**) | the same, times the number of instances | as (a) + a licence contract | lower than (a): no n8n to upgrade (**Assumed** 2 h a month fixed) | none to run; a second request path to maintain | a page to keep current |
| **Build effort, one-off** | 0 | about 40 h build + 16 h legal texts (**Assumed**) | more than (a): provisioning instances | as (a) + a sales contact (out of the spike's scope) | about 40 to 80 h: a new service, auth by licence key, rate limits (**Assumed**) | about 40 to 60 h: port the template's prompt building, async run, key storage (**Assumed**) | a few hours |
| **Plugin changes** | none | setup dialog: a "Use PostQuality's hosted workflow" path; n8n Workflow page hidden for hosted sites; Free/Pro: a third plan or a hosted add-on; release: the hosted workflow must be upgraded in step with each release; support: an outage channel | as (a) | as (a) | as (a), with the plugin posting to the proxy instead of a webhook | setup dialog: "Without n8n" path; the provider key stored (changes ADR 0009 and ADR 0015's "never stored"); a background run within PHP time limits [VERIFY]; Free/Pro unchanged unless the owner gates it | the n8n Workflow page and the site's FAQ gain a "no n8n yet" path; no code |
| **Main risks** | A4 stays the friction wall | owner's time, processor duties, a shared key abused by free use, one outage stops every hosted site | all of (a), plus a licence fee and many instances | an unknown fee | Anthropic's "proxy" clause; processor duties | key at rest in WordPress; PHP timeouts on cheap hosting; two paths to test | the author still faces an n8n bill about five times Pro's yearly price (**Estimate**: €240 against 49) |

**North Star, one line each** (the test: "after this, will the author want to write more, or less?"):
- **Status quo:** the review is unchanged, but an author who stops at A4 never meets the second reader; the mission says "everyone who writes".
- **(a) Shared n8n:** more authors reach a review; but their unpublished drafts pass through the plugin author's server, which strains "inspire, never monitor" unless no execution data is kept, and a free quota that stops mid-draft makes an author want to write less.
- **Hosted n8n per customer:** the same as (a) for the author; nothing better for them, at a higher cost.
- **(b) Commercial licence:** neutral; it changes only the legal base of (a).
- **(c1) Hosted proxy:** the same as (a) for the author.
- **(c2) Direct:** more authors reach a review, their drafts go only to the provider their site chose, and no one else sets their quota: the best fit.
- **(d) Guidance:** neutral on the principles; the n8n bill stays in front of the author.

## 2. Legal and rules evidence

**n8n licence.**
- The licence: "You may use or modify the software only for your own internal business purposes or for non-commercial or personal use." and "You may distribute the software or provide it to others only if you do so free of charge for non-commercial purposes." (**Fact**, LICENSE.md)
- The licence FAQ, re-read by the orchestrator: "You can use n8n as a backend processing engine in your own product under the Community license"; "n8n is a silent internal processing layer"; "Triggering or executing pre-built workflows via API or webhooks is fine."; "End users may connect their own accounts and credentials to automations you have built for them."; "The key question is not whose credentials are used, but who controls the workflow logic." (**Fact**)
- Not allowed, per the FAQ: "Host n8n as a service and allow your clients to build workflows". A further sentence reads "This is allowed as long as you don't offer hosting as well, which would compete with n8n's own Cloud offering." (**Fact**; the question it answers was not captured, so its reach for option (a) is [VERIFY].)
- The FAQ sends architectures that need more to "Contact sales@n8n.io to discuss an Enterprise license", and licensing questions to license@n8n.io (**Fact**). n8n's support article: "You also need one to host n8n as a service, to white-label it" (**Fact**). No "Embed" page or price could be read (n8n.io/embed returned 404) [VERIFY].
- **Reading (Estimate, not legal advice):** in option (a) the owner builds and controls the workflow and the sites only trigger it by webhook, which matches the FAQ's allowed examples. A per-customer instance is "hosting n8n as a service" and needs a licence. Option (a) still needs n8n's written confirmation before anything is built.

**Anthropic (the default provider, ADR 0009).**
- Commercial Terms § A.1 allow using the services to "power products and services Customer makes available to its own customers and end users"; § D.4(a) forbids to "resell the Services except as expressly approved by Anthropic" (**Fact**). The usage policy (effective 8 December 2026, re-read by the orchestrator) forbids to "Resell, proxy, or otherwise provide access to Claude through unauthorized means" (**Fact**). A product feature (a review built from PostQuality's own prompts) reads as "powering a product"; a bare pass-through proxy reads as what the policy names [VERIFY with Anthropic in writing before (a) or (c1)].
- No training on API content: "Anthropic may not train models on Customer Content from Services" (**Fact**, Commercial Terms § B).
- Retention: "we automatically delete inputs and outputs on our backend within 30 days of receipt or generation", with exceptions (**Fact**, Anthropic privacy centre). Zero data retention is arranged through sales and enabled per organisation (**Fact**); whether it covers the default Sonnet model is [VERIFY].
- A Data Processing Addendum is incorporated into the Commercial Terms, with a sub-processor list and SCCs plus a Swiss addendum (**Fact**); whether the Swiss addendum covers the revised FADP is [VERIFY]. The API has "no free tier or self-serve trial" (**Fact**, pricing page), so every free hosted review is paid by the owner.
- OpenAI, for comparison: API data "is not used to train or improve OpenAI models" by default, logs "retained for up to 30 days", zero retention by prior approval, a DPA effective 1 January 2026 (**Fact**). Its resale terms were not read [VERIFY].

**Data protection (options (a), per customer, (b), (c1)).**
- GDPR Art. 28(3): "Processing by a processor shall be governed by a contract or other legal act", which must set the subject, duration, instructions, confidentiality, security (Art. 32), sub-processor conditions, assistance, deletion and audits (**Fact**). Art. 28(2): no sub-processor "without prior specific or general written authorisation" (**Fact**). Art. 44: transfers outside the EU only under Chapter V's conditions (**Fact**).
- Swiss FADP Art. 16(1): disclosure abroad where the Federal Council found adequate protection; otherwise contractual or standard clauses (**Fact**, via a secondary source; the official text needs a browser). Art. 9 (processors) could not be read [VERIFY]. The Swiss-US Data Privacy Framework gives adequacy from 15 September 2024 "between Switzerland and certified US companies" (**Fact**, FDPIC); whether Anthropic is certified is [VERIFY].
- **Reading (Estimate):** a hosting owner becomes each site's processor, with Anthropic and the host as sub-processors; the owner needs a DPA template, a sub-processor list with change notices, a record of processing, security measures, an n8n set not to keep execution data (ADR 0015 records that payloads "persist in n8n execution logs"), and a rewritten privacy policy, whose short version today says the author receives nothing. A lawyer's review is [VERIFY] (cost not researched).

**WordPress.org guidelines.**
- Guideline 6: "Software as a Service is permitted"; "The service itself must provide functionality of substance and be clearly documented in the readme file." (**Fact**) A hosted workflow would likely qualify as a service of substance (**Estimate**); the readme's External services section would name it.
- Guideline 5: "Functionality may not be disabled after a trial period or quota is met." (**Fact**) Whether a free monthly quota of the author's own service falls under it is [VERIFY with the plugin review team]; the plugin itself would keep working on the site's own n8n.
- Guideline 7: "Plugins may not contact external servers without explicit and authorized consent." (**Fact**) A hosted path must be opted into in the setup dialog.

**Freemius.** Fees: "3.8% + 50¢" plus gateway fees, plus 2.3% for WordPress products (**Fact**; the same as ADR 0013 D3). Trials, add-ons, bundles and per-plan feature switches are offered (**Fact**). Metered or usage-based billing and per-licence quotas were not found on the pricing page [VERIFY in Freemius's documentation]; a free quota would then be enforced by the hosted service itself, not by Freemius.

## 3. The forecast (option (a), the cheapest hosted option)

**Inputs.**

| Input | Value | Mark |
|---|---|---|
| Hosted plan price | 99 a year per site, Pro included | **Assumed** (the owner's to set; Pro is 49 for 1 site, ADR 0013 D5; 99 is there the 5-site pack, not this plan) |
| Free use | 5 reviews a month per free hosted site | **Assumed** |
| Reviews of a paid hosted site | 20 a month | **Assumed** (the 20-post example of `docs/cost-example.md`) |
| AI cost per review | at most 0.04 on Claude Sonnet 5.5 | **Fact** (`docs/cost-example.md`, measured 2026-11-04, prices re-read 2026-12-23) |
| AI per free site per month | 5 × 0.04 = 0.20 | **Estimate** |
| AI per paid site per month | 20 × 0.04 = 0.80 | **Estimate** |
| Payment fee per 99 sale | 3.8 % (3.76) + 2.3 % (2.28) + 0.50 = 6.54, + gateway [VERIFY]; 0.545 a month | **Estimate** on **Fact** rates |
| Hosting | one server, about €15 a month (Hetzner CPX12 €11.99 excl. VAT, **Fact**, + backups [VERIFY]); two servers (€30) from month 13 at high adoption only | **Assumed** |
| n8n licence | 0, if n8n confirms (a) in writing; otherwise unknown | **Assumed** [VERIFY] |
| Owner's time | 4 h a month fixed operations + 0.25 h per paid site + 0.05 h per free site a month | **Assumed** |
| Owner's hour | 50 | **Assumed** (for the break-even with time) |
| One-off | 40 h build + 16 h legal texts = 56 h | **Assumed** |
| Adoption (free / paid hosted sites) | low 20 / 2 at month 12, 50 / 5 at month 24; base 100 / 10 and 300 / 30; high 500 / 50 and 1,500 / 150 | **Assumed** (no real users: 64 GitHub downloads in all, listing not deployed) |
| Ramp | linear from 0 at month 0 to month 12, then to month 24 | **Assumed** |

**Run rate in month 12 and month 24** (**Estimate**; revenue = paid × 99 / 12; fees = paid × 0.545; AI = free × 0.20 + paid × 0.80; time = 4 + 0.25 × paid + 0.05 × free):

| Scenario, month | Revenue | Fees | AI, free use | AI, paid use | Hosting | Licence | Cash net | Owner's time | Net with time at 50/h |
|---|---|---|---|---|---|---|---|---|---|
| Low, 12 | 16.50 | 1.09 | 4.00 | 1.60 | 15 | 0 [VERIFY] | −5.19 | 5.5 h | −280.19 |
| Low, 24 | 41.25 | 2.73 | 10.00 | 4.00 | 15 | 0 [VERIFY] | 9.52 | 7.75 h | −377.98 |
| Base, 12 | 82.50 | 5.45 | 20.00 | 8.00 | 15 | 0 [VERIFY] | 34.05 | 11.5 h | −540.95 |
| Base, 24 | 247.50 | 16.35 | 60.00 | 24.00 | 15 | 0 [VERIFY] | 132.15 | 26.5 h | −1,192.85 |
| High, 12 | 412.50 | 27.25 | 100.00 | 40.00 | 15 | 0 [VERIFY] | 230.25 | 41.5 h | −1,844.75 |
| High, 24 | 1,237.50 | 81.75 | 300.00 | 120.00 | 30 | 0 [VERIFY] | 705.75 | 116.5 h | −5,119.25 |

**Totals over 12 and 24 months** (**Estimate**; on a linear ramp a variable line totals 6.5 × its month-12 rate over months 1 to 12, and 5.5 × the month-12 rate + 6.5 × the month-24 rate over months 13 to 24; hosting is paid every month; the 56 h one-off is not included):

| Scenario | Revenue 12 / 24 | Fees 12 / 24 | AI 12 / 24 | Hosting 12 / 24 | Cash net 12 / 24 | Owner's time 12 / 24 |
|---|---|---|---|---|---|---|
| Low | 107.25 / 466.13 | 7.09 / 30.79 | 36.40 / 158.20 | 180 / 360 | −116.24 / −82.87 | 57.8 h / 138.4 h |
| Base | 536.25 / 2,598.75 | 35.43 / 171.68 | 182.00 / 882.00 | 180 / 360 | 138.82 / 1,185.07 | 96.8 h / 332.3 h |
| High | 2,681.25 / 12,993.75 | 177.13 / 858.38 | 910.00 / 4,410.00 | 180 / 540 | 1,414.12 / 7,185.37 | 291.8 h / 1,277.3 h |

**Break-even** (**Estimate**):
- **Cash only:** a paid site brings 8.25 − 0.545 − 0.80 = 6.905 a month. With 10 free sites per paid site (the scenarios' ratio), it nets 6.905 − 10 × 0.20 = 4.905, so the €15 server is covered from 15 / 4.905 = 3.06, that is **4 paid sites** (with 40 free).
- **With the owner's time at 50 an hour:** each paid site and its 10 free sites cost 0.75 h (37.50) + 2.80 in tokens. Solving p × 0.939 − 0.042 ≥ 40.30 gives **p ≈ 43 a month per paid site (about 516 a year)**, before the fixed 4 h + €15 (215 a month). At 99 a year the plan never breaks even once time counts.
- **Sensitivity:** on Claude Haiku 5.5 ($0.10 / $0.50 per million tokens, **Fact**, pricing page), a review of about 3,000 input tokens (**Fact**, the average post in `docs/cost-example.md`) and the 2,500-token output cap would cost about 3,000 × 0.10 / 10⁶ + 2,500 × 0.50 / 10⁶ ≈ 0.0016 (**Estimate**; Haiku's tokenizer may count differently [VERIFY]), against 0.031 on Sonnet for the same shape and the rounded-up 0.04 used above: the AI lines shrink about twenty- to twenty-five-fold. The conclusion holds: time, not tokens, decides. Reviews tuned on Sonnet may read differently on Haiku (ADR 0009).

**The other options' running cost per site per month** (**Estimate**):
- **Hosted n8n per customer:** at least €5.49 (Hetzner CPX02, 1 vCPU, 1 GB, excl. VAT, **Fact**; whether n8n runs well in 1 GB is [VERIFY]) per site, against 8.25 of revenue at 99 a year; free sites would each need an instance too (100 free sites = €549 a month at base, month 12). Plus a licence [VERIFY]. Not viable with free use.
- **(c1) Hosted proxy:** about the same as (a) in tokens and fees; hosting from €5.49 a month for one small server (**Fact**), less fixed time (**Assumed** 2 h).
- **(c2) Direct:** 0 to the owner. The author pays only the AI, 0.58 to 2.85 a month for 20 to 80 posts (**Fact**, `docs/cost-example.md`), and no n8n: today's cheapest n8n Cloud plan alone is €20 a month billed yearly (**Fact**).
- **(d) Guidance:** 0 to the owner; the author pays n8n Cloud from €20 a month (2,500 executions, **Fact**), or a small server from €5.49 excl. VAT, Railway Hobby from $5, Elestio's n8n from $11 (**Fact**), plus the skills to run it.

## 4. Risks

Likelihood and impact are **Estimates**. "Owner" is the plugin's owner; deal-breakers are marked **DB**.

| Risk | Options | Likelihood | Impact | Mitigation | Who carries it |
|---|---|---|---|---|---|
| **Licence:** n8n reads hosting for paying sites as "hosting n8n as a service" | (a); per customer certain | medium for (a), certain per customer | high: a fee of unknown size, or a stop | written answer from license@n8n.io before any build; (c2) needs no n8n | owner. **DB** for per customer until a price is known |
| **AI terms:** pooled key read as resale or proxy | (a), (c1) | low to medium | high: the account closed, every hosted site stops | written approval from Anthropic; the service adds its own prompts and never exposes a raw model call | owner. **DB** for (c1) without approval |
| **Data protection:** the owner becomes a processor of unpublished drafts, as a private person | (a), per customer, (b), (c1) | certain | high: DPA per customer, sub-processor notices, transfer safeguards, liability | DPA template and sub-processor list before the first customer; execution data not kept; lawyer's review [VERIFY] | owner |
| **Security:** one server holds every hosted site's token, and the AI key (or every site's key) | (a), (b), (c1) | medium | high: a breach spends the owner's credit or leaks customers' keys | owner's key only, never customers' keys; spend limit at the provider; per-site tokens as today (ADR 0010); patching | owner |
| **Security:** the AI key at rest in WordPress | (c2) | medium | medium: a compromised site leaks its own key | encrypted at rest, a dedicated key with a spend limit, a Forget button, as ADR 0015 did for the n8n key | site owner, guided by the plugin |
| **Abuse of the free use** | (a), (c1) | high once listed | medium: tokens paid by the owner | per-site quota in the service, spend limit at the provider, free use tied to a Freemius install | owner |
| **Availability and support** | (a), per customer, (b), (c1) | certain (any server fails sometime) | high: one outage stops every hosted site; ADR 0013 D9 promises Pro email in 5 business days, not an outage response | status page, a manual fallback to the site's own n8n, a support promise rewritten | owner. **DB** at high adoption: 116.5 h a month in month 24 is not one person's spare time |
| **Directory rules:** a free quota read as trialware (guideline 5) | (a), (c1) | low to medium | medium: a listing warning or a change request | ask the plugin review team first; the plugin keeps working on the site's own n8n | owner |
| **Brand and promise:** the privacy short version ("the plugin's author receives nothing from your site") and the "your own AI bill" message end for hosted sites | (a), per customer, (b), (c1) | certain | medium: the trust a second reader needs ("never monitor") | a separate, opt-in hosted path with its own privacy section; keep the self-hosted promise intact | owner |
| **Two paths to maintain** | (a), (c1), (c2) | certain | medium: every template change tested twice | (c2) moves prompt building into PHP once; the template then only relays | owner |
| **PHP time limits** on shared hosting during a direct call | (c2) | medium [VERIFY] | medium: a review that never lands | background run (WP-Cron or a loopback), a timeout message, n8n kept as the alternative | owner |

## 5. Recommendation, what would change it, the smallest test

**Recommendation: no-go on a hosted plan now; test demand; if demand shows, study (c2) before any hosted option.**
1. **No users to serve yet.** 64 GitHub downloads over 12 releases and an undeployed listing give no figure for A4's drop-off; a hosted plan would be built for an assumed problem.
2. **The owner's time is the binding cost.** Every hosted option makes a solo owner run a server, a processor role and an outage promise; at a 99 price the forecast never pays for that time.
3. **(c2) answers the same friction with none of those duties.** One value to type, drafts going only to the provider the site chose, no licence question, no processor role, no running cost. It changes a recorded decision (the provider key would be stored in WordPress), which the owner decides through its own spike and ADR.
4. **(d) is cheap and should happen anyway:** a "no n8n yet" path on the n8n Workflow page and the site's FAQ, pointing to n8n Cloud and to self-hosting with their real prices.

**Facts that would change it:**
- **Measured demand:** after the listing is live, a large share of activations stop at A4 with n8n named as the reason (support threads, interest emails), and enough of them say they would pay a price near the break-even with time (about 43 a month per site, **Estimate**). That would reopen (a).
- **A written "yes" from n8n and from Anthropic** for option (a) at no licence fee, together with a lawyer's estimate of the processor setup: removes two deal-breakers, not the time cost.
- **(c2) proves unworkable** (PHP limits on common hosts, or the owner refuses storing the key): then (c1) becomes the hosted option to study, with Anthropic's written approval first.

**The smallest experiment (no build, no counter, within ADR 0016):** once the listing is live, add one sentence to the n8n Workflow page's help and to the site's FAQ: "Don't want to run n8n? Write to hello@postquality.com with the word 'hosted' and say what you would pay." Count the distinct sites that write over 8 weeks, together with WordPress.org support threads that name n8n as the blocker. A threshold of 10 distinct sites, with stated prices, is a reasonable bar (**Assumed**; the owner sets it). It reads the demand from emails, which ADR 0016 already uses as a signal, and promises nothing.

## 6. Draft ADR (as proposed; recorded as [ADR 0020](../../docs/adr/0020-no-hosted-workflow-plan-demand-tested-first.md) on 2026-12-23)

> **00NN. No hosted workflow plan for now; demand is tested first, and a direct mode is studied before any hosting**
>
> - Status: proposed (spike PQM-51); becomes accepted, or is replaced by a go, when the owner decides
> - Date: 2026-12-23
>
> **Context.** Every site brings its own n8n (ADR 0015), and A4 of `docs/user-paths.md` is the friction wall. The owner asked on 2026-11-04 whether a hosted workflow, with free use, should open a paid plan for authors who cannot run n8n. Spike PQM-51 compared: the status quo; one shared n8n run by the owner; a hosted n8n per customer; the shared n8n under a commercial licence; a hosted proxy without n8n; the plugin calling the AI provider directly; guidance and partner referral. Facts: 64 GitHub downloads over 12 releases and the listing not yet deployed (2026-12-23); n8n's licence FAQ allows triggering pre-built workflows by webhook but requires a licence to host n8n as a service; Anthropic's terms allow powering a product and forbid resale and unauthorised proxying; a hosting owner becomes each site's processor (GDPR Art. 28 and 44, FADP Art. 16; FADP Art. 9 not read). The forecast (all adoption figures assumed) is cash-positive from about 4 paying sites on a shared server but needs 5.5 to 116.5 hours a month of the owner's time (low scenario at month 12 to high at month 24).
>
> **Decision.**
> - No hosted workflow plan is built now.
> - Once the listing is live, the n8n Workflow page and the site's FAQ gain a "no n8n yet" path (n8n Cloud, self-hosting, real prices) and one sentence that invites interest in a hosted plan by email.
> - The interest is counted for 8 weeks after the listing goes live. If it passes the owner's threshold, a spike sizes a direct mode (the plugin calls the provider with the site's own key, no n8n) before any hosted option.
>
> **Consequences.**
> - **Easier:** no server, no processor role, no licence or resale question; the privacy promise stays as worded.
> - **Harder:** authors who cannot run n8n still meet the wall until a direct mode exists.
> - **Reopens when:** the interest passes the threshold; n8n and Anthropic confirm option (a) in writing; or the direct mode proves unworkable.

## 7. Sources (all read 2026-12-23)

**This repository:** `docs/north-star.md`; ADRs 0009, 0010, 0013, 0015, 0016 under `docs/adr/`; `docs/policies/privacy.md`; `docs/distribution.md`; `docs/cost-example.md`; `docs/user-paths.md` A4. GitHub releases of this repository through the GitHub API (12 releases, 64 downloads).

**Outside:**
- n8n licence: https://raw.githubusercontent.com/n8n-io/n8n/master/LICENSE.md
- n8n licence FAQ: https://docs.n8n.io/n8n-community-license/community-license/license-faq.md
- n8n support, licence use cases: https://support.n8n.io/article/can-i-use-your-license-for-my-use-case
- n8n Cloud prices: https://n8n.io/pricing/
- Hetzner Cloud: https://www.hetzner.com/cloud/regular-performance/ (the page showed "This product is currently unavailable" next to its buttons)
- Railway: https://railway.com/pricing
- Elestio n8n: https://elest.io/open-source/n8n
- Freemius: https://freemius.com/pricing/
- Anthropic Commercial Terms: https://www.anthropic.com/legal/commercial-terms
- Anthropic Usage Policy: https://www.anthropic.com/legal/aup
- Anthropic retention: https://privacy.claude.com/en/articles/7996866-how-long-does-anthropic-store-my-organizations-data
- Anthropic zero data retention: https://platform.claude.com/docs/en/manage-claude/api-and-data-retention
- Anthropic DPA: https://www.anthropic.com/legal/data-processing-addendum
- Anthropic prices: https://platform.claude.com/docs/en/about-claude/pricing
- OpenAI data controls: https://developers.openai.com/api/docs/guides/your-data
- OpenAI DPA: https://openai.com/policies/data-processing-addendum/
- GDPR Art. 28: https://gdpr-info.eu/art-28-gdpr/ ; Art. 44: https://gdpr-info.eu/art-44-gdpr/
- Swiss FADP Art. 16 (secondary source): https://prighter.com/resources/laws/swiss-fadp/fadp/articles/article-16
- Swiss-US Data Privacy Framework: https://www.edoeb.admin.ch/en/15082024-new-swiss-us-data-privacy-framework
- WordPress.org guidelines: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- WordPress.org review checklist: https://make.wordpress.org/plugins/handbook/performing-reviews/review-checklist/

**Not verified:** whether n8n reads option (a) as allowed; an n8n Embed or Enterprise price; whether n8n Cloud's paid plans expose the public API the setup dialog needs (ADR 0015: the trial has none); whether n8n runs well on 1 GB; Hetzner backup pricing; Freemius gateway fees, metered billing and quotas; Anthropic's view of a pooled key, zero retention for Sonnet, the Swiss addendum's reach, its US framework certification; OpenAI's resale terms; FADP Art. 9's wording; the plugin review team's view of a service quota; PHP time limits for a direct call on common hosts; whether n8n runs an affiliate programme for a partner referral.

## 8. Proposed follow-ups (not created)

1. **Story:** the "no n8n yet" guidance and the interest sentence on the n8n Workflow page and the site's FAQ (option (d) and the experiment).
2. **Spike, only once the interest passes the owner's threshold:** a direct mode, the plugin calling the provider without n8n: PHP time limits, background run, key storage, porting the template's prompt building, what it does to ADRs 0009 and 0015.
3. **Owner:** ask license@n8n.io and Anthropic in writing, only if option (a) or (c1) is reopened.
4. **Owner:** ask the plugin review team about a service's free quota, only if free hosted use is reopened.
5. **ADR** on the decision (criterion 5): done, [ADR 0020](../../docs/adr/0020-no-hosted-workflow-plan-demand-tested-first.md).
