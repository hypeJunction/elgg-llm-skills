# Iron Laws (full text)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Iron Laws

1. **NEVER SKIP A MAJOR VERSION** — 2.x→3.x→4.x→5.x→6.x. Skipping guarantees missed breaking changes.
2. **NEVER MIGRATE WITHOUT A BRANCH** — Branch name is the TARGET version: `migrate/elgg-{TARGET}.x` (e.g., 3→4 = `migrate/elgg-4.x`).
3. **VERIFY IN DOCKER** — Plugin must activate and site must render before proceeding.
4. **TESTS BEFORE MIGRATION — INCLUDING THE RENDER BASELINE** — Write tests against the CURRENT working version BEFORE running any migration rules. Tests are your regression safety net. **Unit tests are NOT sufficient** — entity-CRUD unit tests pass while views/routes fatal, which is how this whole class of bug hides. You MUST also capture a **route-render golden master** (every route → status, anon + authenticated) against the working baseline version, and diff it at every later version (`bin/baseline-golden-master.sh` / `bin/verify-route-coverage.sh`; the live N-1 site is the oracle). A route that worked on N-1 and 5xxes on N is a regression. If tests/baseline don't exist, create them first (Phase 1.8). Migration CANNOT start until pre-migration tests pass AND the render baseline is captured in Docker.
5. **CLOSURES CANNOT GO IN elgg-plugin.php** — Elgg 4+ serializes plugin config. Use class-based callbacks or Bootstrap.
6. **DIRECTORY NAME MUST MATCH composer.json** — Elgg 4+ requires plugin dir matches the `name` field (lowercase).
7. **LINEAR VERSION KNOWLEDGE ONLY** — When migrating from version N to N+1, the agent MUST only apply N+1 APIs, patterns, and conventions. Do NOT use APIs from version N+2 or later. Example: when migrating 3.x→4.x, use `\Elgg\Hook` (4.x), NOT `\Elgg\Event` (5.x); use `elgg_trigger_plugin_hook()` (4.x, deprecated), NOT `elgg_trigger_event_results()` (5.x). Run `--verify` after every migration to catch leakage.
8. **SECURITY SWEEP AFTER EVERY MIGRATION** — Run `--security` after applying rules. Fix critical findings before committing. Security debt from legacy code gets inherited — catch it at the version boundary.
9. **DOCUMENT AFTER MIGRATION** — After each version step, generate a plugin architecture summary documenting the current structure, registered hooks/events, entities, routes, and any migration notes for future reference.
10. **FOLLOW ELGG CODING STYLE** — Migrated code must follow Elgg's coding standards for the target version. Run PHP_CodeSniffer with Elgg's ruleset after each change. See `references/coding-standards.md` for version-specific rules.
11. **COMPOSER CONSTRAINTS ARE NON-NEGOTIABLE** — Set `elgg/elgg` and `php` per the version table in "Composer Requirements Per Migration Branch" below. Wrong constraints are silent bugs that only surface when someone tries to install the plugin.
12. **EVERY MIGRATE BRANCH NEEDS DOCKER INFRA** — Copy the template from `<skill-infra>/infra/elgg{N}/` to `docker/` on every migrate branch. Without Docker infra, the branch cannot be tested.
13. **EACH BRANCH MUST BE BASED ON THE PREVIOUS** — `migrate/elgg-N.x` must be based on `migrate/elgg-(N-1).x`. Create it with `git checkout migrate/elgg-(N-1).x && git checkout -b migrate/elgg-N.x` or merge it in before starting migration work.
14. **FIX BUGS AT THEIR ORIGIN VERSION, THEN FORWARD-PORT** — When you find a defect on a migrated branch, NEVER just patch the branch you found it on. Bisect to the earliest version where the breaking change occurred and fix it there, then propagate up the chain. A bug found on 7.x is almost never 7.x-only — it is usually latent on every branch since the API broke. See "Retrospective bug fixing" below.

---
