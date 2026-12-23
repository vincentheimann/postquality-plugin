## Upgrading from an earlier version

**Results now show words, and only Review and Audit show a status.** In a post's Details on Post Reviews, stored values such as `needs_sources` read "Sources needed", the Audit's SEO part is headed "SEO", and the "Needs revision" pill shows only on Review and Audit results, no longer beside Takeaways, Sources or SEO. A Takeaways, Sources or SEO run now toasts "<Agent> complete." Nothing to do; your stored results are unchanged.

**The privacy policy now says how the post reaches your n8n workflow.** It said the workflow reads the post through the plugin's REST API; the plugin sends the post in the webhook call, and the workflow the plugin provides only writes back to your site. The list of what the call carries now also names the post's type and its REST address. Nothing changes on your site. Nothing to do.
