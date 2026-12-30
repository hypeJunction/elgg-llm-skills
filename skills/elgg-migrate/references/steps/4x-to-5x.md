# Elgg 4.x to 5.x: version-specific material for the step

Read this file ONLY when migrating 4.x -> 5.x (read the 4.x-era sections of shared docs too, never anything beyond 5.x).

## Also read for this step

- [`../version-api-boundaries.md`](../version-api-boundaries.md) (sections 4.x and 5.x only)
- [`../breaking-changes.md`](../breaking-changes.md) (version step 4->5 only)
- [`../coding-standards.md`](../coding-standards.md) (target 5.x rules)

## Composer constraints for `migrate/elgg-5.x`

Required constraints (verbatim from the former "Composer Requirements Per Migration Branch" and "Update composer.json" sections):

| Branch | `elgg/elgg` | `php` | Docker PHP |
|--------|-------------|-------|-----------|
| `migrate/elgg-5.x` | `~5.1.0` | `>=8.1` | 8.2 |

Per-version constraints:

| Target | `php` | `elgg/elgg` | `composer/installers` |
|--------|-------|-------------|-----------------------|
| 5.x    | `>=8.2` | `^5.0` | `^2.0` |

PHP runtime target:

| Elgg | PHP runtime | Rationale |
|------|-------------|-----------|
| 5.x  | 8.2 | Standardized floor for 5.x and above |

## Shape of the composer change for this step

- **4.x → 5.x / 5.x → 6.x**: just bump `php` and `elgg/elgg`. If the plugin
  pulls in third-party composer packages, also bump those to versions
  compatible with the new PHP minimum, then `composer update` inside the
  target container.

(The 5.x -> 6.x step follows the same rule as the second half of the bullet above: just bump `php` and `elgg/elgg`.)
