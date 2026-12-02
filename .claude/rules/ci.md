---
paths:
  - "/.github/**"
description: How the CI workflow pins its actions and scopes its secrets.
---
# CI rules

- **Pin every `uses:` to a full commit SHA with its version as a comment** (`actions/checkout@<sha> # v7.0.1`), because a tag can be moved to other code, and Dependabot reads the comment to bump both.
- **Take the SHA from `git ls-remote --tags https://github.com/<owner>/<repo>.git refs/tags/<tag> 'refs/tags/<tag>^{}'`, the `^{}` line when there is one,** because an annotated tag's own line names the tag object, not the commit.
- **Keep a secret in an environment limited to the refs that use it, never in the repository's secrets** (`production`: `main`; `split`: `main` and tags), because a workflow edited on any pushed branch can read a repository secret.
- **Hand a secret to the step that uses it, never to the whole job,** so no other step, a third-party action included, receives it.

Background: `docs/internals/monorepo.md`, `docs/internals/website.md`.
