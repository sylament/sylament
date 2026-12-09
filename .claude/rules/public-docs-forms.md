---
paths:
  - "/docs/public/forms/**"
description: Where a form field's names live in the forms docs, and the shapes of Field features, Validation and a field page's feature tags.
---
# Forms docs rules

These lines settle, for the forms pages, the homes that `public-docs-writing.md`'s "Give each name one home" leaves to a kind's shared pages, and win over that file where the two differ.

## Homes

- **Give a name every field has, or several fields share through a trait, a section on Field features (`forms/fields.md`), unless a line below gives it another home,** because a developer of any field looks for it in one place, and one copy cannot drift.
- **Give every constraint name a section on Validation (`forms/validation.md`)** (`required()` with `markAsRequired()`, length limits, value bounds, item counts, nested constraints, `accepted()`), **except a kind of input that also sets the input's type (`email()`, `numeric()`) and a constraint only one field has (`FileUpload`'s `maxSize()`), which stay on their field's page,** because a developer who validates looks for every rule in one place, and those examples need that field.
- **Give a name that places a component in a grid (`columnSpan()` and its family, `grow()`) a section on the Layout page (`schemas/layout.md`), and a state hook (`afterStateUpdated()`, `formatStateUsing()`, `dehydrated()`) one on the forms concept pages (reactivity, the field lifecycle), though every field has them,** because a developer looks for them with the grid or with state, not with one field.
- **Give `disabled()`, `hidden()`, `visible()`, `default()` and `live()` sections on Field features, though schemas declares them,** because form developers look for them there.
- **Keep the options family (`options()`, enum options, groups, `disableOptionWhen()`, search, `relationship()`, `allowHtml()`) on Select until a Radio, Checkbox list or Toggle buttons page exists,** because its examples need an option field, and moving it then is one sweep.
- **Keep a name that behaves differently per field on each field's page** (`native()`, `inline()`, Select's `placeholder()` default, `required()` on a checkbox or a toggle), because one shared section would fill with "on Select, it instead" sentences.
- **Give a name that acts only inside a repeater (`fixIndistinctState()`, `disableOptionsWhenSelectedInSiblingRepeaterItems()`) to the Repeater page, and until it exists an unlinked row in the closing table of the section it fits on each field page that has it, reported under "Names left",** because its example needs a repeater.

## Shapes

- **Shape Field features and Validation, which are no component pages, as a group of what every field has (`## Common features`, `## Common constraints`: one sentence and no example, then a `###` per feature, each with its main example), then a `##` per feature or constraint only some fields have, from common to rare, each opening with a sentence that names the fields that have it, or, when fewer fields lack it, those as "Every Sylament field except …" (each class as inline code, subclasses included), and showing them on one of those fields,** because a developer of any field scans one page for what the field can do, the opening tells whether the section applies, and a custom field extends `Field` without the trait-composed names.
- **Write no list of a field page's features:** the compiler writes the feature tags under its title from its `component` key (`public-docs.md`), "Common features" and one per Field features `##` the field has, then "Common constraints" and one per Validation `##` (a forms concept page applies to every field and takes none), through the section map in `apps/website/src/Page/FieldFeatures.php`, because a list derived from the code cannot drift.
- **Keep every opener's field list and the section map equal to the code:** `tests/Architecture/FieldFeaturesTest.php` derives the fields from `ComponentRegistry::componentsUsing()`, reads the "except" form as its complement, fails on a `##` of either page that is neither a group nor in the map, and on a field page without `component`, so adding a section, moving its anchor or a trait gaining a composer changes the map and the opener in the same change.
- **Show a name whose preview would act on the docs page itself as a `no-preview` example** (`autofocus()` would take the page's focus), because a preview must leave the page as the developer found it.

## Size

- **Give a feature a page of its own once its section passes about one screen (40 lines), split Field features past about 250 lines, 20 sections or 20 previews, and merge a page under about 40 lines back,** because a page past those sizes stops being skimmable, and one under them is too thin to stand alone.

Background: `docs/internals/website.md`, "Why shared field features have one page".
