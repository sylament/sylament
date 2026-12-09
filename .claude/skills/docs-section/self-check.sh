#!/usr/bin/env bash
# Usage: bash .claude/skills/docs-section/self-check.sh <page.md>...
# Every line it prints is a candidate to read against the writing rule, never a verdict.
set -u

[ "$#" -gt 0 ] || { echo "usage: $0 <page.md>..." >&2; exit 2; }

for page in "$@"; do
    [ -f "$page" ] || { echo "no such page: $page" >&2; exit 2; }

    check() { echo "== $1"; shift; grep "$@" "$page"; }
    voice() { echo "== $1"; shift; sed -E 's/"[^"]*"/""/g' "$page" | grep "$@"; }

    echo "######## $page (voice checks skip \"quoted text\"; a hit in inline code or a fence is no finding)"
    voice 'person: "you" and "the user" only' -nwiE "the reader|we|our|let['’]s"
    voice '"must" or "can", present tense' -nwiE 'should|will'
    voice 'banned words' -nwiE 'basically|clearly|easy|easily|just|obviously|of course|simply|trivial'
    check 'pointing at an example or a preview (a finding only then; placing something on the user'"'"'s screen, keep it or write "beneath")' -nwiE 'below|above|as shown'
    check 'abbreviations' -niE '(e\.g|i\.e)\.'
    voice 'contractions' -niE "n['’]t|[a-z]['’](re|ll|ve|d|m)([^a-z]|$)"
    voice 'contractions with "is"' -nwiE "(it|that|there|here|what)['’]s"
    check 'British spellings' -niE 'colour|behaviour|favour|flavour|honour|humour|labour|neighbour|labell|cancell(ed|ing)|modell(ed|ing)|travell|grey|centre|licence|(anal|catal|paral)ys(e|ed|ing)([^a-z]|$)'
    echo '== British -ise forms'
    grep -nowiE '[a-z]{2,}[bcdghklmnprst]is(e|es|ed|ing|ation|ations)' "$page" | grep -viE 'advertis|compris|concis|enterpris|exercis|expertis|franchis|precis|premis|promis|surpris'
    check 'Filament' -n 'Filament'
    check 'the future' -nwiE 'coming soon|planned|not yet|added in'
    check 'text about the text' -nE '[Tt]his (page|guide|section)'
    echo '== lines over 25 words (a sentence to split, or two sentences that each need a line)'
    awk '!/^\|/ && NF > 25 { print FILENAME ":" NR ": " NF " words" }' "$page"
    echo "== callouts (at most 2): $(grep -c '^> \[!' "$page")"
    echo '== not checked: names in the example files (foo, bar, test), and most of "Page shape" and "Voice"'
done

exit 0
