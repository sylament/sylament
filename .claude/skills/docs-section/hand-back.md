# Docs section hand-back

The report a run of the `docs-section` skill ends with (`SKILL.md`, "Hand back").

```text
Entry: feature change | docs pass
Target: <capability or page>
Page: <path>, updated | created | missing (nothing written)
Names owed: <name>: <trail file>, row "<its Feature cell>", <status>
Names covered: <name>: section "<heading>", main example | own example | closing-table row | opening sentence, linked to <home> | feature tag (home Field features or Validation) | used in an example only
Names left: <name>: home page <path> does not exist | home page lacks its section | row is <status> | no trail row | a further run of this page
Not owed: <name>: getter | internal | framework hook | customization name | setter only make() calls
Checks: self-check script: <hits read, what changed>; composer docs:check: <its last line>; phpstan on the example files: <its result>; DocumentationFilesTest and FieldFeaturesTest, with UtilityInjectionReaderTest when utility-injection.yaml changed: <their result>; composer docs:test, when step 5 asks for it: <its last line>; browser pass: <what you saw in each preview>; for each check you did not run, not run: <why>
Stale mentions: <file>: <what changed>; with several writers, <file>:<line>: <what to change>
Links owed (with several writers): <name>: mentioned at <file>:<line>, home <page> written in a later pass | none
Shared-file changes (with several writers): <file>: <the change, as text> | none
Order: sections <every `##` and `###` of the page, in order>; sidebar <the entry before and after it in navigation.yaml>
Decisions: <each other place a rule or this skill did not settle, and what you chose>
```
