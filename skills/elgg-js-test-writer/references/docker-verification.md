# Container infrastructure

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Container Infrastructure

All JS test operations run inside Docker containers via the `node` service.

```bash
# Run Vitest (JS unit tests)
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin && npm ci && npm run test:js"

# Run Vitest in watch mode
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin && npm ci && npm run test:js:watch"

# Interactive shell for debugging
docker compose -f docker/docker-compose.yml --profile test run --rm node bash

# Combined with Playwright (browser-level)
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin/tests/playwright && npm ci && npx playwright test"
```

`npm ci` **requires a committed `package-lock.json`** — it exits with `ENOENT` when
there is none. Copy both files from this skill before the first run, and commit them:

```bash
cp <skill>/templates/playwright/package.json      <plugin>/tests/playwright/
cp <skill>/templates/playwright/package-lock.json <plugin>/tests/playwright/
```

`@playwright/test` is pinned to an exact `1.49.0` — **not** `^1.x`. It must match the
browser build baked into the `node` service image
(`mcr.microsoft.com/playwright:v1.49.0-noble`); a floating range silently installs a
client newer than the browsers in the image. If you bump one, bump the other.

The `node` service uses the official Playwright Docker image (includes Node.js 20).
The plugin's source directory is mounted at `/plugin` inside the node container via the per-plugin `docker/docker-compose.yml`.

---
