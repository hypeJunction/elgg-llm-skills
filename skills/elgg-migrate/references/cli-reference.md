# CLI flags and exit codes

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Quick Reference

| Step | Command |
|------|---------|
| Analyze | `docker compose run --rm migrate bin/migrate.php rules/{from}-to-{to}/manifest.json /plugins/<plugin> --dry-run` |
| Apply + all gates | `docker compose run --rm migrate bin/migrate.php rules/{from}-to-{to}/manifest.json /plugins/<plugin> --apply --verify --security --audit` |
| LLM report | `docker compose run --rm migrate bin/migrate.php rules/{from}-to-{to}/manifest.json /plugins/<plugin> --dry-run --report` |
| Verify only | `docker compose run --rm migrate bin/migrate.php rules/{from}-to-{to}/manifest.json /plugins/<plugin> --dry-run --verify --security --audit` |

### CLI Flags

| Flag | Purpose |
|------|---------|
| `--dry-run` | Analyze only, don't modify files |
| `--apply` | Apply the automated transforms even when a read-only gate flag (`--verify`/`--security`/`--audit`) is present. A bare invocation applies by default; a gate flag alone does not. |
| `--check` | Run **only** the incomplete-migration check: scan for prior-version patterns left over by an earlier migration attempt. Exit **0** if clean, **6** if findings. Shape-based version detection cannot see these — a plugin whose files look like 4.x can still carry 3.x hook signatures. |
| `--strict-completeness` | After migrating, fail if any source-version patterns remain. Pair with `--verify`. |
| `--report` | Show LLM instructions for manual rules |
| `--verify` | Run the failure-catalog gate: version-boundary checks PLUS ~29 concrete FC-* failure-class detectors (removed functions/constants, changed class contracts, hook-signature leftovers, ESM/jQuery/i18n residue, DBAL param bugs, …) from `references/migration-failure-catalog.md`. Treat a non-empty report as your ready-made worklist, not a prompt to go hunting. **READ-ONLY**: it inspects and never rewrites the plugin. To migrate *and* verify in one run, add `--apply`. |
| `--security` | Run security sweep (SQL injection, XSS, command injection, etc.) |
| `--audit` | Run `composer audit` for dependency CVEs |
| `--benchmark` | Run the **performance gate**: if the plugin ships schema-changing DDL (a new index / table / column, in raw SQL or an `Elgg\Upgrade\Batch` schema-builder call) it must also ship committed **benchmark evidence** — a `benchmarks/` dir, a `*BENCHMARK*` file, or any report recording `Handler_read_next`. A schema change without evidence fails with exit **8**. Prove the change with the **elgg-benchmark** skill (deterministic `Handler_read_*` before/after) and commit the result. A plugin with no schema change passes trivially. **READ-ONLY** like the other gate flags; add `--apply` to migrate in the same run. |
| `--no-guard` | Skip version guard validation (not recommended) |
| `--require-tests` | **Default ON.** Tests-first gate — refuse to apply any transform unless the plugin ships a test suite (incl. `MigrationRegressionTest`) AND a passing baseline record exists. Exit **7** if missing. See "Tests-first (mandatory gate)" below. |
| `--no-tests` | Escape hatch — skip the tests-first gate. **Logged loudly** to stderr (and to `$ELGG_MIGRATE_STATE/tests-bypass.log` if a state dir is set). Unsafe: there is no RED→GREEN proof the migration preserved behavior. |
| `--baseline=<path>` | Explicit path to the baseline JSON record. Auto-discovered otherwise at `tests/.migration-baseline.json`, `.migration-baseline.json`, or `$ELGG_MIGRATE_BASELINE`. |

### Exit Codes

| Code | Meaning |
|------|---------|
| 0 | Success |
| 1 | Usage error |
| 2 | Version mismatch (plugin version doesn't match manifest "from") |
| 3 | Post-migration verification failed (future-version APIs OR a catalogued FC-* failure class detected) |
| 4 | Security sweep found critical issues |
| 5 | Dependency audit found critical/high CVEs |
| 6 | Incomplete-migration check (`--check`) or `--strict-completeness` found leftover prior-version patterns |
| 7 | **Tests-first gate failed** — no test suite / no `MigrationRegressionTest` / no passing baseline record. Migration refused before any file was touched. |
| 8 | **Performance gate failed** (`--benchmark`) — the plugin ships schema-changing DDL but no committed benchmark evidence. Prove the change with the elgg-benchmark skill and commit the result. |

---
