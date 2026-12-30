# Phase 5b - Playwright behavioural patterns

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 5b: PLAYWRIGHT TESTS — BEHAVIORAL PATTERNS

**Setup:** `tests/playwright/playwright.config.ts`

```typescript
import { defineConfig } from '@playwright/test';

export default defineConfig({
  use: {
    // The Elgg container listens on port 80 inside the compose network — use the
    // bare service hostname, NOT :8080 (a wrong port here = connection refused).
    // baseURL MUST live inside use:{} (a root-level baseURL is silently ignored
    // in Playwright >=1.50). The scaffold-docker.sh stack names the service `elgg`
    // and sets ELGG_SITE_URL=http://elgg/ so post-login redirects resolve.
    baseURL: 'http://elgg',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  testDir: './tests',
  timeout: 30_000,
});
```

**Shared login helper:** `tests/playwright/helpers/login.ts`

```typescript
import { Page } from '@playwright/test';

export async function loginAsAdmin(page: Page) {
  await page.goto('/login');
  await page.fill('input[name="username"]', 'admin');
  await page.fill('input[name="password"]', 'password');
  await page.click('[type=submit]');
  await page.waitForURL(/\/dashboard/);
}
```

---

### Pattern 0: Console / pageerror smoke gate (MANDATORY for every page type)

This is the single most important JS test and the one most often missing or inert.
HTTP-status gates (curl, render golden-master) return **200 even when JS throws** —
an Elgg 7 importmap specifier that fails to resolve, or a `jQuery is not defined`,
aborts the module in the browser while the page still serves. A smoke spec that only
asserts the page loaded (or that never reads the console) catches none of it.

Every page type (home, listing, profile, profile-edit, group, admin, each form) gets
one spec that captures **both** `console` errors and uncaught `pageerror`, waits for
deferred modules to run, and asserts the real-error set is empty against an explicit
allow-list of known-benign external noise.

```typescript
// tests/playwright/tests/smoke.spec.ts
import { test, expect } from '@playwright/test';

// Known-benign noise NOT caused by the migration (external tags, PWA-manifest-under-
// basic-auth, blocked third-party requests). Keep this list short and justified.
const IGNORE = [
  /www\.googletagmanager\.com/, /web-share/, /www-widgetapi/, /youtube/,
  /1Password/, /ERR_BLOCKED_BY_CLIENT/, /manifest\.json.*40[13]/, /net::ERR_/,
];

for (const path of ['/', '/activity', '/members', '/groups/all', '/blog/all']) {
  test(`no console/page errors on ${path}`, async ({ page }) => {
    const errors: string[] = [];
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
    page.on('pageerror', (e) => errors.push(String(e)));        // uncaught throws / module-resolution

    await page.goto(path);
    await page.waitForTimeout(1500);                            // let deferred ES modules execute

    const real = errors.filter((e) => !IGNORE.some((re) => re.test(e)));
    expect(real, `console/page errors on ${path}:\n${real.join('\n')}`).toEqual([]);
  });
}
```

Gotchas that make this gate silently pass when it shouldn't:
- **Forgetting `pageerror`.** "Failed to resolve module specifier …" arrives as a
  `pageerror`, not always a `console` message. Capture both.
- **No wait.** ES modules are deferred; assert after a `waitForTimeout`/`waitForLoadState`
  or the page reports clean before any module ran.
- **Over-broad allow-list.** A regex like `/.*/` or `/elgg/` neuters the gate. Each
  entry must name a specific external/benign source.
- **Walled-garden sites** 404 most content anonymously — log in (helper below) so the
  authenticated page types are actually exercised.

---

### Pattern A: State class transitions

When JS adds/removes CSS classes in response to events, test the class directly.

```typescript
// tests/playwright/tests/validation.spec.ts
import { test, expect } from '@playwright/test';
import { loginAsAdmin } from '../helpers/login';

test('shows inline error when required field is empty', async ({ page }) => {
  await loginAsAdmin(page);
  await page.goto('/path/to/form-page');

  // Submit without filling required field
  await page.click('[type=submit]');

  // Field row should have error class
  const field = page.locator('.elgg-field').filter({ has: page.locator('[name="title"]') });
  await expect(field).toHaveClass(/elgg-field-has-errors/);

  // Error message list should be visible
  await expect(field.locator('.elgg-field-feedback')).toBeVisible();
  await expect(field.locator('.elgg-field-feedback li')).toContainText(['required']);
});

test('clears error class when field is corrected', async ({ page }) => {
  await loginAsAdmin(page);
  await page.goto('/path/to/form-page');

  await page.click('[type=submit]');
  const field = page.locator('.elgg-field').filter({ has: page.locator('[name="title"]') });
  await expect(field).toHaveClass(/elgg-field-has-errors/);

  await page.fill('[name="title"]', 'Valid title');
  await page.locator('[name="title"]').blur();
  await expect(field).not.toHaveClass(/elgg-field-has-errors/);
});
```

---

### Pattern B: AJAX form submission lifecycle

For plugins that intercept form submit with JS (e.g. hypeajax-style forms):

```typescript
// tests/playwright/tests/ajax-form.spec.ts
import { test, expect } from '@playwright/test';

test('submit button is disabled during AJAX request', async ({ page }) => {
  await page.goto('/path/to/ajax-form');

  // Intercept the action to delay response
  await page.route('**/action/myplugin/save', async (route) => {
    await new Promise(r => setTimeout(r, 500));
    await route.fulfill({ json: { status: 0, value: {} } });
  });

  const btn = page.locator('[type=submit]');
  await page.fill('[name="body"]', 'Test content');
  await btn.click();

  // Button should be disabled mid-flight
  await expect(btn).toBeDisabled();

  // After response, button re-enables
  await expect(btn).toBeEnabled({ timeout: 2000 });
});

test('success callback runs and updates UI', async ({ page }) => {
  await page.goto('/path/to/ajax-form');

  await page.route('**/action/myplugin/save', (route) =>
    route.fulfill({ json: { status: 0, value: { guid: 42 } } })
  );

  await page.fill('[name="body"]', 'Hello world');
  await page.click('[type=submit]');

  // Expect success feedback (class, message, or redirect)
  await expect(page.locator('.elgg-system-messages')).toContainText('saved');
});

test('error response shows system error message', async ({ page }) => {
  await page.goto('/path/to/ajax-form');

  await page.route('**/action/myplugin/save', (route) =>
    route.fulfill({ json: { status: -1, messages: { errors: ['Permission denied'] } } })
  );

  await page.fill('[name="body"]', 'Hello');
  await page.click('[type=submit]');

  await expect(page.locator('.elgg-system-messages')).toContainText('Permission denied');
});
```

---

### Pattern C: File upload with progress

For plugins using Dropzone or similar:

```typescript
// tests/playwright/tests/file-upload.spec.ts
import { test, expect } from '@playwright/test';
import path from 'path';

test('file upload shows progress then success class', async ({ page }) => {
  await page.goto('/path/to/upload-page');

  // Set input file (works even with hidden inputs when Dropzone is active)
  const dropzone = page.locator('.elgg-dropzone');
  await expect(dropzone).toBeVisible();

  // Use setInputFiles on the hidden fallback input
  await page.setInputFiles('input[type=file]', path.join(__dirname, '../fixtures/test-image.jpg'));

  // Progress bar should appear
  const preview = page.locator('.dz-preview').first();
  await expect(preview).toBeVisible();

  // Wait for success class (Dropzone adds this after server confirms)
  await expect(preview).toHaveClass(/elgg-dropzone-success/, { timeout: 10_000 });

  // File name should appear in preview
  await expect(preview.locator('.dz-filename')).toContainText('test-image');
});

test('failed upload shows error class and message', async ({ page }) => {
  await page.route('**/action/dropzone/**', (route) =>
    route.fulfill({ status: 500, body: 'Server error' })
  );

  await page.goto('/path/to/upload-page');
  await page.setInputFiles('input[type=file]', path.join(__dirname, '../fixtures/test-image.jpg'));

  const preview = page.locator('.dz-preview').first();
  await expect(preview).toHaveClass(/elgg-dropzone-error/, { timeout: 5_000 });
  await expect(preview.locator('.dz-error-message')).toBeVisible();
});

test('remove button deletes the file', async ({ page }) => {
  await page.goto('/path/to/upload-page');
  await page.setInputFiles('input[type=file]', path.join(__dirname, '../fixtures/test-image.jpg'));

  const preview = page.locator('.dz-preview').first();
  await expect(preview).toHaveClass(/elgg-dropzone-success/, { timeout: 10_000 });

  // Click remove
  await preview.locator('.dz-remove').click();
  await expect(preview).not.toBeAttached();
});
```

---

### Pattern D: Dynamic content loading (placeholders / lazy views)

For plugins that render `data-src` placeholders and load content via AJAX:

```typescript
// tests/playwright/tests/placeholder.spec.ts
import { test, expect } from '@playwright/test';

test('placeholder loads deferred view content', async ({ page }) => {
  await page.goto('/path/to/page-with-placeholder');

  // Initially shows a loading spinner or nothing
  const placeholder = page.locator('[data-src*="_deferred/"]').first();
  await expect(placeholder).toBeVisible();

  // Wait for content to load (JS replaces placeholder with real HTML)
  await expect(placeholder).not.toHaveAttribute('data-src', { timeout: 5_000 });

  // Actual content should be present
  await expect(page.locator('.myplugin-widget-content')).toBeVisible();
});

test('deferred view does not make duplicate requests', async ({ page }) => {
  const requests: string[] = [];
  page.on('request', (req) => {
    if (req.url().includes('_deferred')) requests.push(req.url());
  });

  await page.goto('/path/to/page-with-placeholder');
  await page.waitForTimeout(2000);

  // Count unique deferred URLs — should load each only once
  const unique = new Set(requests);
  expect(requests.length).toBe(unique.size);
});
```

---

### Pattern E: Autocomplete / select2 inputs

For plugins that enhance `<select>` elements with Select2 or similar:

```typescript
// tests/playwright/tests/autocomplete.spec.ts
import { test, expect } from '@playwright/test';

test('typing in autocomplete fetches and shows results', async ({ page }) => {
  await page.goto('/path/to/form-with-autocomplete');

  // Click the Select2 container to open
  await page.click('.select2-container');

  // Type in the search field that Select2 creates
  await page.fill('.select2-search__field', 'admin');

  // Mock or wait for AJAX results
  await expect(page.locator('.select2-results__option')).toHaveCount({ minimum: 1 }, { timeout: 3_000 });

  // Select first result
  await page.locator('.select2-results__option').first().click();

  // The underlying <select> should have the value set
  const selectValue = await page.locator('select[name="user_guid"]').inputValue();
  expect(selectValue).not.toBe('');
});

test('selected item renders with icon if provided', async ({ page }) => {
  await page.route('**/path/to/autocomplete/source*', (route) =>
    route.fulfill({
      json: [{ id: 1, text: 'Admin User', icon: '/path/to/avatar.jpg' }]
    })
  );

  await page.goto('/path/to/form-with-autocomplete');
  await page.click('.select2-container');
  await page.fill('.select2-search__field', 'Ad');
  await page.locator('.select2-results__option').first().click();

  // Rendered selection should contain an image
  await expect(page.locator('.select2-selection .select-img')).toBeVisible();
});
```

---

### Pattern F: Toggle visibility / show-hide UI

For plugins with toggler buttons (attachments, collapsible panels, drawers):

```typescript
// tests/playwright/tests/toggle.spec.ts
import { test, expect } from '@playwright/test';

test('attachments panel is hidden by default', async ({ page }) => {
  await page.goto('/path/to/post-form');
  await expect(page.locator('.attachments-form')).toBeHidden();
});

test('toggler button shows the attachments panel', async ({ page }) => {
  await page.goto('/path/to/post-form');
  await page.click('.attachments-toggler');
  await expect(page.locator('.attachments-form')).toBeVisible();
});

test('form reset hides the attachments panel again', async ({ page }) => {
  await page.goto('/path/to/post-form');
  await page.click('.attachments-toggler');
  await expect(page.locator('.attachments-form')).toBeVisible();

  await page.click('[type=reset]');
  await expect(page.locator('.attachments-form')).toBeHidden();
});
```

---

### Pattern G: Permission-dependent UI

For plugins that show/hide UI based on login state or capabilities:

```typescript
// tests/playwright/tests/permissions.spec.ts
import { test, expect } from '@playwright/test';
import { loginAsAdmin } from '../helpers/login';

test('action buttons hidden for guests', async ({ page }) => {
  // No login — guest session
  await page.goto('/path/to/content');
  await expect(page.locator('.elgg-menu-entity .elgg-menu-item-edit')).not.toBeVisible();
});

test('edit button visible for content owner', async ({ page }) => {
  await loginAsAdmin(page);
  await page.goto('/path/to/content');
  await expect(page.locator('.elgg-menu-entity .elgg-menu-item-edit')).toBeVisible();
});
```

---

### Pattern H: Elgg system messages

Every AJAX action in Elgg surfaces feedback through `elgg.system_message()` / `elgg.register_error()`. Test these for any action-based workflow:

```typescript
// Check for success system message
await expect(page.locator('.elgg-system-messages .elgg-message-success')).toBeVisible({ timeout: 5_000 });

// Check for error system message
await expect(page.locator('.elgg-system-messages .elgg-message-error')).toBeVisible({ timeout: 5_000 });
```

---

### Playwright test file structure

```
<plugin>/
  tests/
    playwright/
      playwright.config.ts
      package.json          # copy templates/playwright/package.json
      package-lock.json     # copy templates/playwright/package-lock.json — COMMIT IT
      helpers/
        login.ts            # loginAsAdmin(), loginAsUser()
      fixtures/
        test-image.jpg      # Small test file for upload tests
        test-doc.pdf
      tests/
        validation.spec.ts  # Form validation state classes
        ajax-form.spec.ts   # AJAX submit lifecycle
        file-upload.spec.ts # Dropzone/upload flows
        toggle.spec.ts      # Show/hide UI panels
        permissions.spec.ts # Guest vs owner visibility
```

### Playwright test coverage checklist

- [ ] Every CSS state class that JS toggles is tested (success, error, loading, active, hidden)
- [ ] Every AJAX action has: pending state, success path, error path
- [ ] Every toggler has: initial state, after click, after reset
- [ ] File upload has: progress, success class, error class, removal
- [ ] Autocomplete has: typing triggers results, selection updates hidden input
- [ ] Permission-gated UI tested as both guest and authenticated user
- [ ] System messages tested for all action outcomes
- [ ] `data-*` driven initialization tested (element has attribute → JS activates)

---
