---
name: elgg-migrate
description: >
  Use when migrating Elgg CMS plugins between major versions (2.x→3.x, 3.x→4.x, etc.),
  upgrading plugin APIs, or modernizing legacy Elgg code. Triggers on "migrate elgg",
  "upgrade plugin", "elgg breaking changes".
---

# elgg-migrate

Migrate Elgg plugins one major version at a time (2.x to 3.x to ... 7.x) using automated AST rules plus LLM-guided fixes, verified in Docker. Use for plugin migrations, API upgrades and legacy-code modernisation.

**Linear knowledge rule (iron rule):** migrating N to N+1 means read ONLY version material for N and N+1. Never open a `steps/` file for a later step. Detail lives in `references/`; this file is only the router.

## Workflow (each step links to its detail)

0. Discover plugins, set `PLUGINS_SOURCE` / state dir: [discovery](references/discovery.md)
1. Read the mandatory docs list (N and N+1 sections only): [required-reading](references/required-reading.md)
2. Pre-flight (existing migration? version state, Dependabot baseline, branch linearity, style baseline): [workflow](references/workflow.md), [phase-1-preflight](references/phase-1-preflight.md), [dependabot](references/dependabot-alerts.md)
3. Tests BEFORE code, incl. route-render golden master: [tests-first](references/tests-first.md), [phase-1.8](references/phase-1.8-pre-migration-tests.md)
4. Migrate ONE version step on branch `migrate/elgg-{TARGET}.x` (composer, AST rules, LLM fixes, activation, tests, security, style): [phase-2-migrate](references/phase-2-migrate.md), [seeder](references/seeder.md)
5. Verify in Docker, per-plugin isolation: [docker-verification](references/docker-verification.md), [working-safely](references/working-safely.md)
6. Pass every acceptance gate and report each gate PASS/FAIL/SKIP-WITH-REASON: [acceptance-gates](references/acceptance-gates.md)
7. Finalize: docs, ARCHITECTURE.md, README: [phase-3-finalize](references/phase-3-finalize.md), [plugin-docs-standard](references/plugin-docs-standard.md)
8. Bug found later? Fix at origin version and forward-port: [retrospective-bug-fixing](references/retrospective-bug-fixing.md)

CLI flags and exit codes: [cli-reference](references/cli-reference.md). Composer constraints overview: [composer-requirements](references/composer-requirements.md). Index of all other reference docs: [reference-index](references/reference-index.md). Full text of the laws below: [iron-laws](references/iron-laws.md).

## To migrate N to N+1 read exactly these files

Always: workflow files above plus the step file. Shared docs (`version-api-boundaries.md`, `breaking-changes.md`, `coding-standards.md`, `version-matrix.md`, `plugin-architecture-by-version.md`): only the N and N+1 sections.

| Step | Step file | Extra |
|------|-----------|-------|
| 2.x to 3.x | [steps/2x-to-3x.md](references/steps/2x-to-3x.md) | [testing/elgg3-testing.md](references/testing/elgg3-testing.md) |
| 3.x to 4.x | [steps/3x-to-4x.md](references/steps/3x-to-4x.md) | |
| 4.x to 5.x | [steps/4x-to-5x.md](references/steps/4x-to-5x.md) | |
| 5.x to 6.x | [steps/5x-to-6x.md](references/steps/5x-to-6x.md) | |
| 6.x to 7.x | [steps/6x-to-7x.md](references/steps/6x-to-7x.md) | [elgg7-verification-and-gotchas.md](references/elgg7-verification-and-gotchas.md), [minor-notes-7.1-7.2.md](references/minor-notes-7.1-7.2.md) |

## Iron Laws (one line each; full text in iron-laws.md)

1. Never skip a major version.
2. Never migrate without a branch named for the TARGET: `migrate/elgg-{TARGET}.x`.
3. Verify in Docker: plugin activates and site renders before proceeding.
4. Tests (incl. route-render golden master) pass on the CURRENT version before any rule runs.
5. No closures in `elgg-plugin.php` (4.x+); use class callbacks or Bootstrap.
6. Plugin directory name must equal the lowercase composer `name` (4.x+).
7. Use only N+1 APIs; no N+2 leakage. Run `--verify` after every migration.
8. Run `--security` after every migration; fix critical findings before committing.
9. Document the plugin architecture after each step.
10. Follow Elgg coding style for the target version (phpcs).
11. Composer constraints per the version table are non-negotiable.
12. Every migrate branch carries Docker infra copied from the skill templates.
13. Each branch is based on the previous one (linear chain).
14. Fix bugs at their origin version, then forward-port up the chain.
