# Elgg 3.x to 4.x: version-specific test-writing material (4.x targets)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.


Read when writing tests for a plugin targeting Elgg 4.x (also read 2x-to-3x.md for the 3.x baseline). Moved verbatim from Version-Specific Notes and the Common Mistakes rows tagged 4.x.

### Elgg 4.x
- Plugin boots via `elgg-plugin.php` — test framework handles activation
- **Session API**: `elgg_get_session()->setLoggedInUser($user)` — same as 3.x
- `_elgg_services()->session_manager` does NOT exist in 4.x — that's 5.x+
- `_elgg_services()->hooks` for hook service
- No closures in elgg-plugin.php (use class callbacks)
- `canWriteToContainer()` requires `($uid, $type, $subtype)`
- IntegrationTestCase uses DB prefix `c_i_elgg_` — must create test tables first
- **Namespaced constants in test bootstrap**: if a plugin lib file (`lib/functions.php`) uses a namespaced constant (e.g. `Acme\Geo\PLUGIN_ID`), define it in the test bootstrap BEFORE calling `\Elgg\Application::loadCore()`. Use the lowercase plugin ID value — 4.x normalizes all plugin IDs to lowercase. If the Bootstrap defines the constant in `load()` or `init()`, the test bootstrap must replicate it.
- **Undefined `$type`/`$return`/`$params` in migrated hook handlers**: the signature rewrite rule converts `($hook, $type, $return, $params)` → `(\Elgg\Hook $hook)` but does NOT fix the handler body. Tests that invoke these handlers will fail with "Undefined variable" PHP notices/fatals. Grep the plugin's classes for bare `$type`, `$return`, `$params` after migration and replace with `$hook->getType()`, `$hook->getValue()`, `$hook->getParam('key')`.
- **`register/menu:*` hook return value is a `MenuItems` collection**: `$hook->getValue()` returns an `Elgg\Collections\Collection`, not a plain array. `array_merge($return, $items)` will throw. Use `$return->merge($items)` instead.

| Mistake | Fix |
|---------|-----|
| Using `_elgg_services()->session_manager` in 4.x tests | `session_manager` is 5.x+ only — use `elgg_get_session()->setLoggedInUser()` in 3.x/4.x |
| Missing `canWriteToContainer` args in 4.x | Always pass `($uid, $type, $subtype)` |
| Elgg 4 rejects plugin with `start.php` | 3.x plugins with start.php can only be tested in Elgg 3 Docker, not Elgg 4 |
| `PluginBootstrap` missing `load()` method | Elgg 4.x requires `load()` — add empty `public function load() {}` to Bootstrap class |
| `session_manager` service used in Elgg 4.x tests | Elgg 4.x has `session` not `session_manager` — use `elgg_get_session()->setLoggedInUser()` in 4.x, `_elgg_services()->session_manager` is 5.x+ only |
| `$this->createObject()` needs `subtype` in 4.x | Always pass `['subtype' => '...']` — Elgg 4.x requires subtypes for entity creation |
| `createTestObject` inserts include `site_guid` | `elgg_entities.site_guid` column was removed in Elgg 4.x — including it in a direct DB INSERT causes SQL error. Use `createTestObject` from `helpers/elgg.ts` which omits `site_guid` and supplies `value_type` (`NOT NULL` in the metadata table). |
