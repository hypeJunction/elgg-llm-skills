# Elgg 6.x: ES modules (Vitest setup, differences, test structure)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### For Elgg 6.x (ES Modules) — Use Vitest

```bash
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin && npm init -y && npm install -D vitest jsdom"
```

**vitest.config.mjs** — copy `templates/js/vitest.config.mjs` (do not retype it):

```bash
cp <skill>/templates/js/vitest.config.mjs <plugin>/vitest.config.mjs
cp -r <skill>/templates/js/mocks <plugin>/tests/js/mocks
```

Two things in that file are load-bearing, and getting either wrong produces a
"Failed to resolve import" that looks like a missing mock:

1. **Aliases use the ARRAY form, most specific first.** Vite/rollup alias matching
   is prefix-based (`id === find || id.startsWith(find + '/')`) and takes the first
   match. An object with a bare `'elgg'` key ahead of `'elgg/Ajax'` rewrites
   `elgg/Ajax` to `<elgg mock>/Ajax`, and the import dies. The bare module is
   matched with `/^elgg$/` so it can never swallow a submodule.
2. **Replacements are absolute** (`fileURLToPath(new URL(...))`). A relative
   `'./tests/js/mocks/x.mjs'` is resolved against the importer, not the project
   root, and resolves only sometimes.

**package.json scripts:**
```json
{
  "scripts": {
    "test:js": "vitest run",
    "test:js:watch": "vitest"
  }
}
```

### Elgg 6.x: ES Modules

```javascript
// views/default/myplugin/utils.mjs
import elgg from 'elgg';

export function greet(name) {
  return elgg.echo('greeting', [name]);
}
```

**Testing ESM:** Direct import in Vitest with Elgg mocks via aliases.

### Plugin test structure (Elgg 6.x)

```
<plugin>/
  views/default/
    myplugin/
      utils.mjs          # Module under test
      widget.mjs
  tests/
    js/
      mocks/
        elgg.mjs          # Elgg core mock
        Ajax.mjs          # Ajax mock
        hooks.mjs         # Hooks mock
        jquery.mjs        # jQuery mock
      utils.test.mjs      # Tests for utils.mjs
      widget.test.mjs     # Tests for widget.mjs
    phpunit/              # PHP tests (separate)
      ...
  vitest.config.ts
  package.json
```
