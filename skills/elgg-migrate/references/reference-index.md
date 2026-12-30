# Reference material index

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Reference material

Pulled out of this file to keep it scannable. Load when you need it:

| File | When to read |
|------|--------------|
| `references/breaking-changes.md` | Before starting a version step — version-specific breaking changes, plugin architecture evolution (2.x through 6.x), per-step migration checklists |
| `references/common-mistakes.md` | When activation fails or a gate regresses — lookup table of 60+ observed mistakes and their fixes |
| `references/migration-failure-catalog.md` | When a `--verify` finding needs interpretation, or to see which failure classes have `gate: NO` (not yet auto-caught) — per-step catalog of every failure class → detection signature → fix → gate status |
| `references/elgg-plugin-php-generation.md` | During 3→4 migrations — how the `GenerateElggPluginPhp` rule works, what it extracts automatically vs what needs a Bootstrap class, correct handler signatures |
| `references/agent-failure-modes.md` | At the start of every session — cost of failure, escalation criteria, agent failure modes, recovery playbook |
| `references/git-hygiene.md` | Before every commit — ready-to-paste `.gitignore` for plugins and Elgg sites, plus migration-specific pitfalls that put junk in history |
