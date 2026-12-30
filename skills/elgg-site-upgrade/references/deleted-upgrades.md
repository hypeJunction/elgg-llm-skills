# Finish the upgrades Elgg deleted

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Finish the upgrades Elgg deleted

Run this against the migrated database, at every tier and again at the end:

```sql
SELECT e.guid, MAX(CASE WHEN m.name='class' THEN m.value END) AS class
FROM elgg_entities e JOIN elgg_metadata m ON m.entity_guid = e.guid
WHERE e.subtype = 'elgg_upgrade'
GROUP BY e.guid
HAVING MAX(CASE WHEN m.name='is_completed' THEN m.value END) IN ('0')
    OR MAX(CASE WHEN m.name='is_completed' THEN m.value END) IS NULL;
```

Anything it returns is one of three things. `references/7x-prune-orphaned-upgrades.php` sorts them:

| Kind | Why it never ran | What to do |
|---|---|---|
| Never invoked | the chain used `elgg-cli upgrade` instead of `upgrade all` | run `elgg-cli upgrade all -n -f` |
| Dead class | a later Elgg release deleted the upgrade class; `getPendingUpgrades()` silently drops any upgrade whose batch cannot be instantiated | do the work by hand, then delete the entity |
| camelCase twin | Elgg 4 lowercased plugin ids and an upgrade's identity is `{plugin_id}:{version}`; `hypeMaps:…` is orphaned while `hypemaps:…` completes | delete the camelCase entity |

The two dead-class upgrades that cost bodyology real content, with the SQL that finishes each:

- `\Elgg\Pages\Upgrades\MigratePageTop` → `references/7x-migrate-page-top.sql`
- `\Elgg\Discussions\Upgrades\MigrateDiscussionReply(+River)` → `references/7x-migrate-discussion-replies.sql`

Verify every other dead upgrade against live data before assuming it was a no-op. Most were
(bodyology's groups had no icons to transfer), but `PublicLikesAnnotations` had left 80 of 780
likes invisible to other members.

Two more things will abort the run before it reaches any of this:

- Core's `AlterDatabaseToMultiByteCharset` ALTERs `elgg_private_settings`, a table Elgg 4 removed,
  and dies before converting anything. Do the conversion yourself
  (`references/7x-utf8mb4-convert.sh` — it discovers the table list at runtime rather than
  hardcoding it, and skips the ARCHIVE/MEMORY tables that cannot be converted), then mark the
  upgrade completed. **Marking it complete is not enough on its own**: on bodyology the preview's
  eight core tables (`elgg_entities`, `elgg_metadata`, `elgg_annotations`, …) were still
  `utf8_general_ci` afterwards, because the upgrade had never converted anything.
- One batch reporting a failure rejects Elgg's promise and aborts the whole run. See `FC-UPG-04`
  and `FC-UPG-05` in the elgg-migrate failure catalog — six of bodyology's own batches looped
  forever, and three failed on rows they could never convert.

Then crawl the DEPLOYED preview, anonymously and as a logged-in member:
`bin/verify-preview-live.sh`. It is the only gate here that reads the running site rather than
source or a local stack. The authenticated pass is the point: `/discussion/all` was a hard 500 for
every logged-in non-admin while anonymous visitors saw a clean 200.

---
