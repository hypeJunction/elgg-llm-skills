# Phase 5 - run tests

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Phase 5: RUN TESTS

### In Docker

```bash
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin && npm ci && npm run test:js"
```

### In CI (GitHub Actions)

Run the SAME Docker command CI uses locally, so green-CI == green-local (the
plain vitest unit tests don't need Elgg, but running them through the compose
`node` service keeps one execution path and matches Playwright's networked run).
Add to `.github/workflows/tests.yml`:

```yaml
  js-tests:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - run: >
          docker compose -f docker/docker-compose.yml --profile test run --rm node
          sh -c "cd /plugin && npm ci && npm run test:js"
```

### Combined with Playwright (browser-level)

```bash
# Start Elgg in Docker
docker compose -f docker/docker-compose.yml up -d

# Run Playwright tests inside Docker (shares network with Elgg + DB)
docker compose -f docker/docker-compose.yml --profile test run --rm node sh -c \
  "cd /plugin/tests/playwright && npm ci && npx playwright test"
```

**Decision guide — Vitest vs Playwright:**

| Use Vitest for | Use Playwright for |
|---------------|--------------------|
| Pure functions, data transforms | AJAX form submissions hitting real Elgg actions |
| Hook registration/triggering | CSS state class transitions after user interaction |
| Individual module logic | Third-party library integration (Dropzone, Select2, Parsley) |
| Fast iteration (no Elgg server) | Permission-dependent UI (logged in vs. out) |
| AMD/ESM import wiring | Multi-step workflows (upload → progress → success) |

---
