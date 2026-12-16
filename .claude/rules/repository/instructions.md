---
paths:
  - "/CLAUDE.md"
  - "/.claude/**"
description: How instruction files are placed, scoped, sized and kept free of history.
---
# Instruction-file rules

- **One home per fact.** Grep `CLAUDE.md` and `.claude/` before adding a line; a duplicate drifts, and an agent cannot tell which copy wins.
- **Placement** follows the "Where a new fact goes" table in `CLAUDE.md`; a second copy here would drift from it.
- **Rules, not history.** No milestone tags, dates, commit hashes, card counts or lists of what shipped: an agent cannot act on them and they bury the rules. The check rejects tags, ISO dates and hash-like tokens.
- **One rule per line:** the imperative, then one clause of why. The why is what lets a reader apply the rule to a case it does not name; anything longer is background and belongs in `docs/`.
- **Every rule file** has frontmatter with `paths:` (a YAML list) and `description:` (one line), and ends with a `Background:` line. A rule without `paths:` loads in every session, which is the cost these files exist to avoid, so the check rejects it.
- **Put a rule in the folder of its subject** (`public-docs/`, `testing/`, `shipped/`, `twig/`, `frontend/`, `website/`, `repository/`) without repeating the folder in its file name, and name another rule by its path under `.claude/rules/` (`testing/scope.md`), because a bare file name repeats across folders.
- **Frontmatter must parse as YAML.** Quote a value that contains `: `; Claude Code loads a rule whose frontmatter does not parse in every session, as if it had no `paths:`.
- **Anchor every glob** at the repo root: `packages/*/src/**/*.php`, or a leading `/` for a root file (`/composer.json`). Claude Code matches a bare name or a single segment plus `/**` (`src/**`) at any depth, so an unanchored glob also fires on vendor reads.
- **Size: quality first.** A rule or skill is as long as its content needs and no longer; aim for a page (~6 KB). Never cut a rule that prevents a real mistake to save bytes, and split only by paths, when some lines govern a narrower set of files, or by the step of a skill that reads a part on its own (`public-docs/homes.md`, read when a name is placed), never by size alone. `CLAUDE.md` alone has a hard 12 KB cap, because every agent loads it; the check's 16 KB alarm for a skill only catches a file drifting back into narrative, and a rule is capped lower by the rule hook.
- **Keep every rule within the rule hook's 9,900 characters,** header included: Claude Code cuts longer hook context to a 2,000-character preview, so `RuleHookTest` fails on a rule the hook cannot deliver whole. The hook reads each rule's `paths:` itself, so a new rule needs no wiring.
- **Never name a file `CLAUDE.md` below the root.** A nested `CLAUDE.md` loads whenever a file beside or under it is read; local copies belong under `docs/superpowers/`, which `.claude/settings.json` excludes.
- **Skills** carry a `name` equal to their directory and a one-line `description`, since descriptions share the listing budget with every plugin's skills.

Background: `docs/internals/agent-instructions.md`.
