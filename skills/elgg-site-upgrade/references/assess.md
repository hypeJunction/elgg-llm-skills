# Assess before touching anything

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Assess: know what you're upgrading before you touch anything

Three things must be clear before preparation work starts:

**Where the site is now.** `grep "elgg/elgg" <project>/composer.json` for the
installed core version. Don't trust `manifest.xml` unless composer is absent.

**Where the site is going.** The upgrade path follows Iron Laws 1 and 2:

| From | Target | Steps |
|------|--------|-------|
| 2.x | 7.x | 2.3→3.3→4.3→5.1→6.1→7.0 |
| 3.x | 7.x | 3.3→4.3→5.1→6.1→7.0 |
| 4.x | 7.x | 4.3→5.1→6.1→7.0 |
| 5.x | 7.x | 5.1→6.1→7.0 |
| 6.x | 7.x | 6.1→7.0 |

**What plugins need attention.** Inventory the `mod/` directory and put each
plugin into one of three buckets, because the strategy differs per bucket:

| Bucket | How to recognize | Strategy |
|--------|------------------|----------|
| Core (ships with Elgg) | Lives under `vendor/elgg/elgg/mod` or equivalent | Upgrades with core; nothing to do |
| Composer-managed with upstream | Listed in `composer.json` `require`, has a GitHub repo | Find an upgraded version or migrate via `elgg-migrate` |
| Custom/private | Only in `mod/`, no upstream repo | Migrate in-place in the project repo |

A reference bash loop for the inventory:

```bash
for d in <project>/mod/*/; do
  name=$(basename "$d")
  if [ -f "$d/manifest.xml" ]; then
    ver=$(grep -A1 'elgg_release' "$d/manifest.xml" | grep version | grep -oP '>[^<]+<' | tr -d '><')
    echo "$name: Elgg $ver"
  elif [ -f "$d/elgg-plugin.php" ]; then
    echo "$name: elgg-plugin.php (3.x+)"
  fi
done | sort
```

### Check for upgraded plugin versions (highest-leverage step)

Before migrating any plugin, check whether someone has already done it.
Duplicate migration wastes time and can regress over a known-good upgrade.
The checks mirror those in `elgg-migrate` Phase 1 — local branches
(`git branch -a`), upstream branches and forks (`gh api
repos/<owner>/<plugin>/branches`, `forks`), Packagist (`composer show ...
--all` inside the Elgg container), the Elgg plugin directory at
https://elgg.org/plugins, and version-prefixed org repos (`gh search repos
--owner <org> "Elgg4-<plugin>"`).

When any of these turn up a usable migration:

- **Already at target version** → skip migration for this plugin entirely
- **Upgraded on Packagist** → `composer require` the new version
- **Upstream fork has a working migration** → adopt it only after
  trust-but-verify (see `elgg-migrate/SKILL.md` "Trust but verify:
  adopting an upstream migration" for the checks — abandoned branches,
  wrong Elgg target, unrelated feature work mixed in, licensing,
  Docker activation, pre-migration tests against the upstream)
- **Migration branch exists but incomplete** → continue from it
- **Nothing exists anywhere** → migrate via `elgg-migrate`

Reading the code is often faster than running checks. Version indicators
that are reliable:

| Indicator | Likely Version |
|-----------|---------------|
| `start.php` with init handler, no `elgg-plugin.php` | 2.x |
| Both `start.php` and `elgg-plugin.php` | 3.x (transitional) |
| `elgg-plugin.php` with `'hooks'` key, no `start.php` | 4.x |
| `elgg-plugin.php` with `'events'` key only | 5.x+ |
| `\Elgg\Hook` type hints | 4.x |
| `\Elgg\Event` type hints | 5.x+ |
| `elgg_define_js()` / `elgg_require_js()` | ≤5.x |
| `elgg_register_esm()` / `elgg_import_esm()` | 6.x+ |
| AMD `define()/require()` in JS | ≤5.x |
| ES module `import/export` in JS | 6.x+ |

**Deployed version ≠ migrated version (release-lag).** A plugin's `migrate/*` branch
can be fully fixed while the site's `composer.lock` still pins a *pre-fix* tag — so
the built site ships broken plugin code even though the branch is green. When the
site loads from tags (the deploy contract), audit the **locked** version against the
latest released tag, not the branch tip:

```bash
# for each hypejunction plugin: locked vs latest remote tag
composer show 'hypejunction/*' --locked --format=json | …    # locked version
git ls-remote --tags <repo> | sort -V | tail -1              # latest released tag
```

Whole-fleet release-lag is one root cause, not N bugs. Tag the fixes, then a single
`composer update "<vendor>/*" --ignore-platform-reqs` + rebuild clears most of it.

---
