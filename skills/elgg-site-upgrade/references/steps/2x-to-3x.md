# Elgg 2.x to 3.x: version-specific site-upgrade material

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.


Read this file ONLY for the 2.x -> 3.x tier (plus the 2.x-era notes). Also relevant:

- `../REFERENCE.md`, sections "Version Upgrade Paths", "PHP/MySQL Requirements", "Composer Commands Per Step" (2.x and 3.x only)
- `../anonymize-elgg2x.sql` (anonymizing a 2.x database for staging)

**Plugin `fzaninotto/faker` version mismatch.** Elgg 3.x requires `fzaninotto/faker ^1.9`.
If a plugin's `migrate/elgg-3.x` branch still has `fzaninotto/faker 1.3.*` (a leftover from
the pre-3.x era), `composer update` fails with an unsolvable conflict. Fix the plugin's
branch directly:

```bash
# In the plugin repo on migrate/elgg-3.x
sed -i 's/"fzaninotto\/faker": "1\.3\.\*"/"fzaninotto\/faker": "^1.9"/' composer.json
git add composer.json && git commit -m "fix(deps): bump fzaninotto/faker to ^1.9 for Elgg 3.x"
git push origin migrate/elgg-3.x
```

**`composer/installers` v1 vs Composer 2.3+ (Plugin API mismatch).** Elgg 3.x
has a hard dependency chain: `elgg/elgg 3.3` → `elgg/login_as ~2.1` →
`composer/installers ^1.0.8`. There is no newer version of `elgg/login_as` with
an updated constraint. `composer/installers` v1 requires Plugin API `^1.0`, but
Composer 2.3+ ships Plugin API 2.x — causing the plugin to be silently skipped.
When skipped, all `elgg-plugin` type packages land in `vendor/` instead of `mod/`.

Composer does NOT have an npm-style `overrides` key that would force a specific
version of a transitive dependency, and the `replace` key would prevent any
`composer/installers` from being installed at all.

**Fix: pin Composer 2.2 in the Dockerfile.** Composer 2.2.x is an actively
maintained LTS branch that supports both PHP 7.x and Plugin API 1.x. Switch the
image copy from `composer:2` (which resolves to latest 2.x) to `composer:2.2`:

```dockerfile
# Before
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# After (Elgg 3.x projects — Plugin API 1.x required for composer/installers v1)
COPY --from=composer:2.2 /usr/bin/composer /usr/bin/composer
```

**For local development with system Composer 2.3+:** Composer will still resolve
packages correctly but `composer/installers` will be skipped. Two options:
1. Use `docker exec <app> composer update` to run composer inside the container
   (which uses Composer 2.2 baked into the image)
2. Run `composer self-update --2.2` locally while working on Elgg 3.x projects,
   then `composer self-update --rollback` when done

**Update `composer/installers` constraint in plugin branches.** Plugins whose
`migrate/elgg-3.x` branch has `"composer/installers": "~1.0"` will block v2
from being used when the site eventually upgrades to a Composer 2.3+ compatible
Elgg version. Proactively update all migration branches:

```bash
for p in plugins/*/; do
  git -C "$p" checkout migrate/elgg-3.x 2>/dev/null || continue
  cj="$p/composer.json"
  if grep -q '"composer/installers": "~1\.0"' "$cj"; then
    sed -i 's/"composer/installers": "~1\.0"/"composer\/installers": "^1.0 || ^2.0"/' "$cj"
    git -C "$p" add composer.json
    git -C "$p" commit -m "fix(deps): support composer/installers ^2.0"
    git -C "$p" push origin migrate/elgg-3.x
  fi
done
```

**`elgg/login_as` and `composer/installers` — use `replace` to break the chain.**
`elgg/elgg 3.3` depends on `elgg/login_as ~2.1.0`. That package (last released 2020,
no newer version) requires `composer/installers ^1.0.8`. There is no upstream fix.

Do NOT use Composer 2.2 as a workaround — it's unnecessary. Instead, use the
`replace` key in the root `composer.json` to declare that the root project already
provides `login_as` at the required version. Composer will satisfy `elgg/elgg`'s
constraint without installing the package (and without bringing in the `^1.0.8`
constraint). The `login_as` plugin won't be in `mod/`; if the site doesn't use it,
that's fine — activation-order scripts skip plugins not found in `mod/`.

Also `replace` the three abandoned sort packages that `site_search` depends on
(they also block installer v2):

```json
"replace": {
    "elgg/login_as":              "2.1.0",
    "acme/user_sort":     "1.1.1",
    "acme/group_sort":    "1.1.2",
    "acme/object_sort":   "1.1.3"
}
```

After these four replaces, the root can safely require `"composer/installers": "^2.0"`,
which resolves to v2.3+ and works with Composer 2.9+.

To find other transitive packages blocking installer v2, inspect the lockfile:
```bash
php -r "
\$lock = json_decode(file_get_contents('composer.lock'), true);
foreach (\$lock['packages'] as \$p) {
    \$v = (\$p['require'] ?? [])['composer/installers'] ?? null;
    if (\$v && strpos(\$v, '||') === false && strpos(\$v, '^2') === false)
        echo \$p['name'].' '.\$p['version'].': '.\$v.PHP_EOL;
}"
```
