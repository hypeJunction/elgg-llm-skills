# Harden PHP and JS/CSS dependencies

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Harden PHP dependencies

Once the site is on the latest Elgg version, upgrade PHP dependencies one
at a time. Doing this per-package (rather than `composer update`) is the
only way to isolate which bump broke what — and it will break things.

The principle: risk-order the upgrades and test after every single one.

A reasonable risk order, lowest to highest:

1. Dev dependencies (phpunit, code sniffers, faker)
2. Utility libraries (monolog, symfony/var-dumper)
3. Mail/HTTP (laminas/laminas-mail, guzzlehttp/guzzle)
4. Image processing (imagine/imagine)
5. Template/view (michelf/php-markdown, css-crush)
6. Database (doctrine/dbal) — **high risk**, test thoroughly
7. Framework (symfony/*, php-di/php-di) — **high risk**
8. Elgg patch updates (elgg/elgg within same major)

The per-package loop: check what will change with `composer update <pkg>
--dry-run`, read the package changelog, apply the update, run the full test
suite (PHPUnit + Playwright), commit if green. If tests break, read the
changelog, fix the calling code, and commit the fix together with the
dependency bump so the diff tells one story. When the fix is too complex
for the scope, pin the package and file an issue for later.

Tests must pass after each individual upgrade. That's the gate — resist the
urge to batch "just two small ones."

## Harden JS/CSS dependencies

Same principle as PHP deps, applied to the npm-asset and bower-asset
packages that Elgg manages via composer. List with `composer show | grep
"npm-asset\|bower-asset"` inside the Elgg container. Upgrade one at a time,
run PHPUnit, run JS unit tests (if the plugin has them), run the Playwright
E2E suite (which is the most likely to catch browser-side regressions),
check `error.log` for JS console noise, then commit.

A reasonable risk order for the common Elgg JS stack:

1. normalize.css (pure reset, very safe)
2. sprintf-js (utility)
3. cropperjs / jquery-cropper
4. jquery-colorbox (check for API changes)
5. jquery-ui (**medium risk** — widgets may use deprecated methods)
6. jQuery (**high risk** — major versions have breaking changes)
7. tagify (**high risk** — custom component, API churn)

Plugins with their own `package.json` go through the same loop run from the
`node` profile container, not the host.

For CSS dependencies (css-crush), the only reliable check is flushing
simplecache (`elgg_invalidate_caches()` via `docker compose exec elgg php
-r`) and verifying the rendered stylesheet is non-empty again.

Before starting this phase, make sure there's JS test coverage in place —
`/elgg-js-test-writer` is the right tool. Without it, JS regressions are
only caught by the Playwright suite, which is slow and doesn't pinpoint the
broken module.
