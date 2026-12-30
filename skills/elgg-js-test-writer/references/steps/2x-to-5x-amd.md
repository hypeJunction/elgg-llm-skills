# Elgg 2.x-5.x: AMD modules (Vitest AMD shim, differences)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### For Elgg 2.x-5.x (AMD Modules) — Use Vitest with AMD Shim

AMD modules need a shim since Vitest runs ES modules natively:

```bash
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin && npm install -D vitest jsdom"
```

**tests/js/mocks/amd-shim.mjs:**
```javascript
// Minimal AMD define/require shim for testing
const modules = new Map();

export function define(name, deps, factory) {
  if (typeof name !== 'string') {
    factory = deps;
    deps = name;
    name = null;
  }
  if (!Array.isArray(deps)) {
    factory = deps;
    deps = [];
  }
  const resolved = deps.map(d => modules.get(d));
  const result = factory(...resolved);
  if (name) modules.set(name, result);
  return result;
}

export function require(deps, callback) {
  const resolved = deps.map(d => modules.get(d));
  return callback(...resolved);
}

// Pre-register core modules
modules.set('jquery', await import('./jquery.mjs').then(m => m.default));
modules.set('elgg', await import('./elgg.mjs').then(m => m.default));
```

---

### Elgg 2.x-5.x: AMD Modules

```javascript
// Module definition
define('myplugin/utils', ['elgg', 'jquery'], function(elgg, $) {
  return {
    greet: function(name) {
      return elgg.echo('greeting', [name]);
    }
  };
});

// Module usage
require(['myplugin/utils'], function(utils) {
  console.log(utils.greet('World'));
});
```

**Testing AMD:** Use the AMD shim mock, or refactor the module to be testable by extracting pure logic into separate functions.
