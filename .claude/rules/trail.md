---
paths:
  - "/docs/progress/**"
description: How a port-trail file is shaped, where status lives, what it owns, and how it is written.
---
# Port-trail rules

- **A detail file starts with frontmatter:** `description` (one line naming the subject, never its status), `ports` (the `vendor/filament/` files or directories it ports, `[]` when none) and `owns` (the `packages/*/src/`, `templates/` and `assets/src/` files or directories it documents, a directory ending in `/`); the checks read all three, so a missing key fails the suite.
- **Every ownable file has exactly one owner,** the trail file whose `owns` entry matches it most specifically; a new class, template or asset adds its path to that file in the same change, because an unowned or twice-owned path fails CI.
- **Stage a new file with `git add -N <file>` before running the trail or architecture scans,** because they read `git ls-files`: an untracked file is invisible to them, so a missing owner passes locally and fails CI as unowned.
- **Status is written only on rows,** in the Surface table's Status column; file and package statuses are derived into the README indexes, so a flip is one cell.
- **README indexes are generated:** never edit between the `trail-index` markers; run `composer docs:index`, and record a Filament class with no file yet in the package README's Unported table.
- **The Surface table** has exactly the columns `Feature | Ports | Status | Blocked by | Detail`, and keeps a `_not audited yet_` row (`_rest not audited yet_` once it has real rows) until someone walks its vendor source end to end, because an unaudited empty table reads as finished.
- **Statuses** are todo, in progress, blocked, done and skipped, as `docs/progress/README.md` defines them; *Blocked by* names the prerequisite of a blocked row and is `—` on every other row, so a todo row never names one.
- **Say in one word why a trail row or entry gets no case, in the commit body of the change that adds or changes the row,** so a reviewer checks it against one rule; the words are in `docs/internals/testing.md`, where `none needed` is `absence` and `by use` is kept for a wiring row with no class or trait file of its own.
- **A Detail cell holds only links** (`[detail](#…)`, `[semantics](#…)`, `[diverges](#…)` or a link into another file) joined by ` · `, or `—`; reasoning goes in the `###` entry it links, because a cell has no anchor of its own.
- **Entries** are `###` statement headings under `## Details` (an unfinished row's gap, deleted with its section once the row is done), `## Semantics` (faithful but easy to misread) or `## Divergences` (a deliberate deviation); never a bullet, because a bullet cannot be linked.
- **Link every entry from a table row**, in its own file or another trail file, because a reader reaches an entry from the feature it constrains; `TrailFilesTest` fails on an entry only prose links.
- **Label a link by what it opens:** a `[detail]`, `[semantics]` or `[diverges]` label, in a row or in prose, names the section of the entry its link opens, and a Detail cell's link to a whole file takes the file's name (`[has-options.md](has-options.md)`), as its link into another file's entry may, because the label tells the reader what the link opens; `TrailFilesTest` fails a section label on another section, on a heading that is no entry, or on a whole file.
- **A reference section** (a contract or grammar the code implements, such as a controller's values and actions) may keep its own `##` heading after the Surface, because its rows specify an interface rather than track features; it is a named exception, never a home for entries.
- **List a template's blocks in its trail file's `## Blocks` section,** a reference section right after the Surface with one row per block and exactly the columns `Block | Template | Region | Wraps | Captured`, because every block is a promised name, and an application finds the region it overrides there rather than in the template; *Template* links the file that declares the block, labelled by its component directory name (`SimpleHeader`) or, for a partial, by its path under `templates/` (`partials/Table/index.html.twig`), and *Captured* is `yes` when the block sits inside a `{% set %}` capture, whatever the capture is for, else `no`, with an optional clause after a semicolon.
- **Put an entry in the file that owns the code it constrains** and link it from elsewhere; a restated fact drifts.
- **One sentence per line** in prose and list items, never hard-wrapped, so a phrase grep finds it and an edit touches one line.
- **No "used to", "no longer" or "so far" narration and no counts that restate a table,** since git holds the history.
- **Cite code by symbol or heading, never by line number,** because an edit or a `composer update` moves the line, and the citation then points at other code without failing anything.
- **Renaming or moving a heading also fixes the code comments and `docs/internals/` lines that cite it by its quoted title,** because `TrailFilesTest` fails on a stale title as `DocumentationFilesTest` fails on a stale link.
- **When a change alters, renames or removes a member, trait or behaviour, grep `docs/progress/`, `docs/internals/`, `docs/public/` and code comments for the member's, trait's and file's names, never a phrase, and fix each stale hit in the same change,** because a sentence that paraphrases the member escapes a phrase grep.
- **Update `docs/public/getting-started/coming-from-filament.md` in the same change as a `renames.md` or `translations.md` row for a name an application developer types, a console command excepted, which the page never lists, its "Names that differ" table for a rename, its "What Symfony provides instead" table for an idiom, and its "What carries over" list for a prefix every name of a kind takes (`sy-`, `sy:`, `sylament.`),** because a developer coming from Filament looks the name up there.
- **Keep a file under 80 KB** (aim for 60) by splitting along the code it owns, never by size alone, so it can be read in one call; the checks fail past 90 KB.

Background: `docs/internals/trail.md`.
