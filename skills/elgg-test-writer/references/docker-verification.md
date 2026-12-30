# Container infrastructure and debugging

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Container Infrastructure

All test operations run inside Docker containers.

| Service | Purpose | Compose file |
|---------|---------|-------------|
| `elgg` | PHPUnit integration tests, Elgg bootstrap | `docker/docker-compose.yml` |
| `node` | Playwright browser tests, npm operations | `docker/docker-compose.yml` (profile: test) |
| `db` | MySQL database (shared by elgg + node) | `docker/docker-compose.yml` |

### Debugging inside containers

```bash
# PHP/Apache error log (most common: fatal errors, undefined methods)
docker compose -f docker/docker-compose.yml exec elgg tail -f /var/log/apache2/error.log

# Elgg container logs (startup, plugin activation)
docker compose -f docker/docker-compose.yml logs elgg

# Interactive shell in Elgg container (inspect files, run ad-hoc PHP)
docker compose -f docker/docker-compose.yml exec elgg bash

# Check which plugins are active
docker compose -f docker/docker-compose.yml exec elgg php -r "
  require 'vendor/autoload.php';
  \$app = \Elgg\Application::getInstance(); \$app->bootCore();
  foreach (elgg_get_plugins('active') as \$p) echo \$p->getID() . PHP_EOL;
"

# MySQL interactive query
docker compose -f docker/docker-compose.yml exec db mysql -uelgg -pelgg elgg

# Check test DB tables exist (IntegrationTestCase)
docker compose -f docker/docker-compose.yml exec db mysql -uelgg -pelgg elgg \
  -e "SHOW TABLES LIKE 'c_i_elgg_%'"

# Node/Playwright container — debug browser tests
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin/tests/playwright && npm ci && npx playwright test --debug"

# Rebuild after Dockerfile changes
docker compose -f docker/docker-compose.yml build --no-cache
```

---
