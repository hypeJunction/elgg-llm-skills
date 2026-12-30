# Phase 1.8 - pre-migration tests

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### Phase 1.8: Pre-migration tests (strict gate)

Before touching any migration code, the plugin must have passing tests
against its current version. This is a strict gate — the reason is simple: if
you don't have a baseline of working behavior, you can't tell whether the
migration broke anything. Tests are the only way the skill's other gates stop
being theater.

The only exception is plugins with zero PHP logic (pure views/CSS/JS). Those
are safe to cover with a fleet-wide smoke test in Phase 4 of `elgg-plugin-fleet`
— document the exception in the commit message.

**Check for existing tests first.** If `tests/phpunit.xml` already exists, you
may not need to write anything. Read what's there and assess coverage against
the rubric below; add what's missing rather than starting over.

**When you need to write tests**, use the `elgg-test-writer` skill (or pour
the `plugin-test-scaffold` formula: `bd mol pour plugin-test-scaffold`). The
coverage target is behavior, not lines — a migration can pass a high
line-coverage suite and still break the plugin's user-visible behavior. Aim
for:

*Backend (PHPUnit):* entity class mapping resolves correctly for each
registered subtype, CRUD works per subtype, each action validates input and
enforces permissions, hook/event handlers execute without errors, key views
render, owner-vs-non-owner permissions. The principle: every behavior that
would be visibly broken by a regression should have at least one test that
fails when it breaks.

*Frontend (Playwright):* every user-facing feature has at least one test that
exercises the full flow end-to-end — form fill + submit + assert DB state,
listings + pagination, modals/widgets appearing on trigger, AJAX round-trips
that verify both UI and DB, admin pages rendering. See `elgg-test-writer` for
templates.

**Commit tests on the CURRENT branch** (not the migration branch) so they
exist as a baseline in git history: `git commit -m "test: add pre-migration
test suite (PHPUnit + Playwright)"`.

**Run against the CURRENT Elgg Docker environment** — copying into the
container with `docker cp`, then `vendor/bin/phpunit` and `npx playwright
test` via the `node` profile. Everything must pass. If tests fail against
working code, they represent real bugs in the current plugin that would be
masked or carried forward by migration — fix them first.

**Record the baseline.** After migration (Phase 2), the same test count must
still pass (adapted for the new API if needed). Save the passing counts
somewhere you'll find them later; `bd remember` is fine.

**Beads wiring** (when using fleet tracking): the pre-migration test issue
must block the first migration step, and each version step must block the
next. A 4→5 migration issue without a dependency on the 3→4 migration for the
same plugin is a broken graph.
