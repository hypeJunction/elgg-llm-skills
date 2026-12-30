# Set up the workspace

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Set up the workspace

### Plugin sourcing: composer VCS repos (preferred)

The cleanest and most reproducible way to manage third-party plugins in a
site upgrade is **composer VCS repositories** — not symlinks, rsync copies,
git worktrees, or submodules. Each plugin is declared as a VCS repo in
`composer.json`; `composer install` fetches the right branch and
`composer/installers` drops it into `mod/` automatically.

```json
"repositories": [
  { "type": "vcs", "url": "https://github.com/<owner>/<plugin>" }
],
"require": {
  "<vendor>/<plugin>": "dev-migrate/elgg-3.x as 3.x-dev"
}
```

**Branch naming convention.** Every plugin that spans multiple Elgg major
versions must have `migrate/elgg-N.x` branches, one per supported version:

| Branch | Code state |
|--------|-----------|
| `migrate/elgg-3.x` | Elgg 3.x-compatible (PHP-DI 5.x, `start.php` allowed) |
| `migrate/elgg-4.x` | Elgg 4.x-compatible (PHP-DI 6.x, Bootstrap class) |
| `migrate/elgg-5.x` | Elgg 5.x-compatible (Event API, Bootstrap) |
| ... | ... |

**`master` branch contamination warning.** When the 3→4 migration is done
on `master` (no feature branch), `master` ends up with 4.x-only API calls
even while the site is still on 3.x. Don't branch `migrate/elgg-3.x` from
`master` HEAD — find the last commit before the first `fix(4.x):` /
`migrate(4.x):` commit message and branch from there:

```bash
# Find the last 3.x-compatible commit
git log --oneline master | grep -B1 "4\.x" | head -1

# Create the branch from that commit
git branch migrate/elgg-3.x <commit-hash>
git push origin migrate/elgg-3.x
```

For a fleet of plugins, automate the check:
```bash
for plugin in plugins/*/; do
  cd "$plugin"
  first4x=$(git log --oneline master | grep "4\.x" | tail -1 | awk '{print $1}')
  if [ -n "$first4x" ]; then
    parent=$(git log --format="%H" "${first4x}^" -1)
    echo "$(basename $plugin): branch from $parent"
  fi
  cd -
done
```

### Symlink workspace (alternative)

For local-only workflows where composer VCS repos are not practical, use
symlinks from `mod/` into a separate plugins workspace:

```bash
mkdir -p ~/plugins-workspace
git clone https://github.com/<owner>/<plugin>.git ~/plugins-workspace/<plugin>

cd <project>/mod
rm -rf <plugin>
ln -s ~/plugins-workspace/<plugin> <plugin>
```

### Create migration branches

Create a migration branch in the project repo for each version step
(name is the TARGET version, matching `elgg-migrate`'s convention):

```bash
git -C <project> checkout -b migrate/elgg-{N}.x
```

For each plugin in the workspace, also ensure the target branch exists:

```bash
git -C ~/plugins-workspace/<plugin> checkout -b migrate/elgg-{N}.x
# or for composer VCS approach: branch already exists on GitHub
```

### Docker bind-mount override for the site app container

When the site's `Dockerfile` uses `COPY . .` (baking `mod/` into the
image) and `docker-compose.yml` also bind-mounts `./mod` to `/opt/plugins`,
the baked-in copy wins by default — the entrypoint's `symlink_plugins` only
creates symlinks for missing plugins. Any code fix you make on the host
is silently ignored at runtime.

Fix the `symlink_plugins` function so bind-mounted plugins always win:

```bash
# In docker-entrypoint.sh — replace "skip if exists" with "force symlink"
for entry in /opt/plugins/*; do
    plugin_name=$(basename "$entry")
    [[ "$plugin_name" == .* ]] && continue
    if [ -d "$entry" ]; then
        target="/var/www/html/mod/$plugin_name"
        rm -rf "$target" 2>/dev/null || true   # remove baked-in copy
        ln -sf "$entry" "$target"
        count=$((count + 1))
    fi
done
```

After changing this, rebuild the image (`docker compose build --no-cache app`)
so the updated entrypoint is baked in. The bind mount then wins at every
subsequent `docker compose up`.

**Record the current plugin activation order.** Save it to
`mod/.plugin-order.txt` (one plugin id per line, in priority order). The
verification step reads this to reproduce production's activation sequence.

**Before you commit anything, read
`elgg-migrate/references/git-hygiene.md`.** Site upgrades generate a lot
of local state (`vendor/`, composer-installed plugins under `mod/`,
`dataroot/`, docker override files with host paths, simplecache, logs)
and every one of them has landed in git histories before. That reference
ships a paste-ready `.gitignore` for Elgg sites — including the
blocklist-then-allowlist `mod/*` pattern that keeps composer-installed
plugins out of history — and a pre-commit grep you should run before
every commit during the upgrade.
