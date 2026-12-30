# Iron Laws (full text)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Iron Laws

1. **SCAN BEFORE WRITING** — Read every PHP file in the plugin first. Never write tests for functionality you haven't read.
2. **TEST BEHAVIOR, NOT IMPLEMENTATION** — Test what the plugin does, not how it does it.
3. **MATCH THE ELGG VERSION** — Use the correct base classes and session API for the target version.
4. **RUN IN DOCKER** — ALL operations (PHPUnit, Playwright, npm) run inside containers. Nothing executes on the host.
5. **UI TESTS ARE MANDATORY** — Every plugin with user-facing features MUST have Playwright tests that assert both UI state and database state.
6. **TESTS FIRST FOR MIGRATIONS** — When a plugin is about to be migrated to a new major, generate and run the `BaselineTest` + `MigrationRegressionTest` **before** editing a single line of plugin code. `MigrationRegressionTest` MUST be RED first (it proves the failure classes are present); a migration that never showed RED never proved it fixed anything.

---
