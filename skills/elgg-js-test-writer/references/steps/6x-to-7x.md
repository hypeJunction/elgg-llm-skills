# Elgg 6.x to 7.x: 7.x JS gotchas

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

Read with `5x-to-6x-esm.md` (7.x is still ES modules). See also `../../../elgg-migrate/references/elgg7-verification-and-gotchas.md` if present in your install.

**7.x JS gotchas** (still ESM, but tighter — cover these in tests): jQuery is a
DEFERRED ESM module, no longer a global — `import $ from 'jquery'` and expose
`window.jQuery`/`$` before dependent code (bare `jQuery(`/`window.jQuery` throws).
`elgg/i18n` has a DEFAULT export only — `import i18n from 'elgg/i18n'`, not
`import { echo }`. ESM importmap specifiers are the full view path minus `.mjs`
(no `js/` strip); an unmapped specifier throws "Failed to resolve module
specifier". A Playwright/console assertion of "no pageerror, no unresolved
specifier" per page is the 7.x front-end gate.
