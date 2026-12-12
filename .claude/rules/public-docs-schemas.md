---
paths:
  - "/docs/public/schemas/**"
  - "/docs/public/live-components/schemas.md"
  - "/docs/public/live-components/schemas/**"
description: Which schemas page each schema component name lives on, and how a schema component page points at the names it does not explain.
---
# Schemas docs rules

These lines bind the homes of `public-docs-homes.md` and the page types of `public-docs-page-types.md` to the schemas pages; the names a field has keep the homes `public-docs-forms.md` gives them.

- **Give a name every schema component has, because the base `Component` declares it (`hidden()`, `disabled()`, `record()`, `extraAttributes()`), a section on Component features (`schemas/components.md`), the schema components' features page, and none on a component's page,** because on a component that holds others the name acts on everything inside it (a hidden section's fields are neither validated nor submitted), which one section explains once.
- **Link Component features once in the opening of every schema component page, with the names a developer looks for there,** because only a form field's page gets feature tags, so the opening is where a component page says that the shared names exist.
- **Keep a grid placement on Layout (`schemas/layout.md`), and a state name on Field lifecycle or Reactive fields, linked from the component page that uses it (`statePath()` on a Group),** because those pages already explain the name for layout components as well as fields.
- **Home the names a host calls on its `Schema` (`fill()`, `getState()`, `getData()`, `record()`) and the host's own (`HasSchemas`, `sy_render_schema()`) on Rendering a schema in a Live Component (`live-components/schemas.md`), and the factories that align a slot's content (`Schema::between()`) on Field features,** because a Live Component of your own is where a developer calls the first, and a panel page, which calls them the same way, links its sections, while the factories' examples need a slot.
- **Home `View` on Custom schema components (`schemas/custom-components.md`, `## Rendering a template as a component`),** because it adds only `make()` to `template()` and `templateData()`, which a custom component's template needs too.

Background: `docs/internals/website.md`, "Why a kind's shared names have one page".
