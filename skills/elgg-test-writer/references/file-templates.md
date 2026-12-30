# File templates

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## File Templates

### bootstrap.php (3.x and 4.x — SAME bootstrap works for both)

**CRITICAL**: The path from `tests/` to the Elgg root is always 3 levels up: `tests/` → `mod/plugin/` → `mod/` → `elgg_root/`. Use `dirname(__DIR__, 3)` or `dirname(dirname(dirname(__DIR__)))`.

```php
<?php
/**
 * PHPUnit bootstrap for Elgg plugin tests.
 * Plugin must be installed at {elgg_root}/mod/{plugin_id}/
 */

// tests/ -> mod/plugin/ -> mod/ -> elgg_root/
$elggRoot = dirname(dirname(dirname(__DIR__)));

require_once $elggRoot . '/vendor/autoload.php';

// Load Elgg test classes (UnitTestCase, IntegrationTestCase, etc.)
$testClassesDir = $elggRoot . '/vendor/elgg/elgg/engine/tests/classes';
spl_autoload_register(function ($class) use ($testClassesDir) {
    $file = $testClassesDir . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) require_once $file;
});

// Load plugin autoloader if present
$pluginRoot = dirname(__DIR__);
if (file_exists($pluginRoot . '/vendor/autoload.php')) {
    require_once $pluginRoot . '/vendor/autoload.php';
} elseif (file_exists($pluginRoot . '/autoloader.php')) {
    require_once $pluginRoot . '/autoloader.php';
}

\Elgg\Application::loadCore();
```

**DO NOT** use `dirname(__DIR__, 4)` — that goes one level too high.
**DO NOT** try to locate `engine/tests/phpunit/bootstrap.php` — load autoloader + test classes + `loadCore()` directly.

### phpunit.xml (3.x/4.x)

**CRITICAL**: Only include `<directory>` entries for test suite directories that EXIST. PHPUnit errors if a directory is missing. If the plugin only has integration tests, omit the unit suite.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="bootstrap.php" colors="true">
    <php>
        <env name="ELGG_DB_PREFIX" value="elgg_"/>
        <env name="ELGG_DB_HOST" value="db"/>
        <env name="ELGG_DB_NAME" value="elgg"/>
        <env name="ELGG_DB_USER" value="elgg"/>
        <env name="ELGG_DB_PASS" value="elgg"/>
    </php>
    <testsuites>
        <!-- ONLY include suites whose directories exist -->
        <testsuite name="integration"><directory>phpunit/integration</directory></testsuite>
        <!-- <testsuite name="unit"><directory>phpunit/unit</directory></testsuite> -->
    </testsuites>
</phpunit>
```

### PHPUnit must be installed in Elgg's vendor

The Elgg Docker images do NOT include PHPUnit by default. Before running tests:

```bash
docker compose -f docker/docker-compose.yml exec elgg \
  composer require --dev phpunit/phpunit:^9.6 --no-interaction
```

Pin PHPUnit to the container's PHP, not to the Elgg version:

| Stack | PHP | PHPUnit |
|---|---|---|
| Elgg 2.x (`php:7.2-apache`) | 7.2 | **8.x** — PHPUnit 9 requires PHP ≥ 7.3 |
| Elgg 3.x / 4.x (`php:7.4-apache`) | 7.4 | 9.x |
| Elgg 5.x+ | 8.1+ | 10.x |

### Test database setup (REQUIRED for IntegrationTestCase)

Elgg's `IntegrationTestCase` uses a separate DB prefix (`c_i_elgg_`) for test isolation. These tables must exist before integration tests can run. Create them by cloning the production schema:

```bash
docker compose -f docker/docker-compose.yml exec elgg php -r "
\$pdo = new PDO('mysql:host=db;dbname=elgg', 'elgg', 'elgg');
\$stmt = \$pdo->query(\"SHOW TABLES LIKE 'elgg_%'\");
\$tables = \$stmt->fetchAll(PDO::FETCH_COLUMN);
foreach (\$tables as \$table) {
    \$newTable = str_replace('elgg_', 'c_i_elgg_', \$table);
    \$pdo->exec(\"DROP TABLE IF EXISTS \$newTable\");
    \$row = \$pdo->query(\"SHOW CREATE TABLE \$table\")->fetch(PDO::FETCH_ASSOC);
    \$pdo->exec(str_replace(\$table, \$newTable, \$row['Create Table']));
}
\$pdo->exec('INSERT INTO c_i_elgg_config SELECT * FROM elgg_config');
echo 'Test tables created.' . PHP_EOL;
"
```

**CRITICAL**: You must also copy entity/metadata/relationship data so plugins are recognized in the test environment:

```bash
docker compose -f docker/docker-compose.yml exec elgg php -r "
\$pdo = new PDO('mysql:host=db;dbname=elgg', 'elgg', 'elgg');
foreach (['entities','metadata','private_settings','entity_relationships','config'] as \$t) {
    \$pdo->exec(\"TRUNCATE TABLE c_i_elgg_\$t\");
    \$pdo->exec(\"INSERT INTO c_i_elgg_\$t SELECT * FROM elgg_\$t\");
}
echo 'Test data refreshed.' . PHP_EOL;
"
```

**Re-run this refresh** after activating/deactivating plugins or changing plugin settings. The test DB is a snapshot — it doesn't auto-sync with the production prefix.

### Unit tests vs Integration tests

**Unit tests** (`\Elgg\UnitTestCase`):
- Do NOT boot the full Elgg app — no database, no plugins loaded
- `elgg_view_exists()` returns false for plugin views (view system not initialized)
- Use for testing pure PHP logic (string manipulation, data transforms, etc.)
- Do NOT test view existence, hook registration, or entity operations in unit tests

**Integration tests** (`\Elgg\IntegrationTestCase`):
- Boot the full Elgg app with database
- Plugins are loaded and activated
- `elgg_view_exists()`, `elgg_trigger_plugin_hook()`, entity CRUD all work
- Require database connection (Docker)
- Use `$this->createUser()`, `$this->createObject()` — auto-cleaned after test

**Rule of thumb**: If your test needs Elgg functions, it's an integration test. Most plugin tests are integration tests.

### package.json (Playwright)
```json
{
  "private": true,
  "scripts": {
    "test": "playwright test",
    "test:headed": "playwright test --headed",
    "test:debug": "playwright test --debug"
  },
  "devDependencies": {
    "@playwright/test": "1.49.0",
    "mysql2": "^3.6.0"
  }
}
```

### Test directory structure (complete)
```
<plugin>/tests/
  bootstrap.php              # PHPUnit bootstrap
  phpunit.xml                # PHPUnit config
  phpunit/
    unit/<Namespace>/        # Unit tests (no DB)
    integration/<Namespace>/ # Integration tests (needs DB)
  playwright/
    package.json             # Playwright deps
    playwright.config.ts     # Playwright config
    helpers/
      elgg.ts                # loginAs(), queryDb(), getEntity(), etc.
    tests/
      <feature>.spec.ts      # One file per feature area
```

---
