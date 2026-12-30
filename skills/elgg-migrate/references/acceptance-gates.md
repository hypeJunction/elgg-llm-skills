# Acceptance gates

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Acceptance Gates (strict — all must pass before closing)

These are safety gates, not workflow steps. Order doesn't matter; passing does.
A migration that skips a gate is incomplete regardless of how much work went
into it. Each gate exists because skipping it has burned us before — the "why"
is the load-bearing part.

| Gate | Why it exists |
|------|--------------|
| Pre-migration tests pass on CURRENT version | Without a baseline, you cannot tell whether the migration broke behavior or whether the behavior was already broken. **Enforced** — `bin/migrate.php` refuses to apply transforms (exit 7) until a test suite + passing baseline record exist; see "Tests-first (mandatory gate)". |
| Migration branch named `migrate/elgg-{TARGET}.x` | Consistent naming is how the fleet workflow finds prior migration work |
| Automated rules applied with `--verify --security` | These flags catch future-version API leakage and critical security regressions — the two most common silent failures |
| LLM-guided manual fixes applied | Rules can't handle every case; the LLM report lists what needs hand attention |
| PHP syntax check clean | A file that doesn't parse will fail in production, not in tests |
| PostMigrationVerifier passes (exit code ≠ 3) | Catches Iron Law 7 violations — version knowledge leakage |
| SecuritySweep passes (exit code ≠ 4) | Legacy code carries security debt across version boundaries; this is the cheapest point to catch it |
| PerformanceGate passes (exit code ≠ 8) | A plugin that adds an index/table/column changes query plans; the `--benchmark` gate refuses a schema change that ships no deterministic before/after measurement. Only applies when the plugin actually ships schema DDL |
| Pre-migration tests adapted and passing on TARGET version | The regression safety net only works if it's *run* against the new code |
| Plugin activates in Docker | Activation is the first real integration test — catches serialization, DI, and missing-dep issues |
| Site renders (homepage AND login, >1000 bytes) | Activation-without-render means a hook crashed on page load; both pages are needed because the login flow has its own code path |
| Frontend residue gate clean (`bin/scan-frontend-residue.sh`) | The render gate only proves the page returns *bytes* — a plugin can still ship 2.x client JS (AMD `require()`/`define`, global jQuery, Foundation, `elgg_require_js`) that never runs on Elgg 7, **and** CSS-view overrides orphaned by the Elgg-7 `css/` → `name.css` relocation (`css/elements/X` → `elements/X.css`; flagged `[css-view-orphaned]`) that never load — either way the UI renders **unstyled/wrong while pages stay >1000 bytes** (exactly how a theme can ship a broken layout past every server-side check). See rules `025`/`026`. Wired into `elgg-migrate-verify` as `[frontend]`. HTTP 200 ≠ visually correct — also open the plugin in a browser and diff against the pre-migration render. |
| PHP_CodeSniffer passes for target version | Style regressions accumulate and make future migrations harder |
| ARCHITECTURE.md generated | The knowledge of what the plugin *is* at this version is the second-most valuable migration output after the code itself |
| CHANGELOG.md updated | Downstream consumers need to know what changed |
| `Elgg\Upgrade\Batch` script added if data migration is needed | Schema/data changes without an upgrade script mean the plugin works on fresh installs but breaks on real sites with existing data |
| `Seed` subclass present (or absence documented in ARCHITECTURE.md) | Plugins that own entity types/subtypes/relationships must seed them; tests reuse the same helpers, and a fleet without seeders has empty listings in dev/QA |
| Commit message format: `migrate({TARGET}.x): <summary>` | Consistent prefixes make `git log --grep` usable across the fleet |
| Issue closed with `--reason` | Future-you reading the beads history needs the "what changed" summary |
| `verify-plugin-branches.py` passes on the branch | Catches composer/PHP version drift, missing Docker infra, missing tests, README version mismatch, and branch linearity in one command. Run: `python3 <skill-root>/../../bin/verify-plugin-branches.py <plugin-dir>` |

When dispatching migration to a subagent, the prompt MUST include these gates
and the subagent MUST report PASS/FAIL/SKIP-WITH-REASON on each. A migration
commit without a gate report is incomplete — redo the work.

**Skill invocation order**:
1. `elgg-test-writer` skill — write pre-migration tests (gate 1)
2. `elgg-migrate` skill — execute migration (gates 2-15)
3. `bd close` — only after ALL gates pass

**Subagent contract**: When dispatching migration to a subagent, the prompt MUST include the full gate checklist above and the subagent MUST report on each gate explicitly (PASS/FAIL/SKIP-WITH-REASON). A migration commit without a gates report is INCOMPLETE and the work must be redone.

**Tools that enforce gates**:
- Gate 6: `php bin/migrate.php ... --verify` (PostMigrationVerifier)
- Gate 7: `php bin/migrate.php ... --security` (SecuritySweep)
- Gates 5, 9, 10, 8 (tests): `$SKILL_INFRA/../bin/elgg-migrate-verify <plugin-dir> [--phpunit]`

The `elgg-migrate-verify` script runs all Docker-based checks in one command
and outputs a structured PASS/FAIL report:

```bash
# After `docker compose -f docker/docker-compose.yml up -d` in the plugin dir:
~/.claude/skills/elgg-migrate/bin/elgg-migrate-verify /path/to/plugin
~/.claude/skills/elgg-migrate/bin/elgg-migrate-verify /path/to/plugin --phpunit
```

Gates covered: PHP syntax (excl. vendor/tests), homepage render (>1000 bytes),
login render (>1000 bytes), PHP Fatal/Error count in Apache log, PHPUnit suite.
`elgg-migrate-verify` also runs a **route battery** (members/groups/activity/
each content type/search) and fails on any 5xx — homepage+login alone never
exercise the listing/directory/search code paths where latent migration fatals
hide. Override the list with `ELGG_VERIFY_ROUTES`.

### Exhaustive route coverage (deepest completeness check)

`bin/verify-route-coverage.sh` is the most thorough render gate: it enumerates
**every** registered GET route from the live container's route collection,
fills parameterized routes (`{guid}`, `{username}`, `{segments}`) with REAL
values pulled from the DB, crawls them all anonymously (and authenticated with
`--user/--pass`), and FAILs on any 5xx or any new `PHP Fatal`/`Call to undefined
function` in the log. Path-agnostic — point it at any stack:

```bash
ELGG_CONTAINER=<your-elgg-container> bin/verify-route-coverage.sh \
  [--base http://localhost] [--user <admin> --pass <pw>]
```

Run it at the end of **every** version step and diff the green-route set against
the previous version. A route that worked on N-1 and 5xxes on N is a regression.
This is the gate that catches the bugs activation + homepage render cannot —
there is no static substitute for actually rendering every page.

---
