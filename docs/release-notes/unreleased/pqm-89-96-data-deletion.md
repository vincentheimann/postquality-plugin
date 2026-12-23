## Fixed

**Deleting the plugin now also cancels a batch of scheduled reviews that was still being sent, and "Delete all plugin data" no longer touches other sites of a multisite network.** Nothing to do. Deleting the plugin leaves nothing scheduled behind. On a multisite network (which the plugin still does not support), Danger Zone's "Delete all plugin data" now removes only what belongs to the site it runs on; the monthly counters and dismissed notices of users, which every site of the network shares, stay.
