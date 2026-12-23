## Upgrading from an earlier version

**Results now show words, and only Review and Audit show a status.** In a post's Details on Post Reviews, stored values such as `needs_sources` read "Sources needed", the Audit's SEO part is headed "SEO", and the "Needs revision" pill shows only on Review and Audit results, no longer beside Takeaways, Sources or SEO. A Takeaways, Sources or SEO run now toasts "<Agent> complete." Nothing to do; your stored results are unchanged.

**A review now shows what would make the post stronger first, then the score.** In Post Reviews' Details and in the PostQuality box in the post editor, the suggested edits come first, then a "Score" part with the status, the score, the date and the four pillars. The setup guide's first review line leads with the next step too. Nothing to do; your stored results are unchanged.

**The privacy policy now says how the post reaches your n8n workflow.** It said the workflow reads the post through the plugin's REST API; the plugin sends the post in the webhook call, and the workflow the plugin provides only writes back to your site. The list of what the call carries now also names the post's type and its REST address. Nothing changes on your site. Nothing to do.

**The privacy policy now says what deleting the plugin leaves.** Deleting PostQuality leaves `fs_accounts`, the record Freemius keeps on your site for every Freemius-powered plugin or theme there; the policy now says what it can hold and that you can delete it once no other such product is installed. Nothing changes on your site. Nothing to do.

**A post reviewed again shows how its review moved.** In Post Reviews' Details and in the PostQuality box in the post editor, the "Score" part of a review now says how the score, and each of the four pillars, moved since the post's previous finished review, in the same plain words whichever way it moved. It is worked out in your browser from the reviews already stored: nothing new is stored or sent. Nothing to do.

**Review now runs on drafts, from the editor box.** A person who may edit a draft can run Review on it from the PostQuality box in the post editor, before publishing. At the writer's request the draft's unpublished title and text are sent to your n8n workflow and the AI provider you set up, as for a published post, and no notification is sent for a draft. Only Review runs on a draft, and nothing about the draft changes. Nothing to do.

**You can delete a post's results.** In a post's Details on Post Reviews, a "Delete results" button, apart from the run buttons and only on posts you may edit, deletes every stored PostQuality result of that post for good, after a confirmation; the post itself is never changed, and it cannot be done while a command is running on the post. Your monthly count of AI actions is not given back, and the post can be reviewed again at once. The privacy policy now says so. Nothing to do.
