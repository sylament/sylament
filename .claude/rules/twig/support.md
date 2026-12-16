---
paths:
  - "packages/support/templates/components/**"
description: Which tests to run before changing a support component template that other packages render.
---
# Support template rules

- **Before changing a support component template,** find what renders it with `grep -rlE 'SylamentSupport:<Name>([^A-Za-z0-9]|$)' packages/*/templates tests/Packages` and run `tests/Packages/<Pkg>` of each hit's package plus those of packages rendering the hit's templates; `InputWrapper` alone is rendered directly by forms, tables and panels.

Background: `docs/internals/test-infrastructure.md`.
