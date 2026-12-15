---
paths:
  - "packages/*/templates/components/**"
description: How a tag component's own template defaults its props and merges a caller's style.
---
# Twig component rules

- **Give every prop a default, save an object the template reads on its first lines and cannot render without (a `field`, an `action`, a `paginator`), which stays bare so a call without it throws,** and never read a variable the template does not declare; the block form `<twig:X>…</twig:X>` inherits the caller's context (`<twig:>` has no `only`), so a defaultless prop is silently filled there from a same-named caller variable, while the self-closing form throws `Prop "<name>" should be defined.`
- **Merge `style` by hand in a component's `attributes.defaults()`**: `attributes.without('style').defaults({style: sy_styles(ours, attributes.all.style ?? null)})`, ours first so the caller still wins per property; `ComponentAttributes::defaults()` appends only `class`, `data-controller` and `data-action`, so a caller's `style` would silently wipe an inline colour palette.

Background: `docs/internals/templates.md`.
