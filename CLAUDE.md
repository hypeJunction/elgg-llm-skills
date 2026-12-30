# Project instructions for AI agents

This repo holds the Elgg migration skills. Each `skills/<name>/SKILL.md` is a short
router: read it, then read only the reference files it names for the step you are on
(when migrating N to N+1, only the material for N and N+1).

A rule, breaking change or detector you add must come from Elgg's own source or
changelog, checked in a container of that version, and must ship with a test that
fails without it. Unverified claims in the references have cost real work.

Issue tracking with `bd` (beads) and the OpenWolf logs are retired; ignore older
instructions that mention them. Do not push; the owner's harness session does.

## Build & Test

The PHP migration engine lives in `skills/elgg-migrate/`. Each skill is self-contained.

```bash
# Install engine dependencies
composer install --working-dir=skills/elgg-migrate

# Run unit tests for the migration engine
(cd skills/elgg-migrate && vendor/bin/phpunit)

# Validate generated Docker infra still builds + installs Elgg cleanly
./bin/validate-elgg-infra.sh

# Regenerate per-version Docker infra from canonical templates
./bin/gen-elgg-infra.sh            # safe — skips existing dirs
./bin/gen-elgg-infra.sh --force    # overwrite
```

The CLI entry point is `php skills/elgg-migrate/bin/migrate.php <manifest> <plugin> [flags]`. See `README.md` for the full flag/exit-code reference.

## Architecture Overview

The repo ships as a set of **self-contained skills** plus shared shell scripts. Skills can be vendored independently.

- `skills/elgg-migrate/` — PHP migration engine (the workhorse). Owns `bin/migrate.php`, the `RuleRunner`, all five safety gates (`VersionGuard`, `PostMigrationVerifier`, `SecuritySweep`, `DependencyAudit`, Docker verification), the rule manifests under `rules/{2x-to-3x..6x-to-7x}/`, and reference docs under `references/`.
- `skills/elgg-site-upgrade/` — orchestrates whole-site upgrades; ships a beads formula in `formulas/`.
- `skills/elgg-test-writer/` — scaffolds PHPUnit coverage for migrated plugins; ships templates and a beads formula.
- `skills/elgg-js-test-writer/` — scaffolds Vitest/Playwright coverage for plugin JS. JavaScript-only: `SKILL.md` alone, no PHP engine, no `infra/`. It delegates its Playwright docker stack to `elgg-test-writer/bin/scaffold-docker.sh`.
- `bin/` (top-level) — `discover-plugins.sh`, `gen-elgg-infra.sh`, `validate-elgg-infra.sh`. The infra generator mirrors canonical Docker stacks from `skills/elgg-migrate/infra/elgg{2..7}/` plus the AST engine (`src/`, `rules/`, `tests/`, `references/`, and the exec'd `bin/*.sh`) into the two PHP sibling skills. `validate-elgg-infra.sh` fails if any mirror has drifted — always re-run the generator after touching the canonical engine, and commit the sibling deltas.

Migration model: rules are **either** automated (AST transform via nikic/php-parser, implemented under `src/Rules/V{From}ToV{To}/`) **or** LLM-guided (markdown instructions in the manifest entry, applied by an AI agent or developer). One major version at a time — the version guard rejects skipping.

## Conventions & Patterns

- **One plugin, one major version per session.** Never sweep changes across plugins. The version guard enforces single-step migrations.
- **Skills are path-agnostic and self-contained.** Committed infra reads paths from env vars / XDG config, never absolute `/home/...` paths. Use `bin/discover-plugins.sh` to resolve plugin sources.
- **Plugin-level data migrations ship as `Elgg\Upgrade\Batch` scripts** inside the migrated plugin. Never polyfill removed core functions — refactor call sites.
- **Docker bind-mount safety:** never `rm -rf /var/www/html/mod/*` inside an Elgg container — those are bind-mounted to host plugin dirs.
- Lowercase plugin IDs at every `elgg_get_plugin_setting` / `elgg_get_plugin_from_id` callsite (4.x silently returns false on camelCase).
