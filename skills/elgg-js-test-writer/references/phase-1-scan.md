# Phase 1 - scan plugin for test targets

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 1: SCAN PLUGIN FOR TEST TARGETS

Read three layers together — views, CSS, and JS — to understand what behaviors to test.

### 1a. JavaScript inventory

```bash
# Find all JS/MJS files
find <plugin>/views -name "*.js" -o -name "*.mjs" | sort

# AMD modules (define/require pattern)
grep -rl "define(\|require(\[" <plugin>/views --include="*.js"

# ES modules (import/export)
grep -rl "^import \|^export " <plugin>/views --include="*.mjs"

# Inline scripts in PHP views
grep -rl "<script" <plugin>/views --include="*.php"
```

For each JS file, note:
- What it **exports** (functions, classes, objects)
- What **DOM selectors** it binds to (classes, data-* attributes, element types)
- What **state transitions** it drives (CSS class adds/removes, show/hide, disabled)
- What **Elgg APIs** it calls (hooks, ajax actions, i18n keys)
- What **third-party libs** it wraps (Select2, Dropzone, Parsley, etc.)
- What **events** it fires or listens to (custom events, Elgg hooks)

### 1b. CSS state inventory

```bash
find <plugin>/views -name "*.css" -o -name "*.less" | sort
```

For each stylesheet, extract:
- **State classes** that JS toggles (`has-errors`, `success`, `loading`, `hidden`, `active`)
- **Data-driven rules** (attribute selectors like `[data-dz-*]`, `[data-src]`)
- **Transition/animation** rules (what visual feedback exists)

These classes are the observable test signals in Playwright.

### 1c. PHP view anatomy

```bash
find <plugin>/views/default -name "*.php" | sort
```

For each view file, identify:
- What **HTML structure** it renders (forms, inputs, containers, menus)
- What **data-* attributes** it sets (JS reads these for config)
- What **inline `<script>` tags** bootstrap JS modules
- What **Elgg view helpers** it uses (`elgg_view_form`, `elgg_view_menu`, `elgg_view_field`, `elgg_view_module`)

### 1d. Build the test target map

Before writing any test, produce a table:

| File | What it does | Observable signals |
|------|-------------|-------------------|
| `views/default/myplugin/form.php` | Renders upload form with `data-max-size` | Form element with `data-max-size` attr |
| `views/default/myplugin/upload.js` | Initializes Dropzone on `.elgg-dropzone` | `.elgg-dropzone-success` class after upload |
| `views/default/myplugin/styles.css` | `.has-errors` turns label orange | Label color computed style |

This map drives Phase 4 (Vitest) and Phase 5 (Playwright) test targets.

---
