# Composer VCS repos: dependency versioning

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### Composer VCS repos: dependency versioning

**Always use tagged version constraints.** After migrating a plugin and
verifying it works, tag the migration branch and reference the tag in the
root `composer.json`. Look up the latest available tag from the local plugin
workspace:

```bash
# Find the latest tag for each major version in each plugin repo
PLUGINS_DIR=~/plugins-workspace
for plugin in "$PLUGINS_DIR"/*/; do
  name=$(basename "$plugin")
  tags=$(git -C "$plugin" tag | sort -V)
  for major in 3 4 5 6; do
    latest=$(echo "$tags" | grep "^${major}\." | tail -1)
    echo "$name: $major.x → ${latest:-NONE}"
  done
done

# Then update composer.json to use ^N.0 constraints
"require": {
  "acme/wall":     "^6.0",
  "acme/interactions": "^6.0",
  "acme/lists":    "^6.0"
}
```

The `^N.0` constraint, pinned by `composer.lock`, is the correct approach:
reproducible, standard, and forward-compatible within the major. Do NOT use
`dev-migrate/elgg-N.x` — floating branch refs break reproducibility.

**Dev-branch aliases (legacy workaround — avoid).** Before all plugin
migration branches were tagged, a workaround was to add inline aliases:

```json
"acme/forms_api": "dev-migrate/elgg-3.x as 1.2.1"
```

This told Composer to treat the branch as version 1.2.1 so inter-plugin
constraints resolved. This is unnecessary once the branch is tagged and the
constraint is `^N.0`. If you encounter aliases in an existing `composer.json`,
replace them with the proper tagged constraint.

To find which inter-plugin constraints need satisfying (useful when adding a
new plugin to a migration branch), scan every plugin's `composer.json`:

```bash
for p in plugins/*/; do
  git -C "$p" show migrate/elgg-N.x:composer.json 2>/dev/null
done | python3 -c "
import sys, json
for line in sys.stdin:
    try:
        d = json.loads(line)
    except Exception:
        continue
    for pkg, ver in d.get('require', {}).items():
        if pkg.startswith('acme/'):  # your project's vendor prefix
            print(d['name'], '->', pkg, ver)
"
```

**HTTPS vs SSH for VCS repos.** Use HTTPS URLs (`https://github.com/...`) for
VCS repos, not SSH (`git@github.com:`). Docker build containers don't have SSH
keys. HTTPS works for public repos without a token; add a `GITHUB_TOKEN` build
arg for rate-limit headroom:

```dockerfile
ARG GITHUB_TOKEN
RUN if [ -n "${GITHUB_TOKEN}" ]; then \
    composer config -g github-oauth.github.com "${GITHUB_TOKEN}"; fi
```

```bash
docker compose build --build-arg GITHUB_TOKEN=$(gh auth token)
```

**Installer-name casing mismatches.** Some plugins have a lowercase `installer-name`
in their `extra` section (e.g., `mymaps` → `installer-name: "mymaps"`) but
the site's `.plugin-order.txt` and database use the original camelCase ID
(e.g., `MyMaps`). Fix with `installer-paths` in the ROOT `composer.json`:

```json
"extra": {
  "installer-paths": {
    "mod/MyMaps": ["acme/mymaps"]
  }
}
```
