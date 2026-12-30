# Skill layout

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Skill layout (self-contained)

This skill ships the full Docker infra, the orchestrator CLI, AND the
entire AST migration engine. After `npx skills add`, the installed
directory looks like:

    <skill-dir>/
      SKILL.md                 # this file
      bin/elgg-migrate-run     # per-plugin isolated orchestrator CLI
      bin/migrate.php          # AST migration engine CLI
      bin/migrate-plugin.sh    # one-shot per-plugin wrapper
      src/                     # ElggMigrate\ PHP namespace
      rules/{2..6}x-to-{3..7}x/ # per-version rule manifests
      composer.json            # nikic/php-parser dep + PSR-4 autoload
      phpunit.xml              # test runner config
      tests/                   # PHPUnit tests for src/
      formulas/                # site-upgrade beads formula
      infra/elgg{N}/           # per-target Elgg stack (N = 2..7)
      infra/migrate/           # AST engine Docker stack

Resolve `$SKILL` once at session start as the absolute path of the
directory containing this SKILL.md, and `$SKILL_INFRA` as `$SKILL/infra`.
Every `$SKILL_INFRA/elgg{N}/...` and `$SKILL_INFRA/migrate/...` path
below is literal. Prefer the bundled `bin/elgg-migrate-run` CLI for
spawning isolated per-plugin environments; it already knows how to
locate `$SKILL_INFRA` and writes job state under
`$XDG_STATE_HOME/elgg-migrate/`. The engine files (src/, rules/, bin/,
composer.json, infra/migrate/) are kept in sync with the canonical
copy in the elgg-migrate skill by `bin/gen-elgg-infra.sh`.
