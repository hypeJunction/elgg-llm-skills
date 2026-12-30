# Elgg 3.x to 4.x: version-specific site-upgrade material

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.


Read this file ONLY for the 3.x -> 4.x tier (plus the 3.x-era notes). Also relevant:

- `../REFERENCE.md` (3.x and 4.x sections only)
- `../4x-post-lowercase-plugin-settings.sql`

### 3.x site running plugins with 4.x code

If `mod/` plugins were updated from a 4.x-migrated branch (or a `master`
branch that has 4.x commits merged in), the site will 500 immediately on
boot even though `composer.json` still requires Elgg 3.x.

**Root cause:** PHP-DI version mismatch. Elgg 3.x ships PHP-DI 5.x
(`DI\object()`); Elgg 4.x ships PHP-DI 6.x (`DI\create()`). Calling
`DI\create()` on a 3.x install throws `Call to undefined function`.

**Fix:** In each plugin's `elgg-services.php`, replace:
```php
// 4.x (PHP-DI 6.x)
'key' => \DI\create(SomeClass::class)->constructor(\DI\get('dep')),

// 3.x (PHP-DI 5.x)
'key' => \DI\object(SomeClass::class)->constructor(\DI\get('dep')),
```

**How to detect all affected files quickly:**
```bash
grep -rl "DI\\\\create" <project>/mod/
```

### Elgg 3.x language API

| Function | Correct version |
|----------|----------------|
| `get_current_language()` | Elgg 2.x and 3.x (deprecated in 3.x, removed in 4.x) |
| `elgg_get_language()` | Elgg 4.x+ only — does NOT exist in 3.x |

When migrating a plugin that calls `get_current_language()` inside a
namespace, fix to `\get_current_language()` for 3.x. When later migrating
to 4.x, replace with `elgg_get_language()`.
