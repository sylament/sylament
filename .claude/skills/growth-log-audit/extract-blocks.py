#!/usr/bin/env python3
"""Prints the blocks of one kind from the growth log's daily files in a day range.

    extract-blocks.py <log dir> <from YYYY-MM-DD> <to YYYY-MM-DD> [heading pattern]

The heading pattern is a regular expression matched against `###` headings (default:
`failed|Corrections`, the "What failed" and "Corrections" sections, and an older entry's "What
failed, what remains uncertain"). Each block is printed under `## <day> — <work> — <section>`,
and the number of blocks printed goes to stderr: a quoted output may hold a line starting with
`## `, so counting those lines would overcount. A line inside a fence, where an entry quotes a
command's output, is never taken for a heading; as in CommonMark, a fence closes only on a run of
its own character at least as long as the one that opened it, and a file that ends inside a fence
is named on stderr, since every heading after its opening went unread.
"""
import pathlib
import re
import sys

log_dir, lo, hi = sys.argv[1], sys.argv[2], sys.argv[3]
pattern = re.compile(sys.argv[4] if len(sys.argv) > 4 else "failed|Corrections")


def headings(day, lines):
    """Yields (index, line) for each heading line outside a fence."""
    fence, opened = None, 0
    for i, line in enumerate(lines):
        run = re.match(r" {0,3}(`{3,}|~{3,})", line)
        if fence is None and run:
            fence, opened = run.group(1), i + 1
        elif fence is not None:
            if run and run.group(1)[0] == fence[0] and len(run.group(1)) >= len(fence) \
                    and line.strip() == run.group(1):
                fence = None
        elif re.match(r"#{1,3} ", line):
            yield i, line
    if fence is not None:
        print(f"{day}: ends inside the fence opened on line {opened}", file=sys.stderr)


count = 0
for day in sorted(pathlib.Path(log_dir).glob("*.md")):
    if not (lo <= day.stem <= hi):
        continue
    lines = day.read_text().splitlines()
    marks = list(headings(day.name, lines)) + [(len(lines), "")]
    work = "?"
    for (i, line), (end, _) in zip(marks, marks[1:]):
        if line.startswith("## "):
            work = line[3:]
        if line.startswith("### ") and pattern.search(line):
            print(f"\n## {day.stem} — {work} — {line[4:]}\n")
            print("\n".join(lines[i + 1:end]).strip())
            count += 1

print(f"{count} blocks", file=sys.stderr)
