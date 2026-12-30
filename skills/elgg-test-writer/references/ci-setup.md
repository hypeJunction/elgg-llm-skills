# Phase 5 - CI setup and phpcs backfill

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 5: CI Setup

Once a plugin has the docker stack and a test suite, scaffold GitHub
Actions workflows so every push and PR runs the same checks the local
docker stack runs. Reference workflows live under
`references/ci/` and are copied verbatim — they resolve `PLUGIN_ID`
at runtime from `composer.json`, so no per-plugin substitution is
needed at scaffold time.

**CI is forward-looking, not a migration gate.** The workflows trigger
on `push` to `main` / `master` and on `pull_request:`. Migration work
happens on branches like `migrate/elgg-5.x` and is gated by the local
docker stack (`bin/verify-plugin.sh`), not by GitHub Actions. The
"completed/failure" runs you may see immediately after scaffolding
are scheduling skips (the branch filter rejects the push), not real
test failures — they have 0 jobs and 0s duration. Treat scaffolded
workflows as **done when committed and pushed**; their first real
execution happens when a PR lands or the migration branch is merged
to the default branch.

### Scaffold

```bash
# From inside the plugin directory:
$SKILL/bin/scaffold-ci.sh

# Or from anywhere:
$SKILL/bin/scaffold-ci.sh --plugin-dir=/abs/path/to/plugin

# Overwrite existing workflows:
$SKILL/bin/scaffold-ci.sh --force
```

The script writes:

    <plugin>/.github/workflows/tests.yml
    <plugin>/.github/workflows/lint.yml

### What the workflows do

| File | Jobs | Skips when |
|------|------|------------|
| `tests.yml` | `phpunit`, `playwright` | The plugin lacks `docker/docker-compose.yml`, `tests/phpunit.xml`, or `tests/playwright/package.json` (each job key is a `hashFiles()` guard). |
| `lint.yml` | `php-syntax` (matrix 7.4 / 8.1 / 8.3), `composer-validate`, `json`, `workflow-yaml` | Per-job `hashFiles()` guards — composer-validate skips when no `composer.json`, workflow-yaml skips when no `.github/workflows/*.yml`. |

The test workflow re-uses the per-plugin docker stack
(`docker compose up`) — the runner does not install PHP, MySQL, or
Elgg natively. Green CI = green local. There is no separate CI
install path to maintain.

### Customizing the workflows after scaffold

The reference templates pin choices that suit the typical Elgg 3.x/4.x
plugin. Change them in the plugin's copy when:

- The plugin targets **Elgg 5.x+** (PHP 8.1+) — bump
  `phpunit/phpunit:^9.6` to `^10.5` in the *Install PHPUnit* step.
- The plugin's `composer.json` `require.php` excludes one of the lint
  matrix versions — drop the row from `lint.yml`'s `php-version`
  matrix.
- The plugin uses release branches like `4.x` / `5.x` — add them to
  the `branches:` list under `on.push`.

### Debugging a CI failure

Failures upload diagnostics as artifacts:

- `phpunit-diagnostics/compose.log` — output of `docker compose logs`.
- `phpunit-diagnostics/apache-error.log` — Apache/PHP error log from
  the elgg container (where fatal errors land).
- `playwright-report/` — Playwright HTML report (always uploaded).
- `playwright-diagnostics/compose.log` — on Playwright failure.

Reproduce locally with the exact same commands the workflow uses:

```bash
PLUGIN_ID=<id> docker compose -f docker/docker-compose.yml up -d
docker compose -f docker/docker-compose.yml exec elgg \
  vendor/bin/phpunit --configuration mod/$PLUGIN_ID/tests/phpunit.xml --no-coverage

docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin/tests/playwright && npm ci && npx playwright test"
```

See `references/ci/README.md` for the full design rationale.

## Backfilling phpcs into existing docker stacks

Plugins whose docker stacks predate the phpcs gate (added in
`elgg-migrate@d09e475`) are missing `squizlabs/php_codesniffer` +
`elgg/sniffs` from `docker/elgg-composer.json` and the
`phpcs --config-set installed_paths …` step from `docker/Dockerfile`.
Use `bin/scaffold-phpcs.sh` to backfill them idempotently:

```bash
# From inside the plugin directory:
$SKILL/bin/scaffold-phpcs.sh

# Or from anywhere:
$SKILL/bin/scaffold-phpcs.sh --plugin-dir=/abs/path/to/plugin
```

The script:

1. Adds `squizlabs/php_codesniffer ^3.9` and `elgg/sniffs dev-master`
   under `require-dev` in `docker/elgg-composer.json` (creates the
   block if absent; preserves 4-space indent and existing entries).
2. Inserts a `RUN vendor/bin/phpcs --config-set installed_paths …`
   line into `docker/Dockerfile` after the `composer install` step.

Both steps are skipped when the content is already present, so
re-running is a no-op. After scaffolding, rebuild the docker image,
run `phpcbf` to auto-fix violations, then commit:

```bash
docker compose -f docker/docker-compose.yml build --no-cache elgg
docker compose -f docker/docker-compose.yml up -d
docker compose -f docker/docker-compose.yml exec elgg \
  vendor/bin/phpcbf --standard=Elgg mod/<plugin-id>/ \
  --ignore='*/vendor/*,*/tests/*,*/node_modules/*'
git add docker/ && git commit -m "style: add phpcs to docker stack and fix Elgg coding standard violations"
```

See the git history of an already-migrated plugin for a worked example of this pattern.
