# Component page skeleton

The shape a new component page starts from (`SKILL.md`, step b of a docs pass), save a prebuilt action's, whose opening `public-docs-actions.md` orders; every line in angle brackets is replaced.

```markdown
---
title: <The component's name in words, in sentence case; when that name is its kind's own (`Filter`) or reads bare beside the kind's page (`Indicator`), what the user sees, in the singular (`Checkbox filter`, `Filter indicator`)>
description: <One line on what the component is for.>
component: <On a field page, its class, such as Sylament\Forms\Components\Select; delete the line on any other page.>
---

`<Class>` is <what the component is>, and the <package> package (`sylament/<package>`) provides it.

Create one with `<Class>::make()`<, and what its argument names when it takes one>.

<What the smallest example sets and what the user sees.>

<Example name="<package>/<topic>/simple" />

<On a column, filter or schema component page, a sentence linking the kind's features page with the names a developer looks for there, by its package's docs rule; delete the line on any other page.>

## <Gerund phrase holding the capability's own word>

<Subject sentence: the names and what they change for the user.>

<A fact the example does not show, a paragraph each.>

<The sentence before the tag.>

<Example name="<package>/<topic>/<capability>" />

<The sentence after the tag, when the preview differs from an application.>

<The sentence before a rarer name's example: what it sets and what the user sees.>

<Example name="<package>/<topic>/<rarer-capability>" />

| Method | What it does |
| --- | --- |
| `<method no preview can show>()` | <One clause.> |
```
