# Common mistakes

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Common Mistakes

| Mistake | Fix |
|---------|-----|
| Running integration tests without Docker | Integration tests need database — use Docker |
| Not cleaning up entities | Use `$this->createObject()` — auto-cleaned by Seeding trait |
| Testing implementation details | Test behavior: "entity saved" not "SQL query ran" |
| Playwright tests only assert UI | MUST also query database to verify side effects — UI can lie |
| Hardcoded ports in Playwright tests | Use `ELGG_BASE_URL` env var — in Docker, base URL is `http://elgg` |
| Playwright tests not cleaning up test data | Create unique test data per run, or use DB transactions/cleanup |
| Playwright tests skip login | Most Elgg pages require auth — always `loginAs()` first |
| No DB assertion after form submit | Form could "succeed" (200) without actually saving — always verify DB |
| Wrong bootstrap path: `dirname(__DIR__, 4)` | Use `dirname(__DIR__, 3)` — tests/ → plugin/ → mod/ → elgg_root/ (3 levels) |
| Using `elgg_view_exists()` in UnitTestCase | View system not initialized in unit tests — move to IntegrationTestCase |
| phpunit.xml references missing directory | Only include `<directory>` for suites that exist — PHPUnit errors on missing dirs |
| PHPUnit not installed in Docker | Run `composer require --dev phpunit/phpunit:^9.6` in container first |
| PHPUnit version mismatch | PHP 7.4 = PHPUnit 9.x, PHP 8.1+ = PHPUnit 10.x |
| Bootstrap loads `engine/tests/phpunit/bootstrap.php` | Don't search for Elgg's bootstrap — load autoloader + test classes + `loadCore()` directly |
| Namespaced Bootstrap calls `elgg_*()` without `\` | Must use `\elgg_*()` in namespaced code — PHP resolves to namespace otherwise |
| Integration tests need test DB tables | IntegrationTestCase uses `c_i_elgg_` prefix — tables must be created first (clone schema from `elgg_` tables) |
| All tests skipped: plugin not active | IntegrationTestCase auto-skips if `getPluginID()` returns a non-active plugin — make sure plugin is activated in Docker first |
| `$this->createUser(['username' => 'x'])` has random name | `createUser()` uses Faker for display name — assert on `username` or `guid`, not `display_name` |
| Search tests fail in isolation | Search hooks (`search:user`, `search:group`) require the search plugin — ensure it's active, or register test hooks |
| Using `$this->executeAction()` in IntegrationTestCase | `executeAction()` is only in `ActionResponseTestCase`, not `IntegrationTestCase` — test entity behavior directly |
| Other plugins' old-style hooks crash tests | Plugins with unmigrated 4-arg hook signatures (e.g., `images_ui`) crash during integration tests — deactivate them before running |
| Test DB not refreshed after plugin changes | After activating/deactivating plugins, re-copy data from `elgg_` → `c_i_elgg_` tables or tests will skip/fail |
| `$this->getAdmin()` returns null | Call `$this->createUser()` and `$user->makeAdmin()` instead — or check `$this->getAdmin()` result before using |
| Entity delete in test causes cascade crashes | Other active plugins' event handlers fire on delete — if a handler has wrong signature, it crashes. Deactivate problematic plugins, OR patch the plugin handler to accept both legacy `($event, $type, $entity)` and Elgg 4 `(\Elgg\Event $event)` signatures polymorphically (see below). |
| `elgg_get_entities()` search by metadata title | Use `'metadata_name_value_pairs'` for metadata search, but `title` is an attribute, not metadata — query by owner_guid + subtype + sort instead |
| `new \Elgg\Hook(...)` fails with "Cannot instantiate interface" | `\Elgg\Hook` is an INTERFACE. Mock it: `$hook = $this->getMockBuilder(\Elgg\Hook::class)->getMock();` then stub with `$hook->method('getValue')->willReturn(...)`, `getEntityParam`, `getParam`, `getParams`, `getName`, `getType`. Do NOT use `->onlyMethods([...])` on an interface — that breaks PHPUnit's abstract method generation. Interface mocks auto-stub all methods. |
| `use Elgg\HooksRegistrationService\Hook;` in tests | Import the INTERFACE `use Elgg\Hook;`, not the concrete internal class. PHPUnit's mock of the internal class requires constructor args that the mock generator can't supply, causing `Too few arguments` errors. |
| `elgg_set_plugin_setting()` undefined | Removed in Elgg 4. Use `elgg_get_plugin_from_id('plugin_id')->setSetting($name, $value)`. Same for `elgg_get_plugin_setting()` (use `->getSetting()`). |
| `\elgg()->crypto` / `\elgg()->accounts` throws `DI\NotFoundException` | `\elgg()` returns the **public** container which does not expose `crypto` or most internal services. Use `_elgg_services()->crypto` for the internal container. `\elgg()->accounts` IS on the public container in 4.x — verify per-service. |
| Legacy event/hook handler cascade (`ArgumentCountError: Too few arguments to function foo(), 1 passed and exactly 3 expected`) | Another active plugin's event handler is registered with the old 3-arg `($event, $type, $entity)` or 4-arg `($hook, $type, $return, $params)` signature. Elgg 4 always passes 1 `\Elgg\Event` / `\Elgg\Hook` object. **Fix the offending plugin's handler** with a polymorphic guard: `function handler($event, $type = null, $entity = null) { if ($event instanceof \Elgg\Event) { $entity = $event->getObject(); } ... }`. This preserves backward compatibility and unblocks every downstream test. |
| Event test closures use 3-arg signature | Elgg 4 event handlers receive one `\Elgg\Event`. Write `$handler = function ($event) use (&$fired) { $fired = true; };` not `function ($event, $type, $entity)`. Argument-count errors on `\elgg_trigger_event()` are this. |
| Plugin class autoloader not registered when inactive | `IntegrationTestCase` does NOT auto-load a plugin's `classes/` dir unless the plugin is active in the test DB. If you can't activate, register PSR-4 manually in `tests/bootstrap.php`: `spl_autoload_register(function ($class) use ($pluginRoot) { $prefix = 'Acme\\Plugin\\'; if (strncmp($class, $prefix, strlen($prefix)) !== 0) return; $file = $pluginRoot . '/classes/Acme/Plugin/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php'; if (file_exists($file)) require_once $file; });` |
| `IntegrationTestCase` abstract `up()`/`down()` fatal | Every concrete test class MUST define both `public function up() {}` and `public function down() {}`, even if empty. Missing them yields "contains 2 abstract methods and must therefore be declared abstract" at class-load time. |
| Mock of abstract class with concrete methods fails `MethodCannotBeConfiguredException` | `->getMockForAbstractClass()` only stubs abstract methods by default. If you need to mock a concrete method on an abstract parent (e.g. `Field::getLabel()`), explicitly list it via `->onlyMethods(['getLabel', 'getType', ...])` on the mock builder. |
| PHP reserved-word class names crash autoload | Some ancient vendored libraries (e.g. `respect/validation ~0.9`) ship files like `Rules/String.php` that are unparseable on PHP 7+. Detect with `PHP_VERSION_ID >= 70000` in `up()` and `$this->markTestSkipped(...)` with a link to the blocking bead rather than fighting the autoloader. |
| `*/` inside PHPDoc block comments | Closes the docblock early → fatal parse error. Avoid regex, URL paths, or code patterns that contain `*/` inside `/** ... */` comments. Use `\*\/` descriptions or inline backticks. |
| Smoke-test pattern for legacy 2.x plugins | When writing pre-migration tests for an old 2.x plugin (Elgg 1.x era code) that's about to go through 2→3, full behavior coverage is wasted work — the structure will change again in 3→4 and 4→5, and tests will be rewritten each time. Write **smoke tests** instead: assert the plugin loads (factory function exists, DI container instantiates, services resolve, hook handlers callable) — not behavior. Catches the regressions a structural transform actually introduces (autoload broken, namespace renamed, signature changed) without locking in tests for code that's about to be rewritten. Use plain `PHPUnit\Framework\TestCase` since 2.x has no `IntegrationTestCase`. |
| Playwright plugin views missing after activation | `elgg_clear_caches()` alone leaves `localfastcache`/`fastcache` dirs holding pre-activation view paths — late-activated plugin views are shadowed. The elgg-install.sh template already runs `rm -rf cache/fastcache cache/localfastcache` after activation; if you see views from the wrong plugin version, verify this rm is present. |
| Playwright filter/nav link assertions fail strict mode | `page.locator('text=/Users/i')` matches BOTH the site nav AND the filter menu, triggering Playwright strict-mode "multiple elements" error. Always scope to `.elgg-menu-filter`: `page.locator('.elgg-menu-filter a', { hasText: /Users/i })`. |

---
