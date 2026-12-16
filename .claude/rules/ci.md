---
paths:
  - "/.github/**"
description: How the CI workflow pins its actions and scopes its secrets.
---
# CI rules

- **Pin every `uses:` to a full commit SHA with its version as a comment** (`actions/checkout@<sha> # v7.0.1`), because a tag can be moved to other code, and Dependabot reads the comment to bump both.
- **Share a step sequence several jobs repeat as a composite action, `.github/actions/<name>/action.yml`, called as `$/.github/actions/<name>` without a pin,** because the self-repository form loads it from the workflow's own commit, never from what a step checked out, and GitHub counts it as pinned; keep it at that depth, since `dependabot.yml`'s `/.github/actions/*` is what bumps the pins inside it.
- **Take the SHA from `git ls-remote --tags https://github.com/<owner>/<repo>.git refs/tags/<tag> 'refs/tags/<tag>^{}'`, the `^{}` line when there is one,** because an annotated tag's own line names the tag object, not the commit.
- **Keep a secret in an environment limited to the refs that use it, never in the repository's secrets** (`production`: `main`; `split`: `main` and tags), because a workflow edited on any pushed branch can read a repository secret.
- **Hand a secret to the step that uses it, never to the whole job,** so no other step, a third-party action included, receives it.
- **Run `zizmor .github/` after editing a workflow, and fix its finding or ignore it inline with a reason (`# zizmor: ignore[<rule>] -- why`),** because CI's `workflows` job fails on any.

Background: `docs/internals/monorepo.md`, `docs/internals/website.md`.
