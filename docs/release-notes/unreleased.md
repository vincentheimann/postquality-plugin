## Upgrading from an earlier version

**The n8n check now asks for the scopes the setup uses.** Connect and Check again now test the ten scopes the setup needs (the n8n API key field lists them) and name any the key lacks. A site keeps its connection until its next check. A key with All scopes, or Custom with the ten, passes. If your key was made with Custom, check it holds them.

**Start over's n8n box now starts unticked.** In the Start over dialog on the n8n Workflow page, the box that also deletes the workflow and its credentials in n8n is unticked for a wizard-made setup too. Tick it to delete them in n8n as before. Nothing to do.

**The Anthropic credential in n8n now names its site.** A new setup creates "Anthropic - example.com" (for a site at example.com) instead of "Anthropic - Claude", so two sites on one n8n no longer share a credential name. A setup made before keeps "Anthropic - Claude" and keeps working. Nothing to do.
