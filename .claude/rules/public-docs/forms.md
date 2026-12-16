---
paths:
  - "/docs/public/forms/**"
description: Which forms page each form field name lives on, the forms features and concept pages, and a field page's feature tags.
---
# Forms docs rules

These lines bind the homes of `public-docs/homes.md` and the page types of `public-docs/page-types.md` to the forms pages, and win over them where they differ.

## Homes

- **Field features (`forms/fields.md`) is the fields' features page: give a name every field has, or several fields share through a trait, a section there, unless a line below gives it another home,** because a developer of any field looks for it in one place.
- **Give every constraint name a section on Validation (`forms/validation.md`), the concept page of constraints** (`required()` with `markAsRequired()`, length limits, value bounds, item counts, nested constraints, `accepted()`), **except a kind of input that also sets the input's type (`email()`, `numeric()`) and a constraint only one field has (`FileUpload`'s `maxSize()`), which stay on their field's page,** because a developer who validates looks for every rule in one place, and those examples need that field.
- **Give a name that places a component in a grid (`columnSpan()` and its family, `grow()`) a section on the Layout page (`schemas/layout.md`), and a state hook one on Reactive fields (`forms/reactive-fields.md`: `live()`, `afterStateUpdated()`) or Field lifecycle (`forms/field-lifecycle.md`: `formatStateUsing()`, `dehydrated()`), though every field has them,** because a developer looks for them with the grid or with state, not with one field.
- **Give `disabled()`, `hidden()`, `visible()` and `default()` sections on Field features, though schemas declares them,** because form developers look for them there.
- **Keep the options family (`options()`, enum options, groups, `disableOptionWhen()`, search, `relationship()`, `allowHtml()`) on Select, and the option names Select lacks (`descriptions()`, `gridDirection()`) on Radio, and on another option field's page name the ones it has in one sentence of its opening, linked to their home,** because its examples need an option field, Select is the one most applications use, and a copy on each option field would drift.
- **Home `DatePicker` and `TimePicker` on Date-time picker (`forms/date-time-picker.md`) and `ViewField` on Custom fields (`forms/custom-fields.md`), since every name they have is `DateTimePicker`'s or `Field`'s,** because a page holding only `make()` is too thin to stand alone.
- **Keep `native()`, `inline()`, Select's `placeholder()` default and `required()` on a checkbox or a toggle on each field's page,** because each behaves differently per field (`public-docs/homes.md`).
- **Give a name that acts only inside a repeater (`fixIndistinctState()`, `disableOptionsWhenSelectedInSiblingRepeaterItems()`) to the Repeater page (`forms/repeater.md`), and a row linked there on each field page that has it, in the closing table of the section it fits or else of the page's first section,** because its example needs a repeater.

## Shapes

- **Shape Field features as a features page and Validation as a concept page with a features page's groups (`public-docs/page-types.md`), their groups `## Common features` and `## Common constraints`, the "except" form of an opening reading "Every Sylament field except …",** because a custom field extends `Field` without the trait-composed names.
- **Write no list of a field page's features, and explain on a field page no name whose home is Field features or Validation:** the compiler writes the feature tags under its title from its `component` key (`public-docs/pages.md`), "Common features" and one per Field features `##` the field has, then "Common constraints" and one per Validation `##` (any other forms concept page applies to every field and takes none), through the section map in `apps/website/src/Page/FieldFeatures.php`, because a list derived from the code cannot drift.
- **Keep every opener's field list and the section map equal to the code:** `tests/Architecture/FieldFeaturesTest.php` derives the fields from `ComponentRegistry::componentsUsing()`, reads the "except" form as its complement, fails on a `##` of either page that is neither a group nor in the map, and on a field page without `component`, so adding a section, moving its anchor or a trait gaining a composer changes the map and the opener in the same change.
- **Show a name whose preview would act on the docs page itself as a `no-preview` example** (`autofocus()` would take the page's focus), because a preview must leave the page as the developer found it.

Background: `docs/internals/website.md`, "Why a kind's shared names have one page".
