# Plugin Seeder is the canonical fixture source

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

#### Plugin Seeder is the canonical fixture source

If the plugin owns entity types/subtypes, it **MUST** ship a
`Seeder` class extending `\Elgg\Database\Seeds\Seed` registered on
`seeds, database` (see the elgg-migrate skill's "Introduce a Seeder
subclass" step). Tests reuse it as the single source of truth for what
a valid fixture looks like.

When writing tests:

1. **Check first**: does `<Vendor>\<Plugin>\Seeder` (or
   `<Vendor>\<Plugin>\Seeds\*`) already exist? If yes, instantiate and
   call its `seed()` / specific helpers from `up()` instead of
   hand-rolling entity creation in every test method.
2. **If absent**: stop and add the Seeder before continuing the test
   suite. A test fixture that diverges from how the plugin actually
   constructs entities masks real bugs (missing required metadata,
   wrong owner/container shape, missed access defaults).
3. **Fixture parity**: any field the Seeder sets is a field the plugin
   expects to exist. Tests that rely on a subset of those fields are
   still valid, but tests that bypass the Seeder must justify why in a
   comment.

```php
// Preferred — reuse the plugin's Seeder
public function up() {
    $this->seeder = new \<Vendor>\<Plugin>\Seeder();
    $this->seeder->setLimit(3);
    $this->seeder->seed();
}

public function down() {
    $this->seeder->unseed();
}
```

For ad-hoc fixtures within a single test, the inherited
`$this->createObject([...])` helper from `IntegrationTestCase` is fine
— those entities are auto-tagged with `__faker` and cleaned up. But
fixtures that mirror the plugin's actual entity shape must come from
the Seeder.

**IMPORTANT**: `$this->executeAction()` does NOT exist in `IntegrationTestCase` — it's only in `ActionResponseTestCase`. For integration tests, test entity behavior directly instead of through actions.

**Entity CRUD (4.x):**
```php
public function testEntityClassMapping(): void {
    $entity = $this->createObject(['subtype' => 'blog']);
    $loaded = get_entity($entity->guid);
    $this->assertInstanceOf(\ElggObject::class, $loaded);
    $this->assertEquals('blog', $loaded->getSubtype());
}
```

**Entity creation with metadata (4.x):**
```php
public function testEntityMetadataPersists(): void {
    $user = $this->createUser();
    $entity = new \ElggObject();
    $entity->setSubtype('mytype');
    $entity->owner_guid = $user->guid;
    $entity->container_guid = elgg_get_site_entity()->guid;
    $entity->access_id = ACCESS_PUBLIC;
    $entity->title = 'Test Entity';
    $entity->custom_field = 'custom_value';
    $this->assertTrue($entity->save() !== false);

    // Reload from DB to verify persistence
    _elgg_services()->entityCache->delete($entity->guid);
    $loaded = get_entity($entity->guid);
    $this->assertEquals('custom_value', $loaded->custom_field);
    $entity->delete();
}
```

**Permissions (4.x):**
```php
public function testNonOwnerCannotEdit(): void {
    $owner = $this->createUser();
    $other = $this->createUser();
    $post = $this->createObject(['subtype' => 'blog', 'owner_guid' => $owner->guid]);
    $this->assertTrue($post->canEdit($owner->guid));
    $this->assertFalse($post->canEdit($other->guid));
}
```

**Relationships (4.x):**
```php
public function testRelationshipCreated(): void {
    $user = $this->createUser();
    $entity = $this->createObject(['subtype' => 'blog']);
    $user->addRelationship($entity->guid, 'viewed');
    $this->assertTrue($user->hasRelationship($entity->guid, 'viewed'));
}
```

**Hook handler testing (4.x):**
```php
public function testHookModifiesValue(): void {
    $hook_called = false;
    $handler = function (\Elgg\Hook $hook) use (&$hook_called) {
        $hook_called = true;
        return $hook->getValue();
    };
    elgg_register_plugin_hook_handler('register', 'menu:test', $handler);
    elgg_trigger_plugin_hook('register', 'menu:test', [], []);
    $this->assertTrue($hook_called);
    elgg_unregister_plugin_hook_handler('register', 'menu:test', $handler);
}
```

**View rendering (4.x — integration tests only):**
```php
public function testViewRenders(): void {
    $output = elgg_view('my_plugin/my_view', ['key' => 'value']);
    $this->assertIsString($output);
    $this->assertNotEmpty($output);
}
```

**Plugin active skip workaround:**

IntegrationTestCase auto-skips tests if the plugin isn't active in the test DB. This frequently happens because the test DB (`c_i_elgg_` prefix) has separate plugin state. Two fixes:

```php
// Option 1: Override getPluginID to disable the check
public function getPluginID(): string {
    return ''; // empty string = skip the plugin-active check
}

// Option 2: Load plugin functions manually in up()
public function up() {
    $libFile = dirname(__DIR__, 5) . '/lib/functions.php';
    if (!function_exists('my_plugin_function')) {
        require_once $libFile;
    }
}
public function down() {}
```
