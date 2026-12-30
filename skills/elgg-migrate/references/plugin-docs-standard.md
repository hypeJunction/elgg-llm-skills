# Plugin docs standard

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Plugin docs standard

Every plugin should have a clean, up-to-date `README.md` with a single correct Elgg version badge,
a one-line tagline, features list, and installation instructions.

### Template

`templates/README.md.tpl` — canonical README template. Placeholders:
`{{NAME}}`, `{{ELGG_VERSION}}`, `{{REPO_SLUG}}`, `{{TAGLINE}}`, `{{FEATURES}}`, `{{COMPATIBILITY_TABLE}}`, `{{LICENSE}}`.

The `## Compatibility` section lists which plugin version targets which Elgg major version. On each migration step, prepend a new row with `current` and the derived Elgg version (e.g. `7.x`). Older rows remain for historical reference. Example:

```markdown
## Compatibility

| Plugin version | Elgg version |
|---|---|
| current | 7.x |
| 3.x | 6.x |
| 2.x | 5.x |
```

### Scripts

Both scripts are path-agnostic and take a plugin directory as the only required argument.

**`bin/audit-plugin-docs.sh <plugin-path>`** — read-only reporter. Checks:
- README.md present (case-insensitive)
- Elgg badge present, exactly one, correct version (derived from `elgg/elgg` constraint in composer.json)
- `## Compatibility` section present in README.md
- `composer.json` description non-empty, `elgg/elgg` in `require`
- `manifest.xml` `<description>` non-empty (if manifest exists)
- old-domain references (from config `domains.old`, excluding vendor/, node_modules/, .git/)
- Donation/sponsor CTAs (`paypal.me`, `patreon.com`, `ko-fi.com`, `buymeacoffee`, "Support the development", "Buy me a")

Exits non-zero when any issue is found — suitable for gating per-plugin PRs in CI.

```bash
bin/audit-plugin-docs.sh "$PLUGINS_SOURCE/myplugin"
```

**`bin/fix-plugin-docs.sh <plugin-path> [--apply]`** — semi-auto fixer. Dry-run by default.
- Derives correct badge from `elgg/elgg` constraint
- Replaces old-domain URLs → `https://github.com/<github_org>/<repo-slug>` (both from config)
- Strips donation/sponsor CTAs
- Collapses duplicate/stale Elgg badges to the single correct one
- Appends a starter `## Compatibility` section if one is missing (uses derived Elgg version)

Does **not** generate the tagline, features, or full compatibility history — those require human input.

```bash
bin/fix-plugin-docs.sh "$PLUGINS_SOURCE/myplugin"          # preview
bin/fix-plugin-docs.sh "$PLUGINS_SOURCE/myplugin" --apply  # write
```
