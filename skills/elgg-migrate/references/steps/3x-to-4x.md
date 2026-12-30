# Elgg 3.x to 4.x: version-specific material for the step

Read this file ONLY when migrating 3.x -> 4.x (read the 3.x-era sections of shared docs too, never anything beyond 4.x).

## Also read for this step

- [`../version-api-boundaries.md`](../version-api-boundaries.md) (sections 3.x and 4.x only)
- [`../breaking-changes.md`](../breaking-changes.md) (version step 3->4 only)
- [`../coding-standards.md`](../coding-standards.md) (target 4.x rules)

## Composer constraints for `migrate/elgg-4.x`

Required constraints (verbatim from the former "Composer Requirements Per Migration Branch" and "Update composer.json" sections):

| Branch | `elgg/elgg` | `php` | Docker PHP |
|--------|-------------|-------|-----------|
| `migrate/elgg-4.x` | `^4.0` | `>=7.4` | 7.4 |

Per-version constraints:

| Target | `php` | `elgg/elgg` | `composer/installers` |
|--------|-------|-------------|-----------------------|
| 4.x    | `>=7.4` | `^4.0` | `^2.0` |

PHP runtime target:

| Elgg | PHP runtime | Rationale |
|------|-------------|-----------|
| 4.x  | 7.4 (bump to 8.0 during 4→5 prep) | 8.1+ breaks on nullable internal params |

## Shape of the composer change for this step

- **3.x → 4.x**: the most invasive step. Lowercase the `name` field, rename
  the plugin directory to match (`MyBlog` → `myblog`), bump constraints,
  add the `config.allow-plugins` block, verify every plugin dependency that
  was in `manifest.xml` is mirrored in `require` (missing ones cause silent
  activation failures), then `git rm manifest.xml`. After this commit,
  `composer.json` is the sole metadata source. Verify with
  `composer validate -d mod/<plugin-id> --strict` inside the elgg4 container.
