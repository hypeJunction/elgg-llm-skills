# Phase 0.5 - tests-first suite and cycle

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 0.5: Scaffold the tests-first suite (BEFORE any plugin code change)

After the docker stack is in place but **before** writing any custom tests —
and, for a migration, **before touching a single line of plugin code** —
generate the deterministic suite:

```bash
$SKILL/bin/scaffold-smoke-tests.sh
# or, from outside the plugin dir:
$SKILL/bin/scaffold-smoke-tests.sh --plugin-dir=/abs/path/to/plugin
# pin the migration target if composer.json is ambiguous (default = current major + 1):
$SKILL/bin/scaffold-smoke-tests.sh --target-version=elgg7
```

The script statically parses `elgg-plugin.php` (no Elgg bootstrap needed),
infers the **current** major from the `elgg/elgg` composer constraint and the
**target** major (current + 1, or `--target-version`), and writes up to five files:

| File | Boot? | Role in the RED→GREEN cycle |
|------|-------|-----------------------------|
| `tests/phpunit/unit/MigrationRegressionTest.php` | no (static scan) | **RED before migration, GREEN after.** Asserts every statically-detectable failure class for the **target** major is absent. |
| `tests/phpunit/integration/BaselineTest.php` | yes (current stack) | **GREEN before AND after.** Captures the observable behavior the migration must preserve. |
| `tests/phpunit/unit/RegressionTest.php` | no (static scan) | Standing 7.x fatal guard (signature-incompat, null-title, add_translation, removed instance method, orphaned css). |
| `tests/phpunit/integration/SmokeTest.php` | yes (target stack) | Post-migration proof: registered, activates, actions registered, entity classes bind. |
| `tests/phpunit/integration/PerformanceRegressionTest.php` | yes (target stack) | **Query-cost gate** (only when the plugin owns entities). Measures `Handler_read_next` for each of the plugin's entity shapes (delta method — no elevated DB privilege) and fails if it drifts >25% over a committed `tests/.perf-baseline.json`. First run records the baseline (skips + writes `.observed`); commit it to arm the gate. The per-plugin companion to the elgg-benchmark skill and `migrate.php --benchmark`. |

### The tests-first cycle (mandatory for migrations)

1. **Scaffold** the suite on the un-migrated plugin (above).
2. **Prove RED.** Run `MigrationRegressionTest` on the un-migrated source — it
   MUST fail (the target major's removed symbols, forbidden `start.php`,
   camelCase plugin-id callsites, wrong Seed/Batch shape, orphaned css, etc.
   are all still present). It runs **without** the docker stack:
   ```bash
   vendor/bin/phpunit tests/phpunit/unit/MigrationRegressionTest.php   # expect FAILURES
   ```
   If it is already GREEN, either the plugin is already migrated or the target
   was mis-detected — do not proceed until you have seen it RED.
3. **Capture the baseline.** Boot the **current-version** docker stack and run
   `BaselineTest` — it MUST be GREEN. This is the behavior net.
   ```bash
   docker compose -f docker/docker-compose.yml run --rm elgg \
     vendor/bin/phpunit tests/phpunit/integration/BaselineTest.php     # expect OK
   ```
4. **Migrate** the plugin (via the `elgg-migrate` skill — one major at a time).
5. **Prove GREEN.** Re-run `MigrationRegressionTest` (now GREEN — every failure
   class fixed) and re-run `BaselineTest` on the **target-version** stack (still
   GREEN — nothing that worked broke). Then run `SmokeTest` on the target stack.

`MigrationRegressionTest` is a **static source scan** on purpose: most catalog
classes fatal at class-load or page-render on the target version, so a booted
test crashes before it can assert — the signature has to be caught in the
source. It is parameterized by the target major (`const TARGET_MAJOR`) and
version-gates each check, so the same template guards a 3.x→4.x or a 6.x→7.x
step. Its embedded maps mirror the engine-side detectors — keep them in
lock-step:

These ship inside this skill (mirrored from `elgg-migrate`, the canonical source,
by `bin/gen-elgg-infra.sh`), so paths are skill-local and a standalone vendoring
of `elgg-test-writer` resolves them:

- `references/removed-functions.json` (removed symbols)
- `references/changed-class-contracts.json` (interface⇄class)
- `references/migration-failure-catalog.md` (the full class list)
- `bin/scan-frontend-residue.sh` (`CORE_SIG`)

Failure classes it asserts absent (target-gated): removed core functions +
constants + `ElggFile::detectMimeType`; changed class contracts (`Hook`,
`Batch`, `ServiceFacade`, `NotificationEvent`); forbidden `start.php` /
`activate.php` / `deactivate.php` (and `start.php` **required** at 3.x);
camelCase plugin-id callsites; hook/event confusion in `elgg-plugin.php`; Seed
subclass missing `getType()`/`getCountOptions()`; `implements Batch`;
`add_translation()`; unsafe `unserialize()`; `route:rewrite` registered at
init; `::class`/`::CONST` in the entities block; incompatible core-method
overrides; menu `->add()` on 7.x; orphaned `css/elements/*` overrides.

See `references/regression-classes.md` for the standing 7.x guard's
bug-class→assertion map and how to extend `CORE_SIG` when a new major retypes a
core method.

The whole suite is **deterministic** — no LLM judgment, no plugin code
execution in the static scans. The LLM-driven phases below add richer
per-feature coverage (action 200/403 paths, route reachability, view rendering,
UI flows) on top of these files.

The post-migration verifier in `src/PostMigrationVerifier.php` (bundled with this
skill) emits a warning for plugins missing this scaffold.

---
