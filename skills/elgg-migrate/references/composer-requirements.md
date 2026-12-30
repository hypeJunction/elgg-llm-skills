# Composer requirements per migration branch

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Composer Requirements Per Migration Branch

When generating or updating `composer.json` on a migrate branch, these are the
REQUIRED constraints. Do not deviate.

| Branch | `elgg/elgg` | `php` | Docker PHP |
|--------|-------------|-------|-----------|

Also required: `"composer/installers": "^2.0"`.

After setting these, run `verify-plugin-branches.py` to confirm.

---
