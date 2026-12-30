# Elgg 4.x to 5.x: version-specific test-writing material (5.x+ targets)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.


Read when writing tests for a plugin targeting Elgg 5.x or later (the notes also apply to 6.x and 7.x).

### Elgg 5.x+
- `_elgg_services()->session_manager->setLoggedInUser($user)` for session
- `_elgg_services()->events` — hooks and events unified into events
- `\Elgg\Event` replaces `\Elgg\Hook`

---
