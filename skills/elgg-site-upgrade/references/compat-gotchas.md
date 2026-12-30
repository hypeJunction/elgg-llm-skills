# Known compatibility gotchas

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Known compatibility gotchas by version transition

These recur across codebases. Check for them early — they cause site-wide
500s that block all other diagnostic work.

### Global function calls inside PHP namespaces

Any Elgg helper function called from within a `namespace Foo\Bar { ... }`
block requires the global-namespace `\` prefix, or PHP resolves it as
`Foo\Bar\function_name()` and throws `Call to undefined function`.

```php
// Wrong inside namespace Acme\DBExplorer
$locale = get_current_language();        // → Acme\DBExplorer\get_current_language() — FATAL

// Correct
$locale = \get_current_language();
```

### CSS that breaks css-crush v2.4

Certain CSS constructs (complex selectors, vendor prefixes on variables)
cause css-crush v2.4 to silently emit an empty stylesheet when CSS views are
extended via `elgg_extend_view('css/elgg', ...)`. The site loads but has no
styles.

**Fix:** Serve those stylesheets as external files, not through the
simplecache pipeline:
```php
// Instead of:
elgg_extend_view('css/elgg', 'css/theme/custom.css', 999);

// Use:
elgg_register_css('theme.custom', '/mod/my_theme/views/default/css/theme/custom.css');
elgg_load_css('theme.custom');
```

Verify the fix: check that `elgg.css` from simplecache is > 1 KB after a
cache flush.
