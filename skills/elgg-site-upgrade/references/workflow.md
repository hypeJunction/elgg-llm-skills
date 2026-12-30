# Part A workflow: prepare

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

# PART A: PREPARE (development workflow)

Part A is iterative and safe to break. It runs in a development environment
with Docker and a fresh database. The goal is to produce a tested migration
branch for each version step that can be applied to production with
confidence.

Think of Part A as three nested loops: an outer loop over version steps, a
middle loop over plugins within a step, and an inner loop of fix-and-retry
until the gates pass. The phases below describe the shape of that work, but
the order is a guide — a plugin you've already tested on a newer fork may
skip most of the inner loop, while a custom plugin with no upstream will
need the full treatment.

## Establish the test baseline

Boot Docker for the CURRENT version, then make sure there's a green test
suite before touching any migration code. This is the same gate as
the `elgg-migrate` pre-migration test gate, applied at project scope — without a baseline
you cannot tell whether the upgrade broke anything.

For each plugin without existing tests, use `/elgg-test-writer` to write
entity CRUD, registration (actions, routes, hooks, widgets), permission,
and view-rendering coverage. Run the full suite against the current version;
everything must pass before proceeding. Record the passing count — you'll
compare against it after the upgrade.

## Migrate plugins for one version step

For each version step in the upgrade path, run a middle loop over plugins.
The per-plugin work follows `elgg-migrate` — the fleet context just means
you're doing it many times rather than once.

For plugins with an upstream repo, migrate in the workspace and commit there.
For custom plugins, migrate in-place in the project repo. Run the automated
AST rules, apply LLM-guided fixes from `--report`, and commit each logical
group separately. When a manually-migrated reference version exists
upstream, `diff --stat` against it to catch judgment calls the rules missed.

Don't batch commits across plugins — keep each plugin's work in its own
commits so a reviewer (and your future self) can follow what changed.
