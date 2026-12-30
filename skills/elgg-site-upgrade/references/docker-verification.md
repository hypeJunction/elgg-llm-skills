# Container infrastructure and Docker verification for the target version

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Container Infrastructure

All operations run inside Docker containers — nothing executes on the host machine.

| Service | Purpose | Location |
|---------|---------|----------|
| `migrate` | AST migration rules (PHP 8.1 + php-parser) | Root `docker-compose.yml` |
| `elgg` | Plugin activation, PHPUnit, Elgg bootstrap, composer | `$SKILL_INFRA/elgg{N}/docker-compose.yml` |
| `node` | Playwright and Vitest tests | `$SKILL_INFRA/elgg{N}/docker-compose.yml` (profile: test) |
| `db` | MySQL database | `$SKILL_INFRA/elgg{N}/docker-compose.yml` |

### Debugging inside containers

```bash
# PHP/Apache error log
docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml exec elgg tail -f /var/log/apache2/error.log

# Elgg container logs (startup, plugin activation)
docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml logs elgg

# Interactive shell in Elgg container
docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml exec elgg bash

# MySQL interactive query
docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml exec db mysql -uelgg -pelgg elgg

# Container status and health
docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml ps

# Rebuild after changes
docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml build --no-cache
```

---

## Verify in Docker for the target version

Boot the target version's Docker environment and run the gates. These are
safety gates — they must pass before advancing to the next version step.

**All plugins activate without fatal errors.** Reproduce production's
activation order using the `.plugin-order.txt` file:

```bash
docker compose exec elgg php -r "
require 'vendor/autoload.php';
\$app = \Elgg\Application::getInstance();
\$app->bootCore();
_elgg_services()->plugins->generateEntities();
\$order = file('/var/www/html/mod/.plugin-order.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
\$failed = [];
foreach (\$order as \$id) {
    \$id = trim(\$id);
    \$plugin = elgg_get_plugin_from_id(\$id);
    if (!\$plugin || \$plugin->isActive()) continue;
    try { \$plugin->activate(); }
    catch (\Throwable \$e) { \$failed[] = \$id . ': ' . \$e->getMessage(); }
}
if (empty(\$failed)) { echo 'All plugins activated.' . PHP_EOL; }
else { foreach (\$failed as \$f) echo 'FAIL: ' . \$f . PHP_EOL; }
"
```

**Seeding from a production dump? Restore the prod active set with
`bin/restore-active-plugins.sh`.** When the stage DB is overlaid from an
(anonymized) production dump rather than freshly installed, the `.plugin-order.txt`
loop above is not enough: Elgg <4.x keeps camelCase plugin titles
(`hypePrototyper`), but the captured prod active list is lowercase, so a naive
case-sensitive match silently skips every camelCase plugin — leaving active
lowercase dependents calling into a *disabled* dependency (fatal "Call to
undefined function hypePrototyper()"). The script matches on `LOWER(title)` and
activates the **intersection** of (prod-active TSV) ∩ (plugins on disk this
stage), so intentionally-dropped plugins with a stale `enabled='yes'` entity but
no directory are left inactive. It also runs `generateEntities()` and enables
`enabled='no'` entities first, and is idempotent.

```bash
skills/elgg-site-upgrade/bin/restore-active-plugins.sh \
  --tsv snapshots/prod-active-plugins.tsv \
  --db-container <site>${N}x-db-1 \
  --app-container <site>${N}x-app-1 \
  [--mod-path /var/www/html/mod] [--db elgg] [--dry-run]
```

Capture the TSV at "Record the current plugin activation order" above
(`<plugin_id>\t<priority>` per line). Use `--dry-run` first to preview the
would-activate / dropped sets, then flush caches and restart the app container.

**Site renders.** `curl -sL http://localhost/ | grep -oP '<title>[^<]*</title>'`
must return a real title, not "Fatal Error". This is a necessary FIRST check —
but it is NOT the definition of done. An anonymous homepage-title check passes
while every authenticated page 500s, which on a walled-garden community is
almost the whole site. The real bar is render parity, below.

**Render parity (the executable definition of "done").** A site upgrade is
finished only when the migrated site renders what the old one did. Prove it
with a route-render golden master — every registered GET route, crawled
anonymously AND authenticated, HTTP status per route — captured before the
step and diffed forward. Any route that was 2xx/3xx and is now 5xx/unreachable
fails the gate. This is `bin/verify-parity.sh` (wrapping the shared
`baseline-golden-master.sh` engine); baselines live in the SITE repo
(`GM_BASELINE_DIR`) so they are versioned with the code.

```bash
# BEFORE upgrading, on the current-version stack — snapshot the oracle.
# --user/--pass are REQUIRED for a walled-garden site or the auth crawl is blind.
skills/elgg-site-upgrade/bin/verify-parity.sh capture {from} \
  --baseline-dir snapshots/parity --user <admin> --pass <pass>

# AFTER upgrading + booting the target stack — capture {to} and gate vs {from}.
skills/elgg-site-upgrade/bin/verify-parity.sh check {from} {to} \
  --baseline-dir snapshots/parity --user <admin> --pass <pass>
# exit 0 = parity; exit 1 = a route regressed with no whitelist entry.
```

**Write paths (the other half of "done").** Parity is GET-only and never runs
action/CRUD/data-layer code, where the nastiest 6→7 breaks hide (insert/delete
data + relationship signature drift, DBAL `:`-prefixed param keys, an entity
`save()` contract mismatch, `canWriteToContainer(null)`). `bin/verify-write-paths.sh`
logs in and actually POSTs core journeys (create group, edit user settings) with
DB-delta verification, then GET-sweeps every create/edit form for 5xx (form-build
code == submit code). Point it at your plugins' own add/edit routes:

```bash
skills/elgg-site-upgrade/bin/verify-write-paths.sh \
  --base http://localhost:{{port}} --user <admin> --pass <pw> \
  --db-container <db-container> --forms-file snapshots/plugin-forms.txt
# forms file: one route per line, {guid} expands to the logged-in user, e.g.
#   /myplugin/add/{guid}
```

Intended, reviewed changes (a route deliberately removed/redirected) go one
key per line in `snapshots/parity/parity-whitelist.tsv` (format matches the
golden file's column 1: `<anon|auth> <METHOD> <path>`) — so the gate stays
meaningful instead of being switched off. Re-evaluate after editing the
whitelist without re-crawling: `verify-parity.sh diff {from} {to}`. Capture one
golden master per version step and diff each step forward; a clean forward-diff
at every tier is what "pixel-perfect across 2.x→7.x" actually means here.
Status parity is the floor — still open the site in a browser and diff against
the pre-migration render for visual/CSS drift the status code can't see.

**Simplecache CSS is non-empty.** css-crush v2.4 silently fails on certain
CSS patterns, leaving the stylesheet empty. The site "works" but looks
broken. Always verify:

```bash
TS=$(docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml exec -T elgg \
  curl -sL http://localhost/ | grep -oP 'cache/\K\d+' | head -1)
SIZE=$(docker compose -f $SKILL_INFRA/elgg{N}/docker-compose.yml exec -T elgg \
  curl -sL -o /dev/null -w "%{size_download}" "http://localhost/cache/${TS}/default/elgg.css")
echo "elgg.css: ${SIZE} bytes"
# If <1000, a plugin CSS view is breaking css-crush. See references/REFERENCE.md §18.
```

**Tests pass against the target version.** Run PHPUnit and Playwright; the
passing count must match the baseline from Part A's test phase. See
`references/testing/elgg-e2e-testing.md` for setup details and known
pitfalls (hypeWall interception, foreach-by-reference crashes, OPcache
stale code).

**Query-performance parity (the gate render parity can't see).** Render parity
is GET-status only: a route that scans 10× the rows it used to still returns
200, so status parity stays green while the site silently gets slower. A version
step can regress query plans without touching a single route — a core schema
change (e.g. 4.x absorbed `private_settings` into `metadata`, widening every
per-entity scan), a getter rewrite, or a dropped/renamed index. Catch it with
the **elgg-benchmark** skill's API layer, which runs the real Elgg query shapes
against the site and reports the deterministic `Handler_read_*` per shape.

`bench.php` runs the shapes from an installed Elgg root and prints one JSON
snapshot; `report.php` diffs two snapshots. Capture one on each stack (same
seeded data, only the version differs) and diff:

`bench.php` needs a DB user with `RELOAD` (for `FLUSH STATUS`) and `SELECT` +
`DROP` on `performance_schema` (it truncates the statement digest to isolate SQL
time). The benchmark's own `layers/api/bin/up.sh` connects Elgg as `root`, which
has these; the upgrade infra stacks connect as the lower-privilege `elgg` user,
so grant them on each throwaway stack first (throwaway DBs — safe to widen):

```bash
API=skills/elgg-benchmark/layers/api
mkdir -p results
GRANT="GRANT RELOAD ON *.* TO 'elgg'@'%'; GRANT SELECT, DROP ON performance_schema.* TO 'elgg'@'%'; FLUSH PRIVILEGES;"

# BEFORE the step — on the {from} stack:
docker exec <from-db> mysql -uroot -p<root-pw> -e "$GRANT"
docker cp $API/bench.php <from-app>:/var/www/html/bench_api.php
docker exec -w /var/www/html <from-app> php bench_api.php 30 > results/before.json

# AFTER booting the {to} stack — same site, upgraded:
docker exec <to-db> mysql -uroot -p<root-pw> -e "$GRANT"
docker cp $API/bench.php <to-app>:/var/www/html/bench_api.php
docker exec -w /var/www/html <to-app> php bench_api.php 30 > results/after.json

php $API/report.php results/before.json results/after.json
```

The verdict is the `Handler_read_next` delta on the metadata-hitting (MD) shapes
— a material rise there with no intended schema change is a regression: find the
dropped index or the getter that stopped using one, fix it, re-run. A *fall*
(e.g. because the step added the `metadata (entity_guid, name)` index) is the
win you're proving. Run against the same seeded data on both stacks so only the
version differs (Iron Law: before/after on identical data). See
`skills/elgg-benchmark/SKILL.md` (Layer 2) and its
`examples/api-metadata-index/` for a worked before/after.

When any gate fails, fix it in the workspace, commit the fix, and re-run
the failing gate. Don't mask failures by commenting tests out.

When everything for this step is green, loop back and run the next version
step. Iron Law 1 forbids advancing to N+2 until N+1 is fully done.

---
