# Required reading

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Required Reading

Before starting any migration, the agent MUST consult the relevant docs in `references/`:

| Doc | When to read |
|-----|--------------|
| `references/version-api-boundaries.md` | Before applying any rules — confirms which APIs are valid for the target version |
| `references/plugin-architecture-by-version.md` | During setup and when writing ARCHITECTURE.md — defines target structure |
| `references/coding-standards.md` | Before running rules (baseline) and before committing (verify) — version-specific style rules |
| `references/security-review-checklist.md` | After running `--security` — interpret findings |
| `references/dependabot-alerts.md` | During Phase 1 pre-flight when the plugin is hosted on GitHub — query, triage, and record the alert baseline before migrating |
| `references/llm-security-review.md` | During the LLM security review step — second-stage workflow |
| `references/post-migration-documentation.md` | When writing ARCHITECTURE.md — template |
| `references/git-hygiene.md` | Before every commit — what belongs (and doesn't) in plugin and site repos |
| `references/migration-lessons.md` | **Once before any multi-version migration** — the synthesis of past failures: why "renders 200" ≠ done, the bug taxonomy (each class → signature → fix → gate), fix-at-origin/forward-port, and the real definition of done |
| `references/migration-failure-catalog.md` | **The source of truth for `--verify`** — every failure CLASS this project has hit, per version step, reduced to a static detection signature + fix + test-to-write + `gate:` status (YES = caught by `--verify`; rule = an AST transform; NO = no static gate yet). Consult it to interpret a `--verify` finding and to know which classes are NOT yet auto-caught (still need a manual/render check) |
| `references/upgrade-batch-contract.md` | **Before writing or debugging any `Elgg\Upgrade\Batch`** — the termination contract (`needsIncrementOffset()` / `countItems()` / `markComplete()`), why a batch that loops or reports a failure stalls EVERY upgrade behind it, and why `elgg-cli upgrade` silently skips the async batches (`upgrade all -n -f`). Orphaned upgrades cost bodyology 85 pages and every discussion reply. |

**Linear knowledge rule**: When migrating from version N to N+1, only read the sections of these docs relevant to N and N+1. Do NOT read sections about versions beyond N+1 — that knowledge will leak into your migration and cause version drift.
