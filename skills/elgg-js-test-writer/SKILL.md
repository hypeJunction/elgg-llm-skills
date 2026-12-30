---
name: elgg-js-test-writer
description: >
  Use when writing JavaScript tests for Elgg plugins, testing AMD or ES modules,
  or setting up Vitest/Playwright for Elgg JS code.
---

# elgg-js-test-writer

Write JavaScript tests for Elgg plugin modules (Vitest for units, Playwright for browser behaviour), for AMD (2.x-5.x) and ES-module (6.x, 7.x) plugins. Elgg has no built-in JS test framework; the plugin brings its own. Usage: `/elgg-js-test-writer <plugin-path> [--elgg-version=6.x]`.

**Linear knowledge rule:** read only the module-system file matching the target Elgg version.

## Workflow (each step links to its detail)

0. Understand the module system per version: [background](references/background.md), [version-differences](references/version-differences.md), [skill-layout](references/skill-layout.md)
1. Scan the plugin for JS, CSS-state and view test targets: [phase-1-scan](references/phase-1-scan.md)
2. Set up the Vitest framework (AMD shim or ESM): [phase-2-framework](references/phase-2-framework.md) plus the step file below
3. Create the Elgg mocks: [phase-3-mocks](references/phase-3-mocks.md)
4. Write tests (logic, hooks, DOM, Ajax): [phase-4-write-tests](references/phase-4-write-tests.md)
5. Run in Docker and CI: [phase-5-run-tests](references/phase-5-run-tests.md), [docker-verification](references/docker-verification.md)
6. Playwright behavioural patterns (console/pageerror smoke gate is mandatory): [playwright-patterns](references/playwright-patterns.md)
7. Templates and coverage checklist: [file-templates](references/file-templates.md)

## To write tests for target version X read exactly these files

| Target Elgg | Files |
|-------------|-------|
| 2.x to 5.x (AMD, `.js`) | [steps/2x-to-5x-amd.md](references/steps/2x-to-5x-amd.md) |
| 6.x (ES modules, `.mjs`) | [steps/5x-to-6x-esm.md](references/steps/5x-to-6x-esm.md) |
| 7.x (ES modules, importmap) | [steps/5x-to-6x-esm.md](references/steps/5x-to-6x-esm.md), [steps/6x-to-7x.md](references/steps/6x-to-7x.md) |
| Migrating JS 5.x to 6.x | [steps/2x-to-5x-amd.md](references/steps/2x-to-5x-amd.md) and [steps/5x-to-6x-esm.md](references/steps/5x-to-6x-esm.md) |

## Hard rules

1. JS tests run inside containers (Docker), never on the host.
2. Every page type gets a console/pageerror smoke gate in Playwright (Pattern 0).
3. Match the module system to the Elgg version: AMD up to 5.x, ES modules from 6.x.
4. On 7.x, jQuery is a deferred ESM module and `elgg/i18n` has only a default export; assert no unresolved import specifier.
5. Test behaviour (state classes, Ajax lifecycle, DOM), not implementation.
