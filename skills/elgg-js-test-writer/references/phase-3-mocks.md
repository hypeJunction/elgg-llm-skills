# Phase 3 - create Elgg mocks

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 3: CREATE ELGG MOCKS

Elgg JS modules depend on the Elgg runtime. Mock the essentials:

### tests/js/mocks/elgg.mjs

```javascript
// Mock Elgg core module
export default {
  get_site_url: () => 'http://localhost:8380/',
  get_logged_in_user_guid: () => 1,
  echo: (key) => key,
  trigger_hook: (name, type, params, value) => value,
  register_hook_handler: () => {},
  security: {
    addToken: (data) => ({ ...data, __elgg_ts: '123', __elgg_token: 'abc' }),
  },
  session: {
    cookie: (name) => null,
  },
  config: {
    lastcache: Date.now(),
  },
};
```

### tests/js/mocks/Ajax.mjs

```javascript
// Mock Elgg Ajax module
export default class Ajax {
  constructor() {}

  async action(name, options = {}) {
    return { value: null, ...options.data };
  }

  async path(path, options = {}) {
    return {};
  }

  async view(view, options = {}) {
    return '<div>mock view</div>';
  }

  async form(action, options = {}) {
    return '<form>mock form</form>';
  }
}
```

### tests/js/mocks/hooks.mjs

```javascript
// Mock Elgg hooks module (6.x)
const handlers = new Map();

export function register(name, type, handler, priority = 500) {
  const key = `${name}:${type}`;
  if (!handlers.has(key)) handlers.set(key, []);
  handlers.get(key).push({ handler, priority });
}

export function trigger(name, type, params, value) {
  const key = `${name}:${type}`;
  const list = handlers.get(key) || [];
  list.sort((a, b) => a.priority - b.priority);
  for (const { handler } of list) {
    const result = handler(name, type, params, value);
    if (result !== undefined) value = result;
  }
  return value;
}

export function reset() {
  handlers.clear();
}
```

### tests/js/mocks/i18n.mjs

Shipped at `templates/js/mocks/i18n.mjs`.

On 7.x the real `elgg/i18n` has a **default export only**, so a module under test
doing `import i18n from 'elgg/i18n'` receives `undefined` from a mock that exports
only named bindings — and every call on it throws. The shipped mock exports a
default, and keeps the named exports alongside it so it still serves 6.x modules
written as `import { echo } from 'elgg/i18n'`.

### tests/js/mocks/jquery.mjs

Shipped at `templates/js/mocks/jquery.mjs`. Requires the real library:

```bash
npm i -D jquery
```

**Do not hand-roll a jQuery mock for a module that uses jQuery.** A `$` built from
`document.querySelector` returns a bare DOM node, so the first `.on()`, `.each()`,
`.addClass()` or `.data()` the module under test calls throws — which is nearly all
real plugin JS. The shipped mock binds the real library to the jsdom window and
exposes `window.$` / `window.jQuery`, which 7.x no longer does automatically.

---
