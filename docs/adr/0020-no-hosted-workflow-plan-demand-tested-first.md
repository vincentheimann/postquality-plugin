# 0020. No hosted workflow plan for now; demand is tested first, and a direct mode is studied before any hosting

- Status: accepted
- Date: 2026-12-23
- Decided by: the lead session, under the project's rule that the recommended option is taken at decisions and recorded. The owner can overturn it.

## Context

Every site brings its own n8n (ADR 0015), and A4 of `docs/user-paths.md` is the friction wall. On 2026-11-04 the owner asked whether a hosted workflow, with free use, should open a paid plan for authors who cannot run n8n. Spike PQM-51 compared seven options; its findings, with sources read on 2026-12-23, are in `_bmad-output/backlog/spike-hosted-workflow-plan-findings.md`:
- the status quo;
- one shared n8n run by the owner;
- a hosted n8n per customer;
- the shared n8n under a commercial n8n licence;
- a hosted proxy without n8n;
- the plugin calling the AI provider directly;
- guidance and a partner referral.

Facts (findings, sections 2 and 7):
- **Demand:** the 12 GitHub releases have 64 downloads in total, and the WordPress.org listing is not deployed yet (2026-12-23).
- **n8n:** its licence FAQ allows triggering pre-built workflows by webhook. Hosting n8n as a service needs a licence, whose price is not public.
- **Anthropic:** its terms allow powering a product, and forbid resale and unauthorised proxying.
- **Data protection:** a hosting owner becomes each site's processor (GDPR Art. 28 and 44, FADP Art. 16; FADP Art. 9 was not read).

The forecast (findings, section 3) is cash-positive from about 4 paying sites on a shared server (**Estimate**). It needs 5.5 to 116.5 hours a month of the owner's time, from the low scenario at month 12 to the high scenario at month 24 (**Estimate**). Its inputs are **Assumed**: adoption, a 99-a-year price, time per site. At 99 a year the plan never pays for the owner's time counted at 50 an hour (**Assumed**). It would need about 43 a month per paying site (**Estimate**).

## Decision

- No hosted workflow plan is built now.
- Once the listing is live, the n8n Workflow page and the site's FAQ gain a "no n8n yet" path: n8n Cloud and self-hosting, with their real prices. They also gain one sentence that invites interest in a hosted plan by email.
- The interest is counted for 8 weeks after the listing goes live, together with WordPress.org support threads that name n8n as the blocker. The threshold is 10 distinct sites that state a price (**Assumed**; the owner may change it).
- If the interest passes the threshold, a spike sizes a direct mode before any hosted option: the plugin calls the provider with the site's own key, and no n8n is needed.

## Consequences

- **Easier:** no server, no processor role, no licence or resale question. The privacy promise stays as worded ("the plugin's author receives nothing from your site").
- **Harder:** authors who cannot run n8n still meet the wall until a direct mode exists.
- **Reopens when:**
  - the interest passes the threshold;
  - n8n and Anthropic confirm the shared option in writing;
  - or the direct mode proves unworkable.
- **Committed to:** the follow-up items the findings list in section 8.
- Extends ADR 0015 and supersedes nothing. A direct mode would amend ADRs 0009 and 0015, whose policy is that the provider key is never stored.
