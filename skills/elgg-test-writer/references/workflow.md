# Workflow phases 1-3

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Workflow

### Phase 1: SCAN — catalog all testable features from plugin source

### Phase 2: SET UP test infrastructure

```
<plugin>/tests/
  bootstrap.php
  phpunit.xml
  phpunit/
    unit/<Namespace>/
    integration/<Namespace>/
```

### Phase 3: WRITE TESTS

Use `\Elgg\IntegrationTestCase` for most tests. Key helpers:

```php
$user = $this->createUser();          // auto-cleaned after test
$group = $this->createGroup();
$object = $this->createObject(['subtype' => 'blog']);  // subtype REQUIRED in 4.x
```
