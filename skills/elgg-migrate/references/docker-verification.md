# Container infrastructure and Docker verification

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Container Infrastructure

All operations run inside Docker containers — nothing executes on the host machine.

### Per-plugin isolation invariant (MANDATORY)

Every bind mount from the host plugin workspace into a container MUST be
scoped to the single plugin under test:

```yaml
# CORRECT — isolated
- ${PLUGINS_DIR}/${PLUGIN_ID}:/plugins/${PLUGIN_ID}

# BANNED — exposes every sibling plugin to destructive commands
- ${PLUGINS_DIR}:/plugins
```

This applies to `migrate`, `elgg`, and `node` services uniformly. The only
exception is a site-level compose file (e.g., used by `elgg-site-upgrade`)
that legitimately mounts a whole-site runtime checkout and is NOT used for
single-plugin migrations.

**Why this rule exists** — 2026-04-13 fleet wipe: the `node` service mounted
`${PLUGINS_DIR}:/plugins` read-write, and a destructive command inside the
container propagated to 44 of 47 plugins on the host. Per-plugin isolation
guarantees blast radius = one plugin, even under the worst in-container
command. See bead `elgg-migrate-c0ou`.


| Service | Purpose | Location |
|---------|---------|----------|
| `migrate` | AST migration rules (PHP 8.1 + php-parser) | Root `docker-compose.yml` |
| `elgg` | Plugin activation, PHPUnit, Elgg bootstrap | `docker/elgg{N}/docker-compose.yml` |
| `node` | Playwright and Vitest tests | `docker/elgg{N}/docker-compose.yml` (profile: test) |
| `db` | MySQL database | `docker/elgg{N}/docker-compose.yml` |

### Quick setup

```bash
# Build the migration tool (once)
docker compose build migrate

# Start target Elgg environment
docker compose -f docker/elgg{N}/docker-compose.yml up -d

# Run migration
docker compose run --rm migrate bin/migrate.php rules/{from}-to-{to}/manifest.json /plugins/<plugin>

# Run tests
docker compose -f docker/elgg{N}/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugins/<plugin>/tests/playwright && npm ci && npx playwright test"
```

### Debugging inside containers

```bash
# Elgg container logs (PHP errors, Apache errors)
docker compose -f docker/elgg{N}/docker-compose.yml logs elgg
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg tail -f /var/log/apache2/error.log

# Interactive shell in Elgg container
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg bash

# Check PHP error log
docker compose -f docker/elgg{N}/docker-compose.yml exec elgg cat /var/log/apache2/error.log

# MySQL queries (interactive)
docker compose -f docker/elgg{N}/docker-compose.yml exec db mysql -uelgg -pelgg elgg

# Check container status
docker compose -f docker/elgg{N}/docker-compose.yml ps

# Node container — debug Playwright
docker compose -f docker/elgg{N}/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugins/<plugin>/tests/playwright && npm ci && npx playwright test --debug"

# Rebuild containers after Dockerfile changes
docker compose -f docker/elgg{N}/docker-compose.yml build --no-cache
```

---
