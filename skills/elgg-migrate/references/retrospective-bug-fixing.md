# Retrospective bug fixing

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Retrospective bug fixing (fix-at-origin, forward-port)

Most migration bugs surface late — on the latest branch, in a code path no gate
exercised — but they were *introduced* at the version where some core API
changed. The members directory + search fatals (Elgg-3.0 search rewrite) sat
latent on 3.x–6.x and only showed on 7.x because 7.x was the first branch anyone
opened `/members` and `/search` on. Patching only 7.x leaves 3.x–6.x shipping
broken code and silently re-introduces the bug whenever someone re-cuts a branch
from an earlier base (Iron Law 13). So the fix procedure is always:

1. **Bisect to origin.** Find the earliest `migrate/elgg-N.x` branch where the
   bug exists. Use the breaking-changes references to identify the version that
   removed/changed the API (e.g. `search_*_hook` + `members_list_*` removed in
   2.x→3.0; hooks→events in 4.x→5.x), and confirm by checking each branch's code
   for the bug signature: `for b in 3 4 5 6 7; do git show migrate/elgg-$b.x:<file> | grep -c '<signature>'; done`.

2. **Fix at origin.** Apply the version-appropriate fix on that earliest branch
   (the API form differs by version — e.g. `elgg_trigger_plugin_hook` on 3.x/4.x
   vs `elgg_trigger_event_results` on 5.x+; `\Elgg\Hook $hook->getType()` on 4.x
   vs `\Elgg\Event $event->getType()` on 5.x+). Commit `fix({N}.x): …` and run
   the gates on that version's Docker stack.

3. **Forward-port up the chain**, N.x → N+1.x → … → 7.x:
   - **cherry-pick** the fix commit where the surrounding code form is unchanged
     between adjacent branches (clean, one command);
   - **direct-edit + commit** on a branch where the code diverged (the API form
     changed) — the cherry-pick will conflict; apply the version-appropriate fix
     directly instead.
   - **NEVER `git merge` whole branches to carry a fix forward.** Per-version
     branches legitimately differ in composer/docker/README/tests, so a full
     merge conflicts on everything unrelated. Cherry-pick or direct-edit only.

4. **Verify the fix landed on every branch ref** (not a dangling commit):
   `for b in 3 4 5 6 7; do git show migrate/elgg-$b.x:<file> | grep -c '<bug-signature>'; done`
   — all must be 0. **Gotcha:** after `git cherry-pick --abort` you can be left on
   a *detached HEAD*; a commit then lands on a dangling ref, not the branch. Always
   confirm `git rev-parse --abbrev-ref HEAD` shows a real branch before committing,
   and re-run the per-branch audit after multi-branch work.

5. **Push every touched branch**, and re-run the relevant gate (route battery /
   render / scan) on each version's stack to confirm green.

A fix that only exists on the top branch is an INCOMPLETE fix — redo it from the
origin version. `bin/forward-port-fix.sh` automates steps 3–4 (cherry-pick up the
chain, fall back to flagging branches that need a manual direct-edit, audit each).

---
