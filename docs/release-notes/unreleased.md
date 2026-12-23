## Upgrading from an earlier version

**Results now show words, and only Review and Audit show a status.** In a post's Details on Post Reviews, stored values such as `needs_sources` read "Sources needed", the Audit's SEO part is headed "SEO", and the "Needs revision" pill shows only on Review and Audit results, no longer beside Takeaways, Sources or SEO. A Takeaways, Sources or SEO run now toasts "<Agent> complete." Nothing to do; your stored results are unchanged.

**A review now shows what would make the post stronger first, then the score.** In Post Reviews' Details and in the PostQuality box in the post editor, the suggested edits come first, then a "Score" part with the status, the score, the date and the four pillars. The setup guide's first review line leads with the next step too. Nothing to do; your stored results are unchanged.

**A Review that cannot be saved now says why.** When Claude's answer is cut off before it ends, when Claude declines to answer, when the answer is empty, or when it cannot be read, Post Reviews now shows one plain sentence for each, with what to do, instead of "returned invalid JSON" for all of them. Nothing is saved and nothing is guessed: no score, and a rewrite leaves your post as it was. This needs workflow version 12: use **Update workflow** (or **Re-import the workflow**) on the n8n Workflow page. An older workflow keeps working and keeps its older message.

**The privacy policy now says how the post reaches your n8n workflow.** It said the workflow reads the post through the plugin's REST API; the plugin sends the post in the webhook call, and the workflow the plugin provides only writes back to your site. The list of what the call carries now also names the post's type and its REST address. Nothing changes on your site. Nothing to do.

**The privacy policy now says what deleting the plugin leaves.** Deleting PostQuality leaves `fs_accounts`, the record Freemius keeps on your site for every Freemius-powered plugin or theme there; the policy now says what it can hold and that you can delete it once no other such product is installed. Nothing changes on your site. Nothing to do.

**A post reviewed again shows how its review moved.** In Post Reviews' Details and in the PostQuality box in the post editor, the "Score" part of a review now says how the score, and each of the four pillars, moved since the post's previous finished review, in the same plain words whichever way it moved. It is worked out in your browser from the reviews already stored: nothing new is stored or sent. Nothing to do.
