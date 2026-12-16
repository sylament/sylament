# A docs pass with several writers

How a docs pass runs when several writers each write one page at once (`SKILL.md`, "Two entries"). The lead runs the pass; a writer is an agent that writes one page.

## The lead, before any writer starts

1. **Run step 1 for every class the pass covers, and write the home table,** one row per owed name, so every writer links a heading that is fixed before its section exists:

   | Column | Holds |
   | --- | --- |
   | Name | the name as a page writes it (`placeholder()`) |
   | Trail row | its trail file and row, with the row's status |
   | Home page | `docs/public/<path>.md`, by step 2 |
   | Heading | the `##` or `###` of the home page that explains it |
   | Section order | the heading's place among its page's sections, by "Order sections" |
   | Sidebar place | the entries before and after the page in `navigation.yaml` |
   | Links out | each section the name's section links, as `page.md#anchor`, or `ledger` for a home a later pass writes |
   | Links in | each mention on a page written earlier that lacks the link, as `page.md:line`, from step 6's grep |

2. **Make every shared-file change before the first writer starts:** the fixtures, `docs/public/utility-injection.yaml`, the icons, `FieldFeatures::SECTIONS`, the `rector.php` skips, `navigation.yaml` and, for a testing page, the docs-tests lists `public-docs/pages.md` names, because two writers editing one file overwrite each other. Commit a change that names no page of the pass up front, and one that names a page, a heading or an example file of the pass (a navigation line, a section-map row, a Rector skip, a docs-tests entry) only with the batch that holds it, because a commit must never name what its tree lacks.
3. **Give each page a skeleton, which the writer then fills in the shape of its page type (`skeleton.md` for a component page):** its frontmatter (with `component` on a field page) and the home table's headings in order, nothing else, listed in `navigation.yaml` and staged with `git add -N`, because a skeleton passes `docs:check`, `DocumentationFilesTest` and `FieldFeaturesTest`, and a link to its heading resolves before the section is written. Never commit a skeleton, because a published empty page promises what it lacks.

## The writer

- **Write the whole page you are handed as a skeleton:** run steps 1 to 4 for every heading it holds, in the home table's order, instead of one section a run, and skip steps a to c, which are the lead's.
- **Edit only your page and its example folder (`docs/public/<package>/<topic>/`),** because every other file is another writer's or the lead's; return a change a shared file needs (a fixture, a set, an icon, a row of the section map, a docs-tests entry) as text under "Shared-file changes".
- **Link a name with the anchor of the heading the home table fixes for it, also while that page is a skeleton, and list under "Links owed", never under "Names left", a name whose home is on no page of the table,** naming it without the link, because that home is written in a later pass, while "Names left" is for a name your own page still owes.
- **Report step 6 instead of editing another page,** each stale mention under "Stale mentions" with its `page.md:line`.
- **Never run `composer format`, `composer docs:check` or a gate, and never commit,** because they read or rewrite the whole tree, the other writers' half-written pages included; step 5 is the lead's.

## The lead, after the writers

1. **Check a batch once its writers return:** step 5 on its pages, then a reviewer per page who re-derives its names from the code (step 1) and traces each behavior claim to it, then the writers fix the findings and step 5 runs again.
2. **Commit a batch's pages with only their lines of `navigation.yaml`:** `git add` the pages and their example folders, stage the list as `HEAD`'s plus those lines (`git hash-object -w` of that file, then `git update-index --cacheinfo 100644,<blob>,docs/public/navigation.yaml`), and run `git commit` with no pathspec, because a pathspec commits the working tree's whole file, every other skeleton's line with it; check `git show --stat HEAD`.
3. **After the last batch, write the package overview, then add the links the pass owes:** each hand-back's "Links owed" and "Stale mentions" and the home table's Links in, then step 6's grep as a backup; keep a link whose home a later pass writes in a ledger outside the repository, and add it when that pass lands the home.
