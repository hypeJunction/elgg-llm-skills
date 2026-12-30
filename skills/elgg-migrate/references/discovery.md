# Step 0 - Plugin discovery

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Step 0 — Plugin discovery (always run first)

The skill is self-contained and path-agnostic. It never assumes a particular
host layout. Before any migration work, resolve two things and cache them:

**1. `PLUGINS_SOURCE`** — the directory containing the plugin(s) to migrate.

Detection order:

1. `$ELGG_MIGRATE_PLUGINS` environment variable, if set.
2. Cached value in `${XDG_CONFIG_HOME:-$HOME/.config}/elgg-migrate/config.json`
   under key `plugins_source`. Confirm with the user that it's still the
   intended source before reusing.
3. Infer from the current working directory:
   - If cwd contains `elgg-plugin.php` or `start.php` → **single-plugin mode**,
     `PLUGINS_SOURCE` = parent of cwd, plugin id = basename of cwd.
   - If cwd contains one or more subdirectories holding those files →
     **fleet mode**, `PLUGINS_SOURCE` = cwd.
4. Ask the user for an absolute path.

Persist the resolved value back to `config.json`. Never write into the plugin
dir and never into the skill dir.

**2. `ELGG_MIGRATE_STATE`** — where per-job state (reports, logs, dep locks,
container names) lives. Default:
`${XDG_STATE_HOME:-$HOME/.local/state}/elgg-migrate/`. Each migration job
gets its own subdirectory: `$ELGG_MIGRATE_STATE/jobs/<plugin-id>-<short-sha>/`.

**3. Skill infra root** — Docker templates, install scripts, and other
runtime assets live at `<skill-root>/infra/`, resolved relative to this
`SKILL.md` at runtime. Do not hard-code repo paths; the skill must run
identically whether it's installed globally, vendored into a project, or
loaded from a worktree.

Every example in this skill uses `$PLUGINS_SOURCE`, `$ELGG_MIGRATE_STATE`,
and `$SKILL_INFRA` as the only roots. If you find yourself typing an
absolute host path, stop and re-run Step 0.
