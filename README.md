# elgg-migrate

Automated migration toolkit for upgrading Elgg CMS plugins across major versions (2.x through 7.x).

## What It Does

- **AST-based automated rules** that transform PHP code for breaking API changes
- **LLM-guided migration instructions** for changes that require human/AI judgment
- **Version guard** that detects plugin version and prevents wrong-manifest application
- **Post-migration verification** that catches future-version API leakage (e.g., 5.x APIs in 4.x code)
- **Security sweep** for SQL injection, XSS, command injection, and other common issues
- **Dependency audit** via `composer audit` for CVE-rated vulnerabilities in third-party packages
- **Docker verification environments** for testing plugin activation and site rendering
- **Skills for AI agents** (Claude Code, etc.) with full migration workflows
- **Structured formulas** for tracking multi-plugin, multi-version migrations

## Repository Layout

This repo ships as a set of self-contained **skills** plus a few shared shell scripts. Each skill has its own `bin/`, `src/`, `rules/`, `tests/`, `references/`, and Docker `infra/` so it can be vendored or distributed independently.

The one exception is `elgg-js-test-writer`, which is JS-only and ships no `infra/`: it runs Vitest against plugin JS directly, and delegates its Playwright stack to the per-plugin docker scaffold created by `elgg-test-writer`.

```
elgg-migrate/
  bin/                              # Shared scripts
    discover-plugins.sh             # Resolve plugin sources from env/XDG config
    gen-elgg-infra.sh               # Generate per-version Docker infra from templates
    validate-elgg-infra.sh          # Verify generated stacks build and Elgg installs
    fix-branch-linearity.sh         # Cherry-pick critical 6.x fixes onto 7.x for one plugin
    apply-fleet-fixes.py            # Automated fleet-wide branch repair
    post-fix-corrections.py         # Undo over-corrections, sync main→7.x across fleet
    run-fleet-verification.sh       # Scan fleet for linearity, missing branches, test gaps
    verify-plugin-branches.py       # Per-plugin branch health check (linearity, tags, tests)
    tag-fleet-releases.py           # Tag migrate/elgg-N.x tips with N.0.0, update READMEs
  skills/
    elgg-migrate/                   # PHP migration engine (the workhorse)
      bin/migrate.php               # CLI entry point
      rules/{2x-to-3x,…,6x-to-7x}/manifest.json
      src/                          # RuleRunner, VersionGuard, PostMigrationVerifier, SecuritySweep, DependencyAudit
      references/                   # Breaking changes, version matrix, security checklist, etc.
      infra/elgg{2..7}/             # Docker stacks for verification
      tests/
    elgg-site-upgrade/              # Whole-site upgrade orchestration
      formulas/elgg-site-upgrade.formula.json
    elgg-test-writer/               # PHPUnit test scaffolding
      formulas/plugin-test-scaffold.formula.json
      templates/
    elgg-js-test-writer/            # JS (Vitest/Playwright) test scaffolding
  AGENTS.md / CLAUDE.md             # Agent instructions
```

## Safety Gates

Each migration step is protected by five gates:

1. **Version Guard** — `VersionGuard` detects the plugin's current version and rejects manifests that don't target it. Prevents version-skipping (e.g., applying 4x→5x rules to a 2.x plugin).
2. **Post-Migration Verifier** — `PostMigrationVerifier` scans the migrated code for APIs that belong to versions beyond the target. Catches the most common consistency failure: agents applying future-version patterns.
3. **Security Sweep** — `SecuritySweep` runs after migration to flag SQL injection, XSS, command injection, hardcoded credentials, weak crypto, and other security issues. Optionally invokes `semgrep` for taint analysis.
4. **Dependency Audit** — `DependencyAudit` runs `composer audit` against the plugin's `composer.lock` to find CVE-rated vulnerabilities in third-party dependencies. Walks up the directory tree to find a parent Elgg installation's lock file if the plugin doesn't have its own.
5. **Docker Verification** — Plugin must activate AND site must render in a real Elgg container before the migration is considered complete.

## Quick Start

```bash
# Clone and install the engine's deps
git clone <repo-url> && cd elgg-migrate
composer install --working-dir=skills/elgg-migrate

# Analyze a plugin (dry run) — version guard runs automatically
php skills/elgg-migrate/bin/migrate.php \
  skills/elgg-migrate/rules/3x-to-4x/manifest.json /path/to/my-plugin --dry-run

# Apply automated transformations with full verification + security sweep
php skills/elgg-migrate/bin/migrate.php \
  skills/elgg-migrate/rules/3x-to-4x/manifest.json /path/to/my-plugin --verify --security

# See LLM-guided fixes needed
php skills/elgg-migrate/bin/migrate.php \
  skills/elgg-migrate/rules/3x-to-4x/manifest.json /path/to/my-plugin --dry-run --report

# Verify-only mode (no file changes)
php skills/elgg-migrate/bin/migrate.php \
  skills/elgg-migrate/rules/3x-to-4x/manifest.json /path/to/my-plugin --dry-run --verify --security
```

### CLI Flags

| Flag | Purpose |
|------|---------|
| `--dry-run` | Analyze only, don't modify files |
| `--report` | Show LLM instructions for manual rules |
| `--verify` | Run post-migration version boundary check |
| `--security` | Run automated security sweep (pattern + optional semgrep) |
| `--audit` | Run `composer audit` for dependency CVEs |
| `--no-guard` | Skip version guard (not recommended) |

### Exit Codes

| Code | Meaning |
|------|---------|
| 0 | Success |
| 1 | Usage error |
| 2 | Version mismatch (plugin doesn't match manifest "from") |
| 3 | Post-migration verification failed (future-version APIs detected) |
| 4 | Security sweep found critical issues |
| 5 | Dependency audit found critical/high severity CVEs |

## Available Migration Rules

| Version Step | Auto Rules | LLM Rules | Total | Manifest |
|-------------|:---------:|:---------:|:---:|----------|
| 2.x → 3.x | 19 | 21 | 40 | `skills/elgg-migrate/rules/2x-to-3x/manifest.json` |
| 3.x → 4.x | 31 | 8  | 39 | `skills/elgg-migrate/rules/3x-to-4x/manifest.json` |
| 4.x → 5.x | 8  | 17 | 25 | `skills/elgg-migrate/rules/4x-to-5x/manifest.json` |
| 5.x → 6.x | 2  | 13 | 15 | `skills/elgg-migrate/rules/5x-to-6x/manifest.json` |
| 6.x → 7.x | 6  | 25 | 31 | `skills/elgg-migrate/rules/6x-to-7x/manifest.json` |

**Auto rules** run AST-based PHP code transformations (rename functions, rewrite signatures, etc.).
**LLM rules** provide detailed instructions for an AI agent or developer to apply manually.

## AI Agent Skills

This project ships skill definitions for AI coding agents (designed for Claude Code but adaptable):

| Skill | Purpose |
|-------|---------|
| `skills/elgg-migrate/` | Migrate a single plugin one major version at a time |
| `skills/elgg-site-upgrade/` | Upgrade an entire Elgg installation (core + all plugins) |
| `skills/elgg-test-writer/` | Generate PHPUnit test coverage for Elgg plugins |
| `skills/elgg-js-test-writer/` | Generate Vitest / Playwright test coverage for plugin JS |

Each PHP skill is self-contained: it bundles its own CLI, rules, references, and Docker infra, so it can be vendored into a downstream project independently. (`elgg-js-test-writer` is JavaScript-only — it ships `SKILL.md` alone and bundles no PHP engine and no Docker infra; see the note above.)

### Using Skills with Claude Code

The skills are automatically available when working in this repository with Claude Code:

```bash
# Migrate a plugin
claude "migrate ~/plugins/my-plugin from 3.x to 4.x"

# Plan a site upgrade
claude "upgrade my Elgg site from 3.x to 7.x"
```

## Docker Verification Environments

Each skill bundles a complete Docker stack per Elgg major version under `skills/<skill>/infra/elgg{2..7}/`. The canonical templates live in `skills/elgg-migrate/infra/`; `bin/gen-elgg-infra.sh` mirrors them into the sibling skills.

```bash
# Regenerate infra bundles + re-mirror the engine into the sibling skills.
# Existing canonical infra/elggN dirs are left alone; the sibling mirrors are
# always refreshed (rsync --delete), so this is NOT a no-op.
./bin/gen-elgg-infra.sh
./bin/gen-elgg-infra.sh --force    # also regenerate canonical infra/elggN dirs

# Verify the generated stacks build and Elgg installs cleanly.
# Also fails if any sibling's mirrored engine has drifted from the canonical one.
./bin/validate-elgg-infra.sh
./bin/validate-elgg-infra.sh --templates-only   # static gates only, no docker
```

## Fleet Management

When upgrading a large plugin portfolio, `bin/` provides scripts for operating across many repos at once.

```bash
# Scan the fleet for branch health (linearity, missing branches, tag coverage, test gaps)
./bin/run-fleet-verification.sh

# Forward-port critical 6.x bug fixes onto 7.x for a single plugin (non-destructive cherry-pick)
./bin/fix-branch-linearity.sh --yes --push ~/plugins/my-plugin

# Tag each migrate/elgg-N.x branch tip with N.0.0, update README compat tables, bump composer.json
python3 bin/tag-fleet-releases.py
```

Plugins are discovered via `bin/discover-plugins.sh`, which reads paths from env vars / XDG config — no hardcoded local paths are needed in the scripts.

### Environment variables

One canonical name per concept. The older names are still accepted so existing setups keep working, but new scripts should use the canonical one.

| Concept | Canonical | Accepted aliases | Default |
|---|---|---|---|
| Plugin source workspace | `ELGG_MIGRATE_PLUGINS` | `ELGG_PLUGINS_DIR`, `PLUGINS_DIR` | `~/.config/elgg-migrate/config.json` → `plugins_source` |
| Running Elgg container | `ELGG_APP_CONTAINER` | `ELGG_CONTAINER`, `ROUTE_CHECK_CONTAINER` | `elgg` (crawl/baseline scripts), `elgg7-elgg-1` (`run-plugin-tests.sh`) |
| DB table prefix | `ELGG_DB_PREFIX` | — | `elgg_` |

## Task Tracking with Beads

For structured migration of many plugins, we recommend [beads](https://github.com/beads-dev/beads) (`bd`) for issue tracking. Beads provides local-first issue management that integrates well with AI agent workflows.

### Setup

```bash
# Install beads (see https://github.com/beads-dev/beads)
bd init

# Install the migration formulas (each lives next to the skill that owns it)
cp skills/elgg-site-upgrade/formulas/*.json   .beads/formulas/
cp skills/elgg-test-writer/formulas/*.json    .beads/formulas/
```

### Available Formulas

Pre-built workflow templates:

| Formula | Location | Purpose |
|---------|----------|---------|
| `elgg-site-upgrade.formula.json`     | `skills/elgg-site-upgrade/formulas/` | Full site upgrade with assessment, migration, verification gates |
| `plugin-test-scaffold.formula.json`  | `skills/elgg-test-writer/formulas/`  | Generate test infrastructure for a migrated plugin |

```bash
# Pour a formula to create structured issues
bd mol pour elgg-site-upgrade \
  --var project=/path/to/site \
  --var from=3.x --var to=4.x --var port=8480

# Track progress
bd ready        # Find available work
bd stats        # Project health overview
```

### Without Beads

The skills and rules work perfectly without beads. Use whatever task tracking you prefer — the migration rules and skill instructions are self-contained markdown and JSON files.

## Reference Documentation

All migration reference docs live under `skills/elgg-migrate/references/`:

| Document | Content |
|----------|---------|
| `version-api-boundaries.md` | Which APIs belong to which Elgg version (enforced by `--verify`) |
| `version-matrix.md` | PHP, MySQL, PHPUnit requirements per Elgg version |
| `breaking-changes.md` + `breaking-changes/` | Breaking changes overview and per-step detail |
| `plugin-architecture-by-version.md` | Ideal directory structure and file conventions per version |
| `coding-standards.md` | Elgg coding standards by version (PSR-12 + Elgg extensions) |
| `security-review-checklist.md` | Security checks performed by `--security` |
| `llm-security-review.md` | Two-stage security workflow (automated + LLM deep review) |
| `dependency-audit.md` / `dependabot-alerts.md` | Dependency CVE workflow |
| `post-migration-documentation.md` | How to document a plugin after migration (ARCHITECTURE.md) |
| `agent-failure-modes.md` / `common-mistakes.md` | Pitfalls observed in real migrations |
| `git-hygiene.md` | Branching and commit conventions for migration work |
| `testing/` and `ci/` | E2E, unit testing, and CI integration guides |

## Knowing when Elgg has moved on

`versions.json` records the latest release of each supported Elgg line and the date it was checked. `bin/check-elgg-releases.sh` queries the `Elgg/Elgg` tags (via `gh api`, falling back to the public GitHub API with `curl`), compares them and prints newer releases per line. Exit codes: `0` up to date (a new patch only prints a note), `1` a new minor or major exists that `versions.json` does not record, `2` GitHub could not be queried. The weekly workflow `.github/workflows/elgg-release-check.yml` runs it; a red run means the skills need a review (add notes like `skills/elgg-migrate/references/minor-notes-7.1-7.2.md`, then update `versions.json`).

## Contributing

### Adding a New Rule

1. Add the rule entry to the appropriate `skills/elgg-migrate/rules/{from}-to-{to}/manifest.json`
2. For automated rules: implement in `skills/elgg-migrate/src/Rules/V{From}ToV{To}/YourRule.php`
3. For LLM rules: write detailed `llm_instructions` in the manifest entry
4. Add tests in `skills/elgg-migrate/tests/`

### Documenting Learnings

When migrating plugins and encountering surprises:

- Add common mistakes to `skills/elgg-migrate/references/common-mistakes.md`
- Add new breaking changes to `skills/elgg-migrate/references/breaking-changes.md` (and the per-step files under `breaking-changes/`)
- Improve LLM instructions in the relevant `manifest.json` rule

## License

MIT
