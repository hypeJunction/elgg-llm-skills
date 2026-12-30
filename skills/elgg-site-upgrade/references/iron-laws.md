# Iron Laws (full text)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Iron Laws (strict — do not improvise)

These are the four rules that make site upgrades recoverable. Violate any
one and a bad upgrade stops being a rollback and becomes a restoration.

1. **ONE MAJOR VERSION AT A TIME.** Upgrade 2.x→3.x, then 3.x→4.x, and so on.
   Skipping versions means skipping the upgrade scripts that migrate schema
   and data — the site will appear to work and then fail weeks later when
   something touches an un-migrated table.
2. **LATEST MINOR BEFORE JUMPING MAJOR.** From 2.3.x you can start on 3.x;
   from 2.0.x you cannot. Minor releases contain the compatibility shims
   that make the major jump safe.
3. **THE DATA UPGRADES MUST ACTUALLY RUN.** `elgg-cli upgrade` executes only the
   SYSTEM upgrades and silently skips every asynchronous `Elgg\Upgrade\Batch`.
   Use `elgg-cli upgrade all -n -f` at EVERY tier, and assert zero pending
   `elgg_upgrade` entities before moving to the next one. Skip this and the
   upgrades pile up until a later Elgg release deletes their class — at which
   point the work they were carrying is unreachable forever. On bodyology that
   cost 85 pages and every discussion reply on the site. See "Finish the
   upgrades Elgg deleted" below.
4. **PREPARE COMPLETELY BEFORE EXECUTING.** Part A (prepare) must produce a
   fully tested migration branch before Part B (execute) touches production.
   Production is not where you discover problems — it's where you apply
   solutions you already verified work.
4. **TAG MIGRATION BRANCHES — NO FLOATING DEV REFS IN composer.json.** After
   migrating a plugin and verifying it activates, tag the migration branch with
   a semantic version (`git tag N.0.0 && git push origin N.0.0`). Use `^N.0`
   in the root `composer.json`, not `dev-migrate/elgg-N.x`. Floating branch refs
   make deployments non-reproducible: any push to the branch changes what
   `composer install` installs. Tags are immutable. Check existing tags with
   `git tag | sort -V` before creating a new one — don't duplicate tags that
   already exist. Read tags from the local plugin workspace; never query Packagist
   to determine available versions for VCS repos.

Everything else in Part A is judgment and should be adapted to your project.
Part B is a safety-critical checklist and stays strict.

Four sections in `elgg-migrate` apply to site upgrades too — read them
before starting Part A: **Cost of failure**, **When to stop and escalate**,
**Agent failure modes**, and **Recovery playbook**. They cover the
cross-cutting guidance about which gates to never cut, when to surface a
block to the human instead of forging ahead, the invisible mistakes the
acceptance gates can't catch, and how to recover from the common failure
shapes.

---
