---
paths:
  - "/tests/Fixtures/templates/**"
  - "/tests/Fixtures/templates_overrides/**"
  - "/tests/Fixtures/templates_overrides_live_shell/**"
  - "/tests/Fixtures/templates_overrides_bundle_path/**"
description: How a fixture template changes what an anonymous component renders, at its call site or in an override.
---
# Fixture template override rules

- **Change a region a caller fills with `<twig:block name="x">` at that call site, never through an override of block `x` in an anonymous component,** because the caller's embedded template is the most-derived child, so its fill beats the override.
- **Declare no `{% props %}` in an override that `{% extends %}` an anonymous component's template,** because every parent prop it does not redeclare silently falls back to its default; a full replacement declares its props itself.

Background: `docs/internals/templates.md`.
