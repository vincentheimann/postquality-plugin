## Upgrading from an earlier version

**The n8n check now asks for the scopes the setup uses.** Connect and Check again now test the ten scopes the setup needs (the n8n API key field lists them) and name any the key lacks. A site keeps its connection until its next check. A key with All scopes, or Custom with the ten, passes. If your key was made with Custom, check it holds them.

**Start over's n8n box now starts unticked.** In the Start over dialog on the n8n Workflow page, the box that also deletes the workflow and its credentials in n8n is unticked for a wizard-made setup too. Tick it to delete them in n8n as before. Nothing to do.

**The Anthropic credential in n8n now names its site.** A new setup creates "Anthropic - example.com" (for a site at example.com) instead of "Anthropic - Claude", so two sites on one n8n no longer share a credential name. A setup made before keeps "Anthropic - Claude" and keeps working. Nothing to do.

**A Pro site whose n8n workflow is still the Free one is told, and its paid commands wait.** On a licensed site, when PostQuality knows the workflow is the Free one, Dashboard and Post Reviews show a notice with the way to update it, and Sources, SEO, Audit and Rewrite are shown but held until you update the workflow (Review, Takeaways and Insert into Post keep working; scheduled runs of a paid command are skipped meanwhile). Once, at the first admin page load with an active license, and only when an n8n URL is saved and no workflow check is stored, PostQuality sends one test connection to learn which workflow answers; it calls no AI. A site already on Pro gets that check once after updating to this version. Nothing to do: update the workflow when the notice asks.

**Runs that never report back now end as failed.** A command n8n accepted but never answered read Processing for good. After 15 minutes it now shows as failed, with the reason, and the post can be selected and run again. Runs already stuck on your site show this way at once, and History lists each run once, so its count may drop. Nothing to do.

**Notices now show inside the window.** The short notices in the corner of Post Reviews and the Dashboard ("Review requested", the outcome of a run, Insert into Post's confirmation) were drawn below and to the right of the window, so only screen readers got them. They now show at the bottom right. Nothing to do.

**On Post Reviews, Yoast's scores now stay visible on laptop screens.** When the window narrows and Yoast SEO is active, the Updated column now gives way before the Yoast SEO column, which (with its help button) stays down to a narrower window. Sites without Yoast SEO see no change. Nothing to do.
