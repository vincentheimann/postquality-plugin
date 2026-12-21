## Upgrading from an earlier version

**Start over's n8n box now starts unticked.** In the Start over dialog on the n8n Workflow page, the box that also deletes the workflow and its credentials in n8n is unticked for a wizard-made setup too. Tick it to delete them in n8n as before. Nothing to do.

**The Anthropic credential in n8n now names its site.** A new setup creates "Anthropic - example.com" (for a site at example.com) instead of "Anthropic - Claude", so two sites on one n8n no longer share a credential name. A setup made before keeps "Anthropic - Claude" and keeps working. Nothing to do.

**A Pro site whose n8n workflow is still the Free one is told, and its paid commands wait.** On a licensed site, when PostQuality knows the workflow is the Free one, Dashboard and Post Reviews show a notice with the way to update it, and Sources, SEO, Audit and Rewrite are shown but held until you update the workflow (Review, Takeaways and Insert into Post keep working; scheduled runs of a paid command are skipped meanwhile). Once, at the first admin page load with an active license, and only when an n8n URL is saved and no workflow check is stored, PostQuality sends one test connection to learn which workflow answers; it calls no AI. A site already on Pro gets that check once after updating to this version. Nothing to do: update the workflow when the notice asks.
