# Elgg 2.x to 3.x: version-specific material for the step

Read this file ONLY when migrating 2.x -> 3.x (read the 2.x-era sections of shared docs too, never anything beyond 3.x).

## Also read for this step

- [`../version-api-boundaries.md`](../version-api-boundaries.md) (sections 2.x and 3.x only)
- [`../breaking-changes.md`](../breaking-changes.md) (version step 2->3 only)
- [`../coding-standards.md`](../coding-standards.md) (target 3.x rules)

## Composer constraints for `migrate/elgg-3.x`

Required constraints (verbatim from the former "Composer Requirements Per Migration Branch" and "Update composer.json" sections):

| Branch | `elgg/elgg` | `php` | Docker PHP |
|--------|-------------|-------|-----------|
| `migrate/elgg-3.x` | `^3.0` | `>=7.2` | 7.4 |

Per-version constraints:

| Target | `php` | `elgg/elgg` | `composer/installers` |
|--------|-------|-------------|-----------------------|
| 3.x    | `>=7.0` | `^3.0` | `~1.0` |

PHP runtime target:

| Elgg | PHP runtime | Rationale |
|------|-------------|-----------|
| 3.x  | 7.4 | Upper bound before 8.0 breaks Elgg 3 internals |

## Shape of the composer change for this step

- **2.x → 3.x**: the plugin has no `composer.json` — generate it by reading
  `manifest.xml` and translating fields one-for-one. Each
  `<requires><type>plugin</type><name>X</name></requires>` becomes a composer
  `require` entry (resolve `<vendor>/<name>` from the known plugin map —
  each publisher uses its own vendor prefix, e.g. ColdTrick uses `coldtrick`,
  core plugins use `elgg`). Keep `manifest.xml` in place; 3.x still reads it.
