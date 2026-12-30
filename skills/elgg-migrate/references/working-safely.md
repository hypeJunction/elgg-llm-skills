# Working safely as an agent

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Working safely as an agent

Before starting a migration, read `references/agent-failure-modes.md`. It
covers the cross-cutting guidance that applies to every workflow in this
skill:

- **Cost of failure** — which Iron Laws are unrecoverable vs cosmetic,
  so under pressure you cut the right corners.
- **When to stop and escalate** — signals that a case isn't "keep trying"
  but "surface the block to the human."
- **Agent failure modes** — hallucinated APIs, fabricated gate results,
  cross-version knowledge leakage, and other failures invisible to the
  gates.
- **Recovery playbook** — what to do when AST rules produce broken code,
  activation fails opaquely, or a session runs out of context mid-migration.

These are the failure modes that silently ruin migrations. The gates
below won't catch them — you have to.

---
