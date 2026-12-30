# Elgg 5.x to 6.x: version-specific material for the step

Read this file ONLY when migrating 5.x -> 6.x (read the 5.x-era sections of shared docs too, never anything beyond 6.x).

## Also read for this step

- [`../version-api-boundaries.md`](../version-api-boundaries.md) (sections 5.x and 6.x only)
- [`../breaking-changes.md`](../breaking-changes.md) (version step 5->6 only)
- [`../coding-standards.md`](../coding-standards.md) (target 6.x rules)
- [`../elgg7-verification-and-gotchas.md`](../elgg7-verification-and-gotchas.md) is 7.x material: do NOT read it for this step.

## Composer constraints for `migrate/elgg-6.x`

Required constraints (verbatim from the former "Composer Requirements Per Migration Branch" and "Update composer.json" sections):

| Branch | `elgg/elgg` | `php` | Docker PHP |
|--------|-------------|-------|-----------|
| `migrate/elgg-6.x` | `~6.1.0` | `>=8.2` | 8.2 |

Per-version constraints:

| Target | `php` | `elgg/elgg` | `composer/installers` |
|--------|-------|-------------|-----------------------|
| 6.x    | `>=8.2` | `^6.0` | `^2.0` |

PHP runtime target:

| Elgg | PHP runtime | Rationale |
|------|-------------|-----------|
| 6.x  | 8.2 | Matches 5.x; 8.3 not yet validated |
