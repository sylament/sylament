---
paths:
  - "packages/*/src/Commands/**"
  - "packages/*/stubs/**"
description: How a maker keeps its runs apart, what its stubs may call and how it refuses an unported option.
---
# Maker rules

- **Reset every per-run property at the start of `interact()` and of `generate()`,** because a maker is a shared service, so one run's answer otherwise survives into the next.
- **Make a stub call only what the class it extends declares, and have the maker's test use the generated class as an application would (render a component), or analyze it with PHPStan at level max when only a compiled panel runs it,** because nothing else runs a stub's output.
- **Refuse an unported Filament option: leave it undeclared so Console rejects it, throw naming an unported value of a ported option, or throw naming a ported option the other arguments leave without effect (`--resource-namespace` or a non-custom `--type` without `--resource`); never accept and ignore it,** because an ignored option reads as done.

Background: `docs/progress/panels/makers.md`, `docs/progress/infolists/makers.md`, `docs/progress/forms/makers.md`, `docs/progress/schemas/makers.md`, `docs/progress/support/makers.md`, `docs/progress/tables/makers.md`.
