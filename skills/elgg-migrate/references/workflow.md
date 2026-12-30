# Workflow

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Workflow

### Before writing code: check whether the migration already exists

Duplicate migration wastes hours and, worse, can introduce regressions over a
known-good upgrade. Check as many of these signals as needed to be confident
nothing better exists:

**Local branches.** `git -C <plugin> branch -a | grep -iE 'migrate|elgg|upgrade|[0-9]\.[0x]'`
— look for `migrate/elgg-4.x`, `4.x`, `elgg4`, `upgrade/5.x`. If a target
branch exists with migration commits, start from it. Inspect with
`git log --oneline <base>..<branch>` and check what Elgg version it targets
by looking at `composer.json` and `manifest.xml` on that branch.

**Upstream GitHub.** `gh api repos/<owner>/<plugin>/branches` lists remote
branches; `gh api repos/<owner>/<plugin>/forks` finds forks that may have
already migrated. When checking a promising fork, look at its branches the
same way.

**Packagist / Elgg plugin directory.** Inside the Elgg container:
`composer show <vendor>/<plugin> --all`. Also check https://elgg.org/plugins
and https://packagist.org/packages/<vendor>/<plugin>.

**Version-prefixed repos.** Some orgs publish per-version repos like
`Elgg3-<plugin>` or `Elgg4-<plugin>`:
`gh search repos --owner <org> "Elgg4-<plugin>"`.

How to decide what to do with what you find:

- Already at the target version → skip migration, mark done.
- Migration branch exists but is incomplete → continue from that branch, don't restart.
- An upstream fork has a working migration → use it instead of re-migrating.
- Nothing exists anywhere → proceed to pre-migration tests.

### Version state indicators

When manifests and code disagree (they often do), trust these indicators over
the manifest. Use as many as needed to be confident.

| Indicator | Version |
|-----------|---------|
| Has `start.php` with `elgg_register_event_handler('init', ...)` at top level | 2.x |
| Has `start.php` that returns a closure + has `elgg-plugin.php` | 3.x |
| Has `manifest.xml` but no `elgg-plugin.php` | 2.x |
| Has `manifest.xml` AND `elgg-plugin.php` | 3.x |
| Has `elgg-plugin.php` with `'hooks'` key, no start.php, no manifest.xml | 4.x |
| Has `elgg-plugin.php` with `'events'` key only (no `'hooks'`) | 5.x+ |
| Has `'plugin'` key in elgg-plugin.php (replaces manifest.xml) | 4.x+ |
| Has `'capabilities'` in entity registration | 4.x+ |
| Has `'group_tools'` key in elgg-plugin.php | 4.x+ |
| Has `'notifications'` key in elgg-plugin.php | 4.x+ |
| Uses `\Elgg\Hook` type hint in callbacks | 3.x or 4.x |
| Uses `\Elgg\Event` type hint in callbacks | 5.x+ |
| Uses `elgg_register_plugin_hook_handler()` in start.php | 2.x or 3.x |
| Uses `elgg_register_page_handler()` | 2.x (removed in 3.x) |
| Uses `elgg_register_library()` / `elgg_load_library()` | 2.x (removed in 3.x) |
| Uses `add_group_tool_option()` | 2.x (use service in 3.x, declarative in 4.x) |
| Uses `elgg_define_js()` / `elgg_require_js()` | ≤5.x, removed in 6.x |
| Uses `elgg_register_esm()` / `elgg_import_esm()` | 6.x+ |
| Uses AMD `define()/require()` in JS | ≤5.x |
| Uses ES module `import/export` in JS | 6.x+ |
| Has `'restorable'` in entity capabilities | 6.x+ |
| Uses `elgg_generate_url()` for URLs | 3.x+ |
| Uses hardcoded URL strings (e.g., `"blog/owner/$name"`) | 2.x |

### Dependabot alert baseline (when plugin is on GitHub)

If the plugin lives on GitHub, capture the open Dependabot alert list before
migrating. Most alerts get fixed naturally by bumping deps for the new Elgg
major — this baseline lets you verify that, rather than assume it.

```bash
OWNER_REPO=$(git -C "$PLUGIN_DIR" remote get-url origin \
  | sed -E 's#(git@github.com:|https://github.com/)##; s#\.git$##')

gh api "repos/${OWNER_REPO}/dependabot/alerts" --paginate \
  -q '.[] | select(.state=="open") |
       [.security_advisory.severity, .dependency.package.name,
        .security_advisory.ghsa_id, .dependency.manifest_path] | @tsv'
```

Skip cleanly when the check doesn't apply: plugin not on GitHub (no remote, or
remote is not `github.com`), `gh` not authenticated, repo returns `403` for
the alerts endpoint, or Dependabot is disabled (`404`). Log a one-line note
and move on — this is informational, not an acceptance gate.

When the check does apply, every open critical/high alert must be classified
before Phase 2: addressed by the migration (Elgg major bump, plugin dep bump,
abandoned-dep removal), or carried forward with a documented reason. Read
`references/dependabot-alerts.md` for triage rules and the post-migration diff
workflow.

### Branch linearity check

Before creating `migrate/elgg-N.x`, verify that `migrate/elgg-(N-1).x` exists
and is an ancestor of the new branch. Non-linear branch history makes
cross-branch diffs unreadable and can silently drop prior migration commits.

```bash
# Verify the previous branch exists and is an ancestor of the current HEAD
git log --oneline migrate/elgg-5.x..migrate/elgg-6.x  # commits on 6.x not in 5.x
git merge-base --is-ancestor migrate/elgg-5.x migrate/elgg-6.x  # true = linear
```

If the previous branch exists but is NOT an ancestor (non-linear), merge it
before continuing:

```bash
git merge migrate/elgg-5.x
```

If the previous branch does not exist at all, stop and complete that version
step first — Iron Law 1 forbids skipping.

### Coding style baseline

Capture the plugin's current style state before migrating so you can tell
whether the migration regressed it. Run `elgg-migrate-verify` (which includes
the PHPCS gate) against the running Elgg Docker stack to record the baseline
error count. Post-migration style must not regress.

The Elgg standard (`elgg/sniffs`) is installed at image build time via
`elgg-composer.json` (`require-dev`) and pre-configured in the Docker image —
`vendor/bin/phpcs --standard=Elgg` is ready to use inside the container
without any extra setup.
