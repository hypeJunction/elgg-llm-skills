# Phase 3.5 - Playwright tests

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### Phase 3.5: WRITE PLAYWRIGHT TESTS

Playwright tests verify UI features end-to-end against a running Elgg instance in Docker. They assert both **UI state** (elements visible, text content, navigation) and **database state** (entities created, metadata set, relationships formed).

#### Test structure

```
<plugin>/tests/
  playwright/
    playwright.config.ts
    package.json
    tests/
      <feature>.spec.ts
    helpers/
      elgg.ts           # Elgg-specific helpers (login, DB queries, etc.)
```

#### Playwright config

```typescript
// tests/playwright/playwright.config.ts
import { defineConfig } from '@playwright/test';

// In Docker: ELGG_BASE_URL=http://elgg (container networking)
// On host (not recommended): ELGG_BASE_URL=http://localhost:8480
export default defineConfig({
  testDir: './tests',
  timeout: 30000,
  use: {
    baseURL: process.env.ELGG_BASE_URL || 'http://elgg',
    ignoreHTTPSErrors: true,
  },
  // Sequential — tests may share DB state
  workers: 1,
  projects: [{ name: 'chromium', use: { browserName: 'chromium' } }],
});
```

**CRITICAL Playwright notes:**
- Tests run inside the `node` Docker service, NOT on the host machine
- Default base URL is `http://elgg` (Docker container networking)
- DB host is `db` on port `3306` (internal Docker networking, not host-mapped ports)
- Use `workers: 1` — parallel workers cause DB race conditions with shared Elgg state
- Environment variables (`ELGG_BASE_URL`, `ELGG_DB_HOST`, etc.) are set in docker-compose.yml

#### Elgg helpers

```typescript
// tests/playwright/helpers/elgg.ts
import { Page, expect } from '@playwright/test';
import mysql from 'mysql2/promise';

// In Docker: node container connects to db service directly on port 3306
// Environment variables are set in docker-compose.yml node service
const DB_CONFIG = {
  host: process.env.ELGG_DB_HOST || 'db',
  port: Number(process.env.ELGG_DB_PORT || 3306),
  user: process.env.ELGG_DB_USER || 'elgg',
  password: process.env.ELGG_DB_PASS || 'elgg',
  database: process.env.ELGG_DB_NAME || 'elgg',
};

export async function loginAs(page: Page, username: string, password: string = process.env.ELGG_ADMIN_PASSWORD || 'admin12345') {
  await page.goto('/login');
  const form = page.locator('.elgg-module-aside, form.elgg-form-login').first();
  await form.locator('input[name="username"]').fill(username);
  await form.locator('input[name="password"]').fill(password);
  await form.locator('button[type="submit"]').click();
  await page.waitForURL(url => !url.toString().includes('/login'));
}

export async function queryDb(sql: string, params: any[] = []) {
  const conn = await mysql.createConnection(DB_CONFIG);
  const [rows] = await conn.execute(sql, params);
  await conn.end();
  return rows;
}

export async function getEntity(guid: number) {
  return queryDb(
    'SELECT * FROM elgg_entities WHERE guid = ?', [guid]
  );
}

export async function getEntitiesBySubtype(subtype: string, ownerGuid?: number) {
  let sql = 'SELECT * FROM elgg_entities WHERE subtype = ?';
  const params: any[] = [subtype];
  if (ownerGuid) {
    sql += ' AND owner_guid = ?';
    params.push(ownerGuid);
  }
  return queryDb(sql, params);
}

export async function getMetadata(entityGuid: number, name: string) {
  return queryDb(
    'SELECT * FROM elgg_metadata WHERE entity_guid = ? AND name = ?',
    [entityGuid, name]
  );
}

export async function getRelationship(guid_one: number, relationship: string, guid_two: number) {
  return queryDb(
    'SELECT * FROM elgg_entity_relationships WHERE guid_one = ? AND relationship = ? AND guid_two = ?',
    [guid_one, relationship, guid_two]
  );
}

// Direct DB insert — avoids Elgg session/auth requirements in tests.
// Does NOT include site_guid (removed in 4.x) and supplies value_type (NOT NULL in 4.x).
export async function createTestObject(ownerGuid: number, subtype: string, title: string, description: string): Promise<number> {
  const conn = await mysql.createConnection(DB_CONFIG);
  try {
    const [result]: any = await conn.execute(
      `INSERT INTO elgg_entities (type, subtype, owner_guid, container_guid, access_id, time_created, time_updated, enabled)
       VALUES ('object', ?, ?, ?, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'yes')`,
      [subtype, ownerGuid, ownerGuid]
    );
    const guid = result.insertId;
    await conn.execute(
      `INSERT INTO elgg_metadata (entity_guid, name, value, value_type, time_created)
       VALUES (?, 'title', ?, 'text', UNIX_TIMESTAMP()), (?, 'description', ?, 'text', UNIX_TIMESTAMP())`,
      [guid, title, guid, description]
    );
    return guid as number;
  } finally {
    await conn.end();
  }
}

export async function deleteEntity(guid: number) {
  const conn = await mysql.createConnection(DB_CONFIG);
  try {
    await conn.execute('DELETE FROM elgg_metadata WHERE entity_guid = ?', [guid]);
    await conn.execute('DELETE FROM elgg_entities WHERE guid = ?', [guid]);
  } finally {
    await conn.end();
  }
}
```

#### Test patterns

**Form submission — assert UI + database:**
```typescript
import { test, expect } from '@playwright/test';
import { loginAs, getEntitiesBySubtype, getMetadata } from '../helpers/elgg';

test.describe('Blog plugin', () => {
  test('create blog post via form', async ({ page }) => {
    await loginAs(page, 'testuser');
    await page.goto('/blog/add');

    // Fill form
    await page.fill('input[name="title"]', 'Test Blog Post');
    await page.fill('textarea[name="description"]', 'This is test content');
    await page.selectOption('select[name="status"]', 'published');
    await page.click('button[type="submit"]');

    // Assert UI: redirected to blog view
    await expect(page).toHaveURL(/\/blog\/view\//);
    await expect(page.locator('h1, .elgg-heading-main')).toContainText('Test Blog Post');

    // Assert database: entity created with correct metadata
    const entities = await getEntitiesBySubtype('blog');
    const blog = entities[entities.length - 1];
    expect(blog).toBeTruthy();
    expect(blog.type).toBe('object');

    const status = await getMetadata(blog.guid, 'status');
    expect(status[0]?.value).toBe('published');
  });
});
```

**Listing page — assert items render:**
```typescript
test('blog listing shows posts', async ({ page }) => {
  await loginAs(page, 'testuser');
  await page.goto('/blog/all');

  // Assert UI: list renders with items
  await expect(page.locator('.elgg-list')).toBeVisible();
  const items = page.locator('.elgg-list > .elgg-item');
  await expect(items).toHaveCount.greaterThan(0);

  // Assert pagination if enough items
  const pagination = page.locator('.elgg-pagination');
  // (only assert if expected)
});
```

**Permissions — test as different users:**
```typescript
test('non-owner cannot edit post', async ({ page }) => {
  // Login as owner, create post, get URL
  await loginAs(page, 'owner_user');
  await page.goto('/blog/add');
  await page.fill('input[name="title"]', 'Owner Only Post');
  await page.fill('textarea[name="description"]', 'Content');
  await page.click('button[type="submit"]');
  const postUrl = page.url();
  const editUrl = postUrl.replace('/view/', '/edit/');

  // Login as different user, try to access edit page
  await loginAs(page, 'other_user');
  const response = await page.goto(editUrl);

  // Assert: forbidden or redirected
  expect([403, 302]).toContain(response?.status() ?? 0);
});
```

**AJAX interactions — assert UI update + DB:**
```typescript
test('like button updates UI and database', async ({ page }) => {
  await loginAs(page, 'testuser');
  await page.goto('/blog/all');

  // Click like on first item
  const likeButton = page.locator('.elgg-item').first().locator('.elgg-button-like');
  await likeButton.click();

  // Assert UI: button state changed
  await expect(likeButton).toHaveClass(/elgg-state-active/);

  // Assert database: annotation created
  // (get entity guid from DOM data attribute or URL)
});
```

**Admin pages — assert render:**
```typescript
test('admin settings page renders', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/plugin_settings/<plugin-id>');

  // Assert: page renders without error
  await expect(page.locator('.elgg-form-settings')).toBeVisible();
  await expect(page.locator('.elgg-system-messages .elgg-message-error')).toHaveCount(0);
});
```
