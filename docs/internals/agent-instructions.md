# Agent instructions

Why the agent instruction files are shaped as they are: a small root `CLAUDE.md`, path-scoped rules in `.claude/rules/`, procedure skills in `.claude/skills/`, and a check in `composer test`.

## The cost being managed

Claude Code loads the root `CLAUDE.md` into every session and into every subagent except the built-in Explore and Plan agents, and except agents defined with `omitClaudeMd: true`.

A subagent's first request does not read its parent's prompt cache. In practice, the instruction block is paid in full by every agent of a workflow, and then re-read on each of that agent's later requests. When the root file was 131 KB, a session's first request cost about 104k input tokens, and workflow agents started at a median of 83–92k before doing any work. Explore agents, which skip `CLAUDE.md`, started at about 17k.

## How the files load

These facts were verified with live probes on Claude Code 2.1.291, the Bash and hook facts on 2.1.293, and the Bash output limit on 2.1.325. Each probe was a `claude -p` session in a scratch git repository, and every load was attributed through the `attachment` entries of the session transcripts.

**`@path` imports** in `CLAUDE.md` are expanded at launch. They organize a file but save nothing.

**`.claude/rules/**/*.md`** is discovered recursively.
- A rule without `paths:` frontmatter loads at launch, like `CLAUDE.md`.
- A rule with `paths:` loads when the Read, Write or Edit tool touches a matching file, in the main session and in subagents alike.
- One plain view of one file in the Bash tool loads it too: `cat`, `cat -n`, `head`, `tail`, `sed -n` or `grep -n`, alone or after a `cd <dir> &&` prefix. The same view after a `;` (`cd <dir>; sed -n …`), behind a pipe or a redirect such as `2>/dev/null`, as a counting `grep -c`, over a second file or beside a second command loads nothing, and neither does a recursive grep, a loop or a script.
- A rule arrives with the result of the call that touched its file. Write creates a new file before the rule loads, and Edit accepts a file the agent has seen only through a Bash read, so that first edit is also made without the rule.
- `paths` is the only frontmatter field Claude Code reads; other fields, such as our `description`, are ignored without error.
- A rule loads at most once per session. Compaction summarizes it away, and Claude Code reloads it on the next matching call; that is documented, not probed.

**Folders.** The rules sit in one folder per subject (`public-docs/`, `testing/`, `shipped/`, `twig/`, `frontend/`, `website/`, `repository/`), so a listing of `.claude/rules/` reads as a table of contents.
- A folder changes nothing about loading: discovery is recursive, and a rule's `paths:` stays anchored at the project root, not at its folder. The rule hook and the instruction-file scan list the rules recursively too, and `RuleHookTest` pins a rule in a folder.
- A file leaves out the prefix its folder would repeat, so two folders may hold the same name (`testing/kinds.md`, `public-docs/kinds.md`); a rule is therefore named by its path under `.claude/rules/`, never by its bare file name.
- The folders for shipped code and tests are `shipped/` and `testing/`, not `packages/` and `tests/`, because `DocumentationFilesTest` reads a backticked `packages/…` or `tests/…` as a repository path and fails when no such file exists.

**Glob matching** is gitignore-like, with one deviation.
- A pattern with a slash in the middle is anchored at the project root. `packages/*/src/**/*.php` matches `packages/x/src/f.php`, but not `vendor/y/packages/x/src/f.php` or `other/packages/x/src/f.php`.
- A leading `/` anchors a root file: `/composer.json` does not match `packages/x/composer.json`.
- A bare name (`composer.json`) matches at any depth.
- So does a single segment followed by `/**`. `src/**` matched `deep/src/c.txt`, where real gitignore would anchor it.
- Brace sets work: `packages/{a,b}/tests/**` matches `a` and not `c`.

**Worktrees.**
- A file in a git worktree outside the project directory triggers nothing: no rules and no nested instruction files. A lane working in such a worktree therefore reads the rule files its task names before it edits.
- A file in a worktree inside the project loads both the worktree's own rules and the main checkout's rules, so every rule loads twice. In-repo worktrees also broke Biome for concurrent sessions, which is why lanes stay outside the repository.

**Nested `CLAUDE.md` files** load on demand when a file in their subtree is read or edited. Three past sessions loaded stale ~120 KB copies of the root file that a plan rig had left under `docs/superpowers/plans/`, at about 50k tokens each.

`claudeMdExcludes` stops that, but its patterns match absolute paths:
- `**/docs/superpowers/**` excluded the copies (both `CLAUDE.md` and `AGENTS.md`).
- The relative `docs/superpowers/**` silently matched nothing.

**Skills** sit in context as a listing of names and descriptions until one is invoked. The listing's budget is 1% of the context window, and descriptions are dropped first when it overflows; a Haiku session listed project skills by name only. That is why skill descriptions stay to one line.

**`.agents/`** is not read by Claude Code.

## Probes of the claims the rules and skills make

Run 2026-12-15 on macOS (arm64), PHP 8.6.0, in scratch directories under `var/`; none of them involved Claude Code.

- PHPStan's cache (`lane-setup` §6): `vendor/bin/phpstan analyse` with `TMPDIR` pointing at an empty directory wrote `$TMPDIR/phpstan/` (`cache/`, `resultCache.php`), with the repository's `phpstan.neon.dist` as with a bare config. `$TMPDIR/cache/PHPStan` appeared in neither run, so only the first location is confirmed.
- Tailwind `--watch` (`frontend/assets.md`): `tailwindcss 4.3.5 -i src/styles/index.css -o out.css --watch` in `packages/support/assets` with `</dev/null` exited with code 0 after about 1 s, having written a CSS file as large as the one a run with stdin held open by `sleep 8 |` wrote (422,131 bytes), and that run kept watching until its pipe closed. So the exit on a closed stdin is confirmed; "before its first build" was wrong, since one build completes first.
- ICU (`shipped/catalogues.md`): `MessageFormatter('en', '{total, plural, one {{total} result} other {{total} results}}')` formatted with `['total' => 5000]` failed with `U_ARGUMENT_TYPE_MISMATCH` (65804); the `{total, number}` and `#` variants printed `5,000 results`.
- An override's `{% props %}` (`testing/template-overrides.md`): in a kernel of FrameworkBundle, TwigBundle and TwigComponentBundle, an anonymous `Parent` with `{% props a = 'A-default', b = 'B-default' %}` and a child template `{% extends %}` it with `{% props b = … %}` rendered `a=A-default b=given-b` for `<twig:Child a="given" b="given-b" />`, while a child with no `{% props %}` rendered `a=given b=given-b`. The caller's value for a prop the override does not redeclare is dropped and the parent's default shows.
- `opcache.revalidate_freq` (the demo notes): `php -i` reports `2 => 2`, PHP's default, and `../demo/php.ini` sets no `opcache.*` directive, so the default applies there.

Not probed: the Workflow `agent()` option list and "an agent cannot be started in another directory" (`lane-setup`), the `InstructionsLoaded` matcher and the settings reload (`settings.json`, `growth-log-setup`), `/skill-doctor` and `/doctor prompt-audit` (`growth-log-audit`), all of which need Claude Code itself; UX keeping touched inputs after a morph (`frontend/assets.md`), which needs a browser; Cloudflare's lack of a container spend cap (`website/server.md`), which needs the Cloudflare account; and the macOS 27 Tailwind kill and the GSSAPI stall (`demo`), which belong to the demo app.

## Decisions

**Path-scoped rules, with no index in the root file.** A rule that loads when its file is touched needs no judgment from the agent, cannot be skipped, and arrives exactly when it is relevant. An index alone, where the agent must notice a table, judge that its task matches a row and spend a read, misses most often when a change drifts into a new area mid-task. An index of every rule, its globs and its description in the root file would serve planners, who name a lane's rules before any file is touched, and agents about to create a file; it was dropped because it cost about 40% of a file every session and every subagent loads, and both needs are met without it: a planner reads the same globs from the rules' own frontmatter, and an `ls` of the folder a new file goes in loads its rules through the hook, which counts a folder as touching the tracked files under it.

**A hook loads rules for Bash commands.** Agents read through Bash far more than through Read: across 176 transcripts there were about 7,500 Bash reads against 489 Read calls. Of the 6,581 Bash reads that touched a rule-covered file, 73% started with `cd … &&`, which loads a rule only when one plain view of one file follows it, and most of the rest were piped, which loads none. Planners and reviewers, who read and never edit, therefore often worked without the rules, and implementers got them only with their first edit. `RuleHook` (`tests/Architecture/Rules/`), registered in `.claude/settings.json`, closes that gap:
- On `PostToolUse` and `PostToolUseFailure` for Bash, it finds the project paths the command names and adds each rule covering one that the agent has not loaded yet, through `additionalContext`.
- A word with no slash counts as a path only when it is `.`, has an extension (`composer.json`) or is a dot and one word (`.dockerignore`), because a bare word such as `grep` or `src` cannot be told apart from a command or an argument; a root file named that way therefore loads its rule.
- A file path matches as Claude Code matches it. A directory or wildcard path counts only at or below the rule's fixed prefix (the segments before its first `**`), and only when it holds a tracked file the rule covers. Without that limit, a search over a whole package would load every rule of the package.
- State is kept per session and agent. Hooks fire inside Agent and Workflow subagents with their own `agent_id`, and each agent has its own context. `InstructionsLoaded` marks the rules Claude Code loaded itself, and `PostCompact` clears the state, because compaction summarizes the rules away.
- Claude Code replaces hook context over 10,000 characters with a file path and a 2,000-character preview. The hook therefore adds rules up to 9,900 characters and names the rest in a pointer; each loads with the next command that touches its files. `RuleHookTest` fails on a rule too long to be delivered whole.
- A successful command that `cat`s a rule file whole marks it loaded: a `cat` segment that no pipe or substitution feeds or reads, that no backslash continues and that redirects nothing but its errors, in a command without a heredoc, whose body lines only look like commands. `head`, `tail`, `grep` and `sed -n` print a part and mark nothing. Without it, a rule the agent had read itself, or read because a pointer named it, arrived again with the next command that touched its files. The pointer therefore names the exact `cat` to run.
- The `cat` marks its rule only when the rule's text is in the hook input's `tool_response.stdout` and the input carries no `persistedOutputPath`. Claude Code shows the agent at most 30,000 characters of a command's output (the `bashOutputMaxChars` setting, clamped to 4,000–128,000); over that it saves the output to a file, shows a 2,000-character preview, and names the file in `persistedOutputPath`, while `stdout` still holds the first 30,000 characters. Reading the shape alone marked rules the agent never saw: a `cat` of four rules, or of a rule and a long source file, past the limit; a `cat` inside a group piped onward, inside a substitution, or after a short-circuit that skipped it. The text check keeps out what a group or a substitution swallowed, and it refuses `cat -n`, whose numbered lines do not hold the text. A pointer naming several rules can still lead to an output past the limit; those rules stay pointed and arrive with the next command that touches their files.
- Claude Code loading a rule after the hook sent it is a double delivery the hook cannot prevent. On a Bash command Claude Code runs `PostToolUse` before its own load, so a plain single-file `cat` of an unloaded rule's file gets the rule from the hook and then from Claude Code. Claude Code never learns what the hook sent either, so a delivered rule loads natively again at the next Read, Edit, Write or plain view of a file it covers. A Read of the rule file itself also goes unseen, since the hook sees only Bash. Predicting Claude Code's native shapes to skip them was left out: a wrong guess withholds a rule, which costs more than a repeat.
- Paths in a worktree outside the project are skipped, as Claude Code skips them.

**`CLAUDE.md`, not `AGENTS.md`.**
- Claude Code reads `AGENTS.md` only when no `CLAUDE.md`, `.claude/CLAUDE.md` or `CLAUDE.local.md` exists in the working directory or any directory above it. It also depends on a built-in plugin and a user-level `instructionFiles` setting.
- Each of those is a silent off-switch, and everything else in this design is specific to Claude Code anyway.
- Should another tool ever join, the documented interop is cheap: make `AGENTS.md` the real file and leave a `CLAUDE.md` containing only `@AGENTS.md`.

**Rules as real files in `.claude/rules/`.** That is the only directory Claude Code reads rules from. A symlinked directory works when its target sits inside the working directory. A target outside it is treated as an external import, and only its unscoped rules load. Keeping the files there also leaves the `docs/` tree free to be reorganized without switching the rules off.

**A rule splits by paths, or by the step that reads a part.** A split by paths is the one that saves context, since a file outside the narrower set loads fewer lines. A rule that nears the hook's 9,900 characters with no narrower set of files has a second seam: a part that one step of a skill reads on its own. The public docs' homes are read at the `docs-section` skill's step 2, when a name is placed, and the rest of the writing rule at steps 1, 3 and 4, when the owed names are listed and the prose is written and checked, so `public-docs/homes.md` holds them under the same paths, and step 2 reads one file whole. A split by size alone cuts where the bytes run out, so an agent needs both halves to apply either.

**A rule, then one clause of why.** A bare rule gets applied literally and misapplied at its edges, while the clause lets a reader generalize. The backstory matters only when changing a rule, so it lives here or in the port trail.

**No history in instruction files.** Milestone tags, dates, hashes and inventories of what shipped cannot be acted on and bury the rules. Git and `docs/progress/` hold them.

**The check.** `tests/Architecture/InstructionFilesTest.php` enforces:
- the budgets
- that every rule's frontmatter parses as YAML, with a one-line description and anchored globs that each match a tracked file
- that every skill's frontmatter parses, its name equals its directory and its description is one line
- that no tracked `CLAUDE.md` exists below the root
- that instruction files carry no history markers

Without a mechanical limit the root file grew to 131 KB, because a rule asking to keep it current read as an invitation to narrate every change.
