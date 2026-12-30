---
name: elgg-test-writer
description: >
  Use when writing PHPUnit tests for Elgg plugins, generating test suites,
  or adapting tests between Elgg versions. Triggers on "test elgg plugin",
  "write elgg tests", "elgg integration test".
---

# elgg-test-writer

Write PHPUnit (unit + integration) and Playwright tests for Elgg plugins, in Docker, for Elgg 2.x to 7.x. Use before a migration (tests-first baseline, `BaselineTest` + `MigrationRegressionTest`) and whenever a plugin needs behaviour coverage, CI, or phpcs backfill.

**Linear knowledge rule:** use only the step file(s) for the target version; do not apply notes for later versions.

## Workflow (each step links to its detail)

0. Scaffold the plugin docker stack: [scaffold-docker-stack](references/scaffold-docker-stack.md), [skill-layout](references/skill-layout.md)
1. Tests-first suite BEFORE any plugin code change (RED first): [tests-first](references/tests-first.md)
2. Scan the plugin, decide what to test, set up infrastructure: [workflow](references/workflow.md), [quick-reference](references/quick-reference.md)
3. Write PHPUnit tests (Seeder is the fixture source): [seeder-fixtures](references/seeder-fixtures.md), [file-templates](references/file-templates.md)
4. Write Playwright tests asserting UI AND database state: [playwright-tests](references/playwright-tests.md)
5. Run and verify in containers: [run-and-verify](references/run-and-verify.md), [docker-verification](references/docker-verification.md)
6. Check against the coverage rubric and checklist: [coverage-rubric](references/coverage-rubric.md)
7. CI workflows and phpcs backfill: [ci-setup](references/ci-setup.md)
8. Avoid known pitfalls: [common-mistakes-checklist](references/common-mistakes-checklist.md); general: [common-mistakes](references/common-mistakes.md)

Version notes index: [version-notes](references/version-notes.md). Full text of the laws: [iron-laws](references/iron-laws.md).

## To write tests for target version X read exactly these files

| Target | Files |
|--------|-------|
| 3.x (from 2.x) | [steps/2x-to-3x.md](references/steps/2x-to-3x.md) |
| 4.x (from 3.x) | [steps/2x-to-3x.md](references/steps/2x-to-3x.md) (3.x baseline), [steps/3x-to-4x.md](references/steps/3x-to-4x.md) |
| 5.x (from 4.x) | [steps/3x-to-4x.md](references/steps/3x-to-4x.md), [steps/4x-to-5x.md](references/steps/4x-to-5x.md) |
| 6.x (from 5.x) | [steps/4x-to-5x.md](references/steps/4x-to-5x.md), [steps/5x-to-6x.md](references/steps/5x-to-6x.md) |
| 7.x (from 6.x) | [steps/4x-to-5x.md](references/steps/4x-to-5x.md), [steps/6x-to-7x.md](references/steps/6x-to-7x.md), [regression-classes](references/regression-classes.md) |

## Iron Laws (one line each)

1. Scan before writing: read every PHP file first.
2. Test behaviour, not implementation.
3. Match the Elgg version: correct base classes and session API.
4. Run everything in Docker; nothing executes on the host.
5. UI tests are mandatory (Playwright asserting UI and database state).
6. Tests first for migrations: `BaselineTest` + `MigrationRegressionTest` run (and `MigrationRegressionTest` is RED first) before any plugin edit.
