---
name: landing
description: "Use when landing work on main: a branch, a lane or an epic."
---
# Landing

`CLAUDE.md`'s definition of done says what must hold when work lands; this is the order that gets there. Every gate runs on the final tip, never on an earlier commit, because a later commit can break what an earlier run proved.

1. **Rebase** the branch onto `main`; with several lanes, rebase and integrate them one at a time, so each lands on the tip the next one rebases onto.
2. **Refresh the dependencies.** Run `composer update --dry-run`; when it moves anything, run `composer update`, and commit whatever fix the move needs on its own, before the work it would otherwise hide in.
3. **Rebuild the assets once.** When any `assets/src` changed, run one `pnpm build` on the final tip and commit `dist/` with it (`frontend/assets.md`).
4. **Regenerate and format** on the final tip: `composer docs:index`, then `composer format`.
5. **Run the gates**, each run with its own `SYLAMENT_TEST_RUN` (`[a-z0-9_]{1,16}`, or the suite refuses to start):
   - `composer test`, after `vendor/bin/rector process --dry-run --clear-cache`, because Rector's cache keeps its verdict on a file that did not change, while a class added elsewhere can change it (a string now naming that class), and CI starts cold;
   - `pnpm test:types` and `pnpm test:lint`;
   - `composer test:mysql` and `composer test:postgresql` when the definition of done's condition holds (`server-gates` skill).
6. **Closing a milestone or epic:** run the `docs-audit` skill.
7. **Clean up your own runs only:** `task runs:remove RUN=<run>` (its one-liner in `Taskfile.yaml`), then drop each run's server databases (`server-gates` §5), because another session's run may share the checkout and the servers.
8. **Integrate:** `git switch main`, `git merge --ff-only <branch>`, then `git branch -d <branch>`; `main` stays linear, so never a merge commit.
9. **Do not push:** the owner pushes.
