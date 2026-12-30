# Elgg version differences (index) and JS migration path

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Elgg Version Differences

### Migration path for JS:

| Step | From | To |
|------|------|----|
| 2.x→5.x | AMD `define()`/`require()` | Same (but module names may change) |
| 5.x→6.x | AMD `define()`/`require()` | ES `import`/`export` + `.mjs` extension |

Key 6.x JS changes:
- `elgg_define_js()` → `elgg_register_esm()`
- `elgg_require_js()` → `elgg_import_esm()`
- `require(['module'], fn)` → `import module from 'module'`
- `define('name', [...], fn)` → `export function/class/default`

---
