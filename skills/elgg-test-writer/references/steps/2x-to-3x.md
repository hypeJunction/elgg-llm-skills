# Elgg 2.x to 3.x: version-specific test-writing material (3.x targets)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.


Read when writing tests for a plugin targeting Elgg 3.x. Content below was moved verbatim from the Version-Specific Notes, Common Mistakes (rows tagged 2.x/3.x) and Test class with plugin boot (3.x only).

### Elgg 3.x
- Plugin boots via `start.php` — tests may need manual boot (see template below)
- `elgg_get_session()->setLoggedInUser($user)` for session
- `_elgg_services()->hooks` for hook service

### Test class with plugin boot (3.x only)
```php
<?php
namespace MyPlugin;
use Elgg\IntegrationTestCase;

class PluginTest extends IntegrationTestCase {
    private static bool $pluginBooted = false;
    public function up() {
        if (!self::$pluginBooted) {
            require_once dirname(__DIR__, 5) . '/start.php';
            elgg_trigger_event('init', 'system');
            self::$pluginBooted = true;
        }
    }
    public function down() {}
}
```

In 4.x+, no manual boot needed — `elgg-plugin.php` is loaded by the test framework.

| Mistake | Fix |
|---------|-----|
| `assertTrue($plugin->isActive())` fails on Elgg 2.x | In Elgg 2.x, `\ElggPlugin::isActive()` returns the `active_plugin` `\ElggRelationship` object when active (truthy), `false` when not. Use `assertNotFalse()` not `assertTrue()`. From 3.x onward, it returns a real bool. |
| Plugin `isActive()` returns false in test even after `activate()` | In Elgg 3.x, `_elgg_services()->plugins->generateEntities()` (commonly called in test bootstraps to register plugins from disk) can leave a freshly-registered plugin entity in `enabled=''` (blank) state. Subsequent `activate()` returns `false` silently and `getError()` is empty. Force the state in your test bootstrap: `if (!$p->isEnabled()) $p->enable(); if (!$p->isActive()) $p->activate();`. If `enable()` doesn't stick, fall back to a direct `UPDATE elgg_entities SET enabled='yes' WHERE guid=?` once during environment setup. |
| Test looks up `elgg_get_plugin_from_id('hypeFoo')` and gets null | Elgg 3.x normalizes plugin id to lowercase, so a plugin at `mod/hypeFoo/` (camelCase, valid in 3.x) is registered as `hypefoo`. Tests that hardcode the camelCase id silently get `null`. Use the lowercase id, or write a case-tolerant lookup: `elgg_get_plugin_from_id('hypefoo') ?: elgg_get_plugin_from_id('hypeFoo')`. The 3→4 migration enforces lowercase dirs (Iron Law 6), eliminating the dual naming. |
