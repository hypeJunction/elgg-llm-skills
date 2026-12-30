# Background and JS module system per version

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Background

Elgg has **no built-in JS test framework**. Testing is entirely PHP-based.
Plugin JS must bring its own test setup. This skill provides that.

### JS Module System Per Version

| Elgg | System | File Extension | Load API |
|------|--------|---------------|----------|
| 2.x-5.x | RequireJS/AMD | `.js` | `elgg_require_js()`, `define()`, `require()` |
| 6.x | Native ES Modules | `.mjs` | `elgg_import_esm()`, `import`/`export` |
| 7.x | Native ES Modules (importmap) | `.mjs` | `elgg_import_esm()`, `import`/`export` |


---
