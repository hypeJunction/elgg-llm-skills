# Final verification and missing-feature diff

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Final verification

Before declaring Part A complete, confirm all of the following. Missing any
of them means production isn't ready:

- All Elgg version steps complete (every step in the upgrade path)
- `composer install` succeeds on each migration branch (see "Verify composer consistency" above)
- All PHP dependencies at latest stable
- All JS/CSS dependencies at latest stable
- Full test suite green (PHPUnit + Vitest + Playwright)
- Docker boots with all plugins active using the recorded order
- No PHP errors in `error.log`
- No JS console errors in the browser
- **Zero pending `elgg_upgrade` entities** (see the query in "Finish the upgrades Elgg deleted")
- **Every object subtype yields a non-empty `getURL()`** — an entity whose subtype was never
  migrated has no class and no URL, so nothing links to it and nothing 404s. A route crawl
  cannot see it. Ask each entity for its own permalink and fetch it.
- **`check-release-lag.sh` reports zero lag** — `composer.lock` pin == newest tag == branch tip.
  Source gates read the branch; the site installs the tag. A fix you never tagged is not deployed,
  and rebuilding the image will not change that.
- **Pretty/SEF URLs resolve on the deployed host** (`/@username`, `/blog/{guid}-{slug}`). On a
  subpath deployment these are the canary: if the reverse proxy strips the prefix without sending
  `X-Forwarded-Prefix`, every rewritten route 404s and nothing is logged.

When all of these hold, the migration branches are ready for Part B.

## FIRST when a feature is missing: diff the active plugin set

Before debugging any "feature X is gone" report, run:

```
bin/verify-plugin-composition.sh --source-tsv <prod-active-plugins.tsv> --target-db <migrated-db>
```

Elgg boots each active plugin in a try/catch and **auto-disables any plugin that throws at boot**.
So a plugin that is active on production but inactive on the migrated site is the single loudest
signal of a migration fatal — and it silently removes that plugin's whole feature surface (routes,
actions, views, hooks) with no 500 to point at. Two causes:

- **Boot fatal** — `elgg-cli plugins:activate <id>` reproduces the error; fix it, re-activate.
- **Restore gap** — it was never re-activated when prod's active set was restored (not on disk at
  restore time, or an id-case mismatch). Re-activate, then confirm it STAYS active after a
  cache clear + fresh boot (a boot fatal re-disables it).

A plugin ABSENT from the target disk is usually a 2.x plugin removed/absorbed into 7.x core —
confirm the feature is covered by core, then ignore. See FC-ALL-17 in the elgg-migrate catalog.
