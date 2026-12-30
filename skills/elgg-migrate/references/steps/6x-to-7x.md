# Elgg 6.x to 7.x: version-specific material for the step

Read this file ONLY when migrating 6.x -> 7.x (read the 6.x-era sections of shared docs too, never anything beyond 7.x).

## Also read for this step

- [`../version-api-boundaries.md`](../version-api-boundaries.md) (sections 6.x and 7.x only)
- [`../breaking-changes.md`](../breaking-changes.md) (version step 6->7 only)
- [`../coding-standards.md`](../coding-standards.md) (target 7.x rules)
- Release notes for 7.1.0 and 7.2.0 (plugin-author-relevant changes since 7.0.0): [`../minor-notes-7.1-7.2.md`](../minor-notes-7.1-7.2.md)
- [`../elgg7-verification-and-gotchas.md`](../elgg7-verification-and-gotchas.md)

## Composer constraints for `migrate/elgg-7.x`

Required constraints (verbatim from the former "Composer Requirements Per Migration Branch" and "Update composer.json" sections):

| Branch | `elgg/elgg` | `php` | Docker PHP |
|--------|-------------|-------|-----------|
| `migrate/elgg-7.x` | `~7.0.0` | `>=8.3` | 8.3 |

Per-version constraints:

| Target | `php` | `elgg/elgg` | `composer/installers` |
|--------|-------|-------------|-----------------------|


No 7.x row exists in the former "Per-version constraints" / "PHP runtime targets" tables; use the Branch table above and `references/elgg7-verification-and-gotchas.md`.
