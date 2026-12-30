# Document the result, README, Phase 3 finalize

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

#### Document the result

After all gates pass, generate or update `ARCHITECTURE.md` in the plugin
root. This is the second-most valuable output of the migration after the
code itself — future migrations and future developers rely on it. Cover:

- **Plugin summary** — what it does, its entity types and subtypes
- **Directory structure** — current layout matching target-version conventions
- **Registered hooks/events** — all handlers declared in elgg-plugin.php
- **Routes, entities, actions, views** — what's exposed and where
- **Dependencies** — other plugins this plugin relies on
- **Seeding** — name of the `Seed` subclass and what it seeds; if the plugin ships no seeder, one sentence explaining why (no entity surface)
- **Migration notes** — what changed in this version step, known issues, workarounds

Update `CHANGELOG.md` with a human-readable summary of the version bump.
Commit: `git commit -m "docs: add plugin architecture summary for Elgg {TARGET}.x"`.

### Phase 3: Finalize

Review the branch history for a coherent story (each commit should stand on
its own), run `--security` one last time on the final state, and generate a
report. The acceptance gates at the top of this skill list everything that
must be true before closing the beads issue — verify each one explicitly.

---
