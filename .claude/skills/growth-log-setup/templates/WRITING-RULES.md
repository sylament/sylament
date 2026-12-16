# Growth log writing rules

The shape of a daily file is in [TEMPLATE.md](./TEMPLATE.md). This is what the shape does not say.

An entry holds only what is on the record: the commits, what failed, and the human's words where
they corrected the work. Each is copied, not described, so an entry asks the agent for no account
of itself.

## What belongs in an entry

- The short sha of every commit the block is about: without it the entry does not pass
  `growth-log-flush.sh`, and the heal script cannot keep it alive after a rebase.
- Each commit's subject and the files it touched, as the command under "Writing an entry" prints
  them.
- The tooling the hook lists as edited without a commit (hooks, skills, configuration, memory), by
  path. In the queue such a row has `sha = -`.
- What failed on the way to these commits: the command, or the gate or test that went red, and its
  output inside a fence of four backticks, so that a line of it starting with `#` is not read as a
  heading and a fence of three backticks in it does not end the quote. Cut the output to the lines
  that show the failure.
- When you are the main agent: the human's words wherever they corrected or redirected the work
  since your last entry, whoever's commit it concerned, quoted as written. A subagent never sees
  the human, so no other entry can hold them.

## What does not belong in an entry

- Your approach, what you weighed, chose or dropped and why, and which skill, helper or advisor
  you consulted: the audit infers causes from what failed and what the human said.
- A summary of the human's words in place of the words.
- A secret, token, credential or `.env` value that an output shows: cut that line.
- Unmeasured metrics. No "saved an hour", "30 % faster" unless it was measured.
- Celebratory claims. The log is material for comparison against the baseline, not an evaluation.
- Emoji: exports of the log go into documents and slides, where characters outside Unicode's
  basic plane can break saving.
- The diff. The file list names the files; git holds the rest.

## Writing an entry

The hook that hands an agent its commits names them, the entry file and the closing command.

1. Print the commit lines, every sha the hook listed in place of `<sha>…`:

   ```
   for c in <sha>…; do
       git -C <path> show --no-patch --format='- `%h` %s' "$c"
       git -C <path> show --format= --name-only "$c" | sed 's/^/  - /'
   done
   ```

2. Write to `log/<today's date>.md`. If the file does not exist, create it with its `# <date>`
   line only: `TEMPLATE.md` shows the shape of a block, and a copy would leave its placeholder
   block in the log.
3. Append one `##` block with a shell append (`cat >> <file> <<'EOF'`), never by rewriting the
   file or editing a block already there: other agents write the same file at the same time.
   The heading is the first commit's subject with every sha; then `### Commits` with the lines
   of step 1 and the tooling line, `### What failed`, and, as the main agent, `### Corrections`.
4. Close with the hook's closing command. It refuses a sha missing from the log and names it.

A sha in an entry is never rewritten: one that an amend or rebase replaced stays as written,
and `GROWTH-REMAP.tsv` maps it to the current one.

## The main agent's block

A subagent writes the entry for its own commit, but it never sees the human. When the hook hands
the main agent commits its subagents logged, the main agent adds what only it holds:

1. Append one `##` block of your own, its heading naming those commits, with `### What failed`
   (each gate you ran on that work that went red, with its output) and `### Corrections` (the
   human's words on that work, quoted).
2. Close it with the hook's closing command, which takes no sha.

When neither happened since your last entry, write no block: the hook hands each commit over
once.

An entry is never committed by hand: `growth-log-flush.sh` commits it. `GROWTH-LOG.md` is
committed as its methodology says (step 6). The log repository is never pushed.

<!-- growth-log-setup: personal rules below -->
