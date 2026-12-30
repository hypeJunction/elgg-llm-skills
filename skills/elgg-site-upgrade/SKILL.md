---
name: elgg-site-upgrade
description: >
  Use when upgrading an entire Elgg installation (core + all plugins) between
  major versions, or running a production upgrade with backup and rollback.
---

# elgg-site-upgrade

Upgrade an entire Elgg installation (site, DB, plugins) one major version at a time, in two parts: PREPARE (dev, fully tested branches) and EXECUTE (production, strict checklist). Usage: `/elgg-site-upgrade <project-path> [--from=2.x] [--to=7.x] [--mode=prepare|execute]`. Plugin-level work is done with the `elgg-migrate` skill.

**Linear knowledge rule:** for tier N to N+1 read only that tier's step file and the N / N+1 parts of shared docs.

## Workflow (each step links to its detail)

Part A: PREPARE
1. Assess the site, plugin inventory, and newer plugin releases: [assess](references/assess.md)
2. Staging preview with real (anonymized) data, isolated: [staging-preview](references/staging-preview.md), [anonymize-elgg2x.sql](references/anonymize-elgg2x.sql)
3. Set up workspace and migration branches (composer VCS repos preferred): [workspace-setup](references/workspace-setup.md), [composer-vcs-dependencies](references/composer-vcs-dependencies.md)
4. Test baseline, then migrate plugins one version step: [workflow](references/workflow.md)
5. Composer lock consistency per branch: [composer-consistency](references/composer-consistency.md)
6. Verify in Docker for the target version (route golden master, parity gates): [docker-verification](references/docker-verification.md)
7. Compatibility gotchas, dependency hardening, final verification: [compat-gotchas](references/compat-gotchas.md), [dependency-hardening](references/dependency-hardening.md), [final-verification](references/final-verification.md)
8. Run the Elgg data upgrades Elgg may have deleted: [deleted-upgrades](references/deleted-upgrades.md)

Part B: EXECUTE (production)
9. Pre-flight, backup, maintenance mode, upgrade, verify, rollback: [production-execution](references/production-execution.md), [cutover-runbook](references/cutover-runbook.md)

Layout of the skill: [skill-layout](references/skill-layout.md). Full text of the laws: [iron-laws](references/iron-laws.md). Large cross-version notes: [REFERENCE.md](references/REFERENCE.md). Also read from `elgg-migrate`: Cost of failure, When to stop and escalate, Agent failure modes, Recovery playbook.

## To upgrade tier N to N+1 read exactly these files

| Tier | Step file |
|------|-----------|
| 2.x to 3.x | [steps/2x-to-3x.md](references/steps/2x-to-3x.md) |
| 3.x to 4.x | [steps/3x-to-4x.md](references/steps/3x-to-4x.md) |
| 4.x to 5.x | [steps/4x-to-5x.md](references/steps/4x-to-5x.md) |
| 5.x to 6.x | [steps/5x-to-6x.md](references/steps/5x-to-6x.md) |
| 6.x to 7.x | [steps/6x-to-7x.md](references/steps/6x-to-7x.md) |

## Iron Laws (one line each; full text in iron-laws.md)

1. One major version at a time.
2. Latest minor of the current major before jumping major.
3. Data upgrades must actually run: `elgg-cli upgrade all -n -f` at every tier; assert zero pending `elgg_upgrade` entities.
4. Tag migration branches; no floating `dev-` refs in `composer.json`.
5. Prepare completely (Part A) before touching production (Part B).
