# Staging preview before cutover

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Staging preview before cutover (real data, isolated)

Stand up the migrated site beside the live one **before** DNS cutover, populated with
real prod data, to eyeball it. Rehearse on ANONYMIZED prod data, not raw PII:

- **Build an anonymized seed** with `bin/build-anon-seed.sh --dump <prod-2x.sql.gz>`.
  It restores the dump in a throwaway mysql:5.7, applies
  `references/anonymize-elgg2x.sql` (scrub PII, drop session/auth tables), and — the
  load-bearing part — encodes three footguns that each silently broke a real
  migration: (A) a blanket metastring scrub clobbers login flags (`validated`/`admin`/
  `banned`) → uservalidationbyemail blocks EVERY user, so those names are excluded;
  (B) `password_hash` is reset to a known `dev` bcrypt so users can actually log in;
  (C) `__site_secret__` is re-seeded because Elgg 3.x+ BootService HARD-THROWS on an
  empty secret, killing every chain tier past 2.x. The script fails if (A)/(B) trip.
  Log in on the preview as any `user_<guid>` / password `dev`. Copy the SQL and edit
  it for site-specific tables/plugins — but keep the login + site-secret sections.

- **The migration chain migrates the DB only.** The Elgg dataroot (avatars/uploads)
  is GUID-bucketed and version-stable across 2.x→7.x, so deploy the **prod dataroot
  directly** (`tar --strip-components=1` to drop the `elgg-data/` wrapper) — don't
  expect the chain to carry it. After loading, rewrite the `__site_secret_wwwroot`/
  `path` datalists to the preview URL/dataroot path.
- **EOL host with no native PHP 8?** Ship a single Docker container (code baked into
  the image, dataroot bind-mounted), bound to `127.0.0.1:<port>`, fronted by the
  existing nginx. Never `rm -rf` a bind-mounted path from inside the container.
- **Serve at a subpath** (`/forum-7.x/`) via an nginx **strip-prefix reverse proxy**:
  `location ^~ /forum-7.x/ { proxy_pass http://127.0.0.1:<port>/; }` (trailing slash
  strips the prefix), forward the real `Host` so Elgg's host-check passes and it
  emits `/forum-7.x/`-prefixed URLs from `wwwroot`. Basic-auth the location for PII.
- **Smoke it in a real browser, not just curl.** HTTP 200 hides JS/importmap failures
  (see `elgg-migrate/references/migration-lessons.md`). Assert `console.error` +
  `pageerror` empty per page type. Walled-garden sites need a login to reach content.

---
