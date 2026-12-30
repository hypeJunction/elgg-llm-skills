# Phase 2 - migrate (one version step)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### Phase 2: Migrate (one version step)

Run this phase once per version step on the path. Iron Law 1 forbids
skipping, so 2.x → 5.x is three Phase 2 passes, not one.

The phase is a sequence of gated transformations. The order below is the
order things depend on each other — composer metadata must be right before
AST rules run, AST rules must run before the Docker gate, the Docker gate
must pass before tests matter. But within that dependency order, there's
judgment about when to commit, how much to batch, and what to investigate
when things fail.

**Branch first.** The branch name is always the TARGET version:
`git checkout -b migrate/elgg-{TARGET}.x`. Migrating 3→4 creates
`migrate/elgg-4.x`, migrating 4→5 creates `migrate/elgg-5.x`, and so on.

#### Update composer.json

Plugin metadata lives in `composer.json` from Elgg 3.x onwards, and from 4.x
it's the *only* metadata source (`manifest.xml` is deleted). Composer changes
come first because many AST rules and the Docker activation gate read the
metadata — running rules against mismatched metadata produces confusing
failures.

The fields every plugin needs from 3.x onward:

| Field | Value | Notes |
|-------|-------|-------|
| `name` | `<vendor>/<plugin-id>` | **MUST be lowercase** from 4.x — must match the plugin directory name exactly |
| `type` | `"elgg-plugin"` | Tells composer/installers where to place the plugin |
| `description` | from `manifest.xml` `<description>` | |
| `license` | SPDX identifier (e.g. `GPL-2.0-or-later`) | |
| `authors` | from `manifest.xml` `<author>` | |
| `require.php` | TARGET version's minimum (see constraints table) | |
| `require.elgg/elgg` | TARGET version constraint | |
| `require.composer/installers` | `^2.0` (3.x: `~1.0`) | |
| `require.<vendor>/<dep>` | one entry per `<requires><type>plugin</type>` in manifest.xml | |
| `config.allow-plugins.composer/installers` | `true` | required by composer 2.2+ |
| `extra.elgg-plugin.id` | the plugin id (lowercase dir name) | useful when name differs from id |

Per-version constraints:

| Target | `php` | `elgg/elgg` | `composer/installers` |
|--------|-------|-------------|-----------------------|

PHP runtime targets (highest practical version per Elgg major):

| Elgg | PHP runtime | Rationale |
|------|-------------|-----------|

The shape of the composer change depends on which step you're on:

Commit composer changes separately — the diff is worth reviewing on its own:
`git commit -m "chore({TARGET}.x): update composer.json metadata"`.

#### Run the AST rules

Run the automated rules with `--verify --security` — these flags catch the
two most common silent failures (future-version API leakage and security
regressions) and are cheap enough to always be on:

```bash
docker compose run --rm migrate bin/migrate.php \
  rules/{from}-to-{to}/manifest.json /plugins/<plugin> --verify --security
```

Exit code 3 means version-boundary violations (Iron Law 7) — something in the
migrated code references APIs from a future version. Exit code 4 means
critical security issues. Both block the commit; fix them before moving on.

Commit the automated pass separately so it's reviewable in isolation:
`git commit -m "migrate({TARGET}.x): automated AST transformations"`.

#### Apply LLM-guided fixes

Not every breaking change is AST-automatable. `--dry-run --report` prints the
LLM instructions for the remaining cases. Before hand-searching for anything,
run `--verify`: its FC-* findings (from `references/migration-failure-catalog.md`)
ARE your worklist for the removed-symbol / contract / residue classes — do not
re-discover them by grep. Work through the report plus any `--verify` findings,
commit each logical group separately so a reviewer can follow the diff. When
you hit the same hand-fix across multiple plugins, that's a signal the rule
should be automated — file it against the learning loop (add a curated rename
to `references/removed-function-renames.json`, a detector to the failure
catalog, or an AST rule) rather than just "noting it for later", so the next
plugin gets it for free.

#### Syntax check

Run `php -l` on every `.php` file (excluding `vendor/`) against the TARGET
PHP version inside the Elgg container. This is cheap and catches problems
before the much-slower Docker activation:

```bash
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg \
  find mod/<plugin-id> -name "*.php" -not -path "*/vendor/*" -exec php -l {} \; | grep -v "No syntax errors"
```

#### Install plugin dependencies

If the plugin has its own `composer.json` with third-party packages, install
them in the container before activation:

```bash
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg \
  composer install -d mod/<plugin-id> --no-interaction
```

#### Docker activation and render (strict gate)

This is the gate that catches everything the static checks miss —
serialization issues, DI problems, hooks that crash on page load, missing
runtime dependencies. A plugin that activates in PHP but fails to render is
*not* migrated.

The full gate has several parts, all required:

```bash
# Copy into container (use lowercase dir name matching composer.json)
docker cp <plugin>/. $(docker compose -f docker/elgg{N}/docker-compose.yml ps -q elgg):/var/www/html/mod/<plugin-id>/

# Activate — must succeed without throwing
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg php -r "
  require_once '/var/www/html/vendor/autoload.php';
  \$app = \Elgg\Application::getInstance(); \$app->bootCore();
  _elgg_services()->plugins->generateEntities();
  \$p = elgg_get_plugin_from_id('<plugin-id>');
  if (!\$p) { echo 'FAIL: not found'.PHP_EOL; exit(1); }
  try { \$p->activate(); echo 'OK'.PHP_EOL; }
  catch (\Throwable \$e) { echo 'FAIL: '.\$e->getMessage().PHP_EOL; exit(1); }
"

# Homepage renders — must return a full page, not a stub
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg \
  curl -sL http://localhost/ | wc -c

# No PHP errors in the log
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg \
  grep -c "PHP Fatal\|PHP Error" /var/log/apache2/error.log 2>/dev/null
```

Also verify the simplecache CSS is non-empty — css-crush v2.4 silently fails
on some CSS, and the only symptom is a zero-byte CSS file that doesn't block
activation but does break the site visually:

```bash
TS=$(docker compose -f docker/elgg{N}/docker-compose.yml exec -T elgg \
  curl -sL http://localhost/ | grep -oP 'cache/\K\d+' | head -1)
SIZE=$(docker compose -f docker/elgg{N}/docker-compose.yml exec -T elgg \
  curl -sL -o /dev/null -w "%{size_download}" "http://localhost/cache/${TS}/default/elgg.css")
test "$SIZE" -gt 1000 && echo "CSS OK (${SIZE} bytes)" || echo "CSS BROKEN (${SIZE} bytes) — see REFERENCE.md §18"
```

If activation succeeds but rendering fails, the usual culprits are hooks
registered on `head`/`page`/`view_vars` that query custom tables not yet
created — see `references/common-mistakes.md` for the recovery pattern. Add a
try/catch around custom-table queries as defense-in-depth.

#### Adapt and run tests (strict gate)

Pre-migration tests were written against the old API and need adapting for
the new one. Typical adaptations per step:

- **3→4**: `elgg_get_session()->setLoggedInUser()` becomes
  `_elgg_services()->session_manager->setLoggedInUser()`
- **4→5**: `\Elgg\Hook` becomes `\Elgg\Event`, hook registrations become event
  registrations
- **Playwright**: update any routes/URLs that changed between versions

Run both PHPUnit and Playwright against the TARGET Elgg container. The
passing count must match the baseline from Phase 1.8 (same tests, same
number passing — adapted, not removed). Commit: `git commit -m "test: adapt
tests for Elgg {TARGET}.x"`.

If pre-migration tests don't exist (legacy plugin, migrated before this
gate), stop and go back to Phase 1.8. The only exception is plugins with
zero PHP logic, which must document the reason in the commit message.

#### Compare with an upstream reference (when one exists)

If a manually-migrated version of this plugin exists upstream (from a fork,
the Elgg plugin directory, or a version-prefixed repo), diff against it.
Reference migrations often reveal judgment calls the AST rules can't make —
restructured directories, extracted helper classes, test fixtures. Don't
blindly copy, but do look for patterns the migration missed.

#### LLM security review

After the automated security sweep passes, run `/security-review
--files=<plugin-path>` for the deeper analysis the pattern matcher can't do:
data-flow from `get_input()` to outputs, authorization gaps in actions,
business-logic flaws (IDOR, race conditions, mass assignment), hook/event
handlers trusting unvalidated input, and migration-introduced issues like
Bootstrap classes doing privileged operations or custom endpoints missing
CSRF. Address HIGH and MEDIUM findings before committing. See
`references/llm-security-review.md` for the full workflow.

#### Coding standards

PHP_CodeSniffer runs **inside the Elgg Docker container** using the `Elgg`
standard from `elgg/sniffs`, which is installed at image build time and
pre-configured in every infra template (`elgg3`–`elgg7`). Use the plugin's
own Docker stack — not the host machine:

```bash
# Check (via elgg-migrate-verify — preferred)
elgg-migrate-verify /path/to/plugin

# Or run directly inside the container
docker compose -f docker/docker-compose.yml exec elgg \
  vendor/bin/phpcs --standard=Elgg \
  mod/<plugin-id>/ --ignore='*/vendor/*,*/tests/*,*/node_modules/*'

# Auto-fix mechanical violations
docker compose -f docker/docker-compose.yml exec elgg \
  vendor/bin/phpcbf --standard=Elgg \
  mod/<plugin-id>/ --ignore='*/vendor/*,*/tests/*,*/node_modules/*'
```

If `vendor/bin/phpcs` is missing, the stack was built from an old infra
template — rebuild with `docker compose build --no-cache elgg` after updating
`docker/elgg-composer.json` to include `squizlabs/php_codesniffer: ^3.9` and
`elgg/sniffs: dev-master` in `require-dev`.

Style evolves by version: 3.x+ uses PSR-2 with Elgg extensions, 4.x+ requires
strict types and return type hints, 5.x+ encourages union types and named
arguments, 6.x+ adds readonly properties and enums. Commit style fixes
separately: `git commit -m "style: fix coding standards for Elgg {TARGET}.x"`.

#### Update README and plugin docs

After documenting the architecture, update the public-facing docs to a consistent project standard (the author/domain/org values come from `config/plugin-docs.local.json` — see `config/plugin-docs.example.json`):

1. **Audit:** `bin/audit-plugin-docs.sh <plugin-path>` — review all flagged issues (badge version, donation CTAs, old-domain refs, missing description).
2. **Auto-fix:** `bin/fix-plugin-docs.sh <plugin-path> --apply` — rewrites badge, strips CTAs, replaces old-domain URLs (from config).
3. **Rewrite README.md** from `templates/README.md.tpl` — fill in NAME, ELGG_VERSION (from `elgg/elgg` constraint), REPO_SLUG, a fresh 1-2 sentence tagline, FEATURES, LICENSE. Drop all legacy stacked badges and donation/sponsor blocks.
3b. **Update compatibility table** — after rewriting README.md, update the `## Compatibility` section:
    - Read the `elgg/elgg` constraint from `composer.json` to derive the target Elgg major version (e.g. `~7.0.0` → `7.x`).
    - If the README has no `## Compatibility` section, append one with a starter row: `| current | 7.x |`.
    - If the README already has `## Compatibility`, prepend a new row for the current target version (`| current | <derived-version> |`) above existing rows.
    - Table header must always be: `| Plugin version | Elgg version |`
4. **Sync metadata:** update `composer.json` `"description"` and (if present) `manifest.xml` `<description>` / `elgg-plugin.php` `'description'` to the same tagline.
5. **GitHub:** `gh repo edit <org>/<repo> --description "<tagline>"` — uses the actual remote URL from `git remote get-url origin`.
6. Commit: `git commit -m "docs: standardize README and plugin docs"`.

The audit script exits non-zero on any remaining issue — run it last as a gate before closing the beads sub-issue.
