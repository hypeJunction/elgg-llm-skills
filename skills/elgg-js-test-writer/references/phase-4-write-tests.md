# Phase 4 - write tests

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 4: WRITE TESTS

### Test categories

#### Pure Logic Tests (no DOM)

For utility functions, data transformers, validators:

```javascript
// tests/js/utils.test.mjs
import { describe, it, expect } from 'vitest';
import { formatDate, truncate } from '../../views/default/myplugin/utils.mjs';

describe('formatDate', () => {
  it('formats timestamps to readable dates', () => {
    const result = formatDate(1700000000);
    expect(result).toMatch(/\d{4}/);
  });
});

describe('truncate', () => {
  it('truncates long strings', () => {
    expect(truncate('hello world', 5)).toBe('hello...');
  });

  it('leaves short strings unchanged', () => {
    expect(truncate('hi', 5)).toBe('hi');
  });
});
```

#### Hook/Event Tests

For modules that register or trigger Elgg hooks:

```javascript
// tests/js/hooks.test.mjs
import { describe, it, expect, beforeEach } from 'vitest';
import * as hooks from '../mocks/hooks.mjs';

// Import the module under test
import { init } from '../../views/default/myplugin/init.mjs';

describe('myplugin hooks', () => {
  beforeEach(() => {
    hooks.reset();
  });

  it('registers a view hook', () => {
    init();
    const result = hooks.trigger('view', 'myplugin/widget', {}, '<div>original</div>');
    expect(result).toContain('enhanced');
  });
});
```

#### DOM Interaction Tests

For modules that manipulate the DOM:

```javascript
// tests/js/dropdown.test.mjs
import { describe, it, expect, beforeEach } from 'vitest';
import { JSDOM } from 'jsdom';

describe('dropdown', () => {
  let document;

  beforeEach(() => {
    const dom = new JSDOM(`
      <div class="elgg-menu">
        <li class="elgg-menu-item-dropdown">
          <a href="#">Menu</a>
          <ul class="elgg-child-menu" style="display:none">
            <li>Item 1</li>
          </ul>
        </li>
      </div>
    `);
    document = dom.window.document;
  });

  it('toggles child menu visibility on click', async () => {
    // Import and initialize with test document
    const { initDropdown } = await import('../../views/default/myplugin/dropdown.mjs');
    initDropdown(document);

    const trigger = document.querySelector('.elgg-menu-item-dropdown > a');
    trigger.click();

    const childMenu = document.querySelector('.elgg-child-menu');
    expect(childMenu.style.display).not.toBe('none');
  });
});
```

#### Ajax Tests

For modules that make API calls:

```javascript
// tests/js/api.test.mjs
import { describe, it, expect, vi } from 'vitest';
import Ajax from '../mocks/Ajax.mjs';

describe('wall post submission', () => {
  it('sends post data to wall/status action', async () => {
    const ajax = new Ajax();
    const spy = vi.spyOn(ajax, 'action');

    await ajax.action('wall/status', {
      data: { body: 'Hello world', container_guid: 123 },
    });

    expect(spy).toHaveBeenCalledWith('wall/status', expect.objectContaining({
      data: expect.objectContaining({ body: 'Hello world' }),
    }));
  });
});
```

---
