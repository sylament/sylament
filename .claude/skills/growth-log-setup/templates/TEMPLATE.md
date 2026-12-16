# YYYY-MM-DD

<!--
One `##` block per closing command, appended at the end of the file; a block already there is
never edited. An entry holds only what is on the record: the commits, what failed, and the
human's words where they corrected the work.
Writing rules: WRITING-RULES.md
-->

## <subject of the first commit> (`sha`)

### Commits

<!--
One line per commit, its short sha and subject, with the files it touched under it, as the
command in WRITING-RULES.md prints them. Then, when the hook lists any, the tooling edited
without a commit, by path.
-->

### What failed

<!--
Each command that failed and each gate or test that went red, then its output inside a fence of
four backticks, cut to the lines that show the failure. When nothing failed: Nothing.
-->

### Corrections

<!--
The main agent only: the human's words wherever they corrected or redirected this work, quoted
as written. Left out when there are none, and always by a subagent, which never sees the human.
-->
