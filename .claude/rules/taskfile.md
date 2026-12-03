---
paths:
  - "/Taskfile.yaml"
  - "/composer.json"
  - "/package.json"
  - "/apps/website/package.json"
description: What Taskfile.yaml holds, how its tasks are named, and the task every manifest script needs.
---
# Taskfile rules

- **Give every script of `composer.json`, `package.json` and `apps/website/package.json` a task that runs it,** the website's `deploy` excepted, because `task --list` is the one list of what a contributor runs; `TaskfileTest` fails on a script no task runs.
- **Never make anything require go-task:** CI, `CLAUDE.md` and the skills call the scripts, or name a one-liner's task beside its copy in the file, and a task runs only a script, a tool's own command or a shell one-liner, so a contributor without go-task copies the command from the file.
- **Name a task after the script it runs** (`test:static` runs `composer test:static`), the root pnpm scripts under `assets:` and the website's under `site:`, because the docs name the scripts and a second name would need translating; a short name is an alias.
- **Name a task that runs no script after what it acts on** (`db:`, `cache:`, `runs:`), so the listing groups it with its kind.
- **Forward `-- {{.CLI_ARGS}}` from every task whose Composer script runs one tool,** after the `--`, because Composer otherwise reads an option such as `--filter` as its own; a script chaining several (`test`, `format`, `docs:compile`) forwards none, since every tool would read them.
- **Make the Taskfile the only copy of a one-liner a skill also needs** (`db:drop`), and point the skill at the task and the file, so the two cannot drift.
- **Scope a task that deletes to one run:** require `RUN` where no default is safe, and check it against the suite's run-name pattern (`^[a-z0-9_]{1,16}$`, `WorkerDirectory`), because another session's run shares the checkout and `RUN=..` would reach `var/`.
- **Chain tasks that must not overlap in `cmds:`, never `deps:`,** which runs them in parallel: the two server suites share the servers' connections (`server-gates` skill).

Background: `docs/internals/monorepo.md`.
