# Phase 4 - run and verify

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### Phase 4: RUN AND VERIFY

#### PHPUnit setup checklist (one-time per Docker env)

Before running PHPUnit for the first time in a Docker environment:

```bash
# 1. Install PHPUnit (not included in Elgg Docker images)
docker compose -f docker/docker-compose.yml exec elgg \
  composer require --dev phpunit/phpunit:^9.6 --no-interaction

# 2. Create test DB tables (IntegrationTestCase uses c_i_elgg_ prefix)
docker compose -f docker/docker-compose.yml exec elgg php -r "
\$pdo = new PDO('mysql:host=db;dbname=elgg', 'elgg', 'elgg');
\$tables = \$pdo->query(\"SHOW TABLES LIKE 'elgg_%'\")->fetchAll(PDO::FETCH_COLUMN);
foreach (\$tables as \$t) {
    \$new = str_replace('elgg_', 'c_i_elgg_', \$t);
    \$pdo->exec(\"DROP TABLE IF EXISTS \$new\");
    \$r = \$pdo->query(\"SHOW CREATE TABLE \$t\")->fetch(PDO::FETCH_ASSOC);
    \$pdo->exec(str_replace(\$t, \$new, \$r['Create Table']));
}
foreach (['config','entities','metadata','private_settings','entity_relationships'] as \$t) {
    \$pdo->exec(\"INSERT INTO c_i_elgg_\$t SELECT * FROM elgg_\$t\");
}
echo 'Done.' . PHP_EOL;
"

# 3. Deactivate plugins with unmigrated hook signatures (they crash tests)
#    Common offender: images_ui (old 4-arg hook callbacks)
```

#### Running tests

```bash
# PHPUnit — in Elgg container
docker compose -f docker/docker-compose.yml exec elgg \
  vendor/bin/phpunit --configuration mod/<plugin>/tests/phpunit.xml --no-coverage

# Playwright — in node container (shares Docker network with elgg + db)
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin/tests/playwright && npm ci && npx playwright test"
```

#### After activating/deactivating plugins, refresh test data:

```bash
docker compose -f docker/docker-compose.yml exec elgg php -r "
\$pdo = new PDO('mysql:host=db;dbname=elgg', 'elgg', 'elgg');
foreach (['entities','metadata','private_settings','entity_relationships','config'] as \$t) {
    \$pdo->exec(\"TRUNCATE TABLE c_i_elgg_\$t\");
    \$pdo->exec(\"INSERT INTO c_i_elgg_\$t SELECT * FROM elgg_\$t\");
}
echo 'Refreshed.' . PHP_EOL;
"
```
