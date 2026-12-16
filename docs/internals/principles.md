# Principles

Sylament ports Filament's API to Symfony. These are the stances that decide what
that means when the two pull in different directions. [CLAUDE.md](../../CLAUDE.md)
states both above its porting rules, which they outrank; this file holds the
reasoning behind each.

Each one states the position, the test that makes it decidable, and what it does
*not* cover. They are judgment rules, not gates — nothing in CI checks them.
Where one is knowingly broken, the
[divergence convention](trail.md#divergences-are-addressable) is where
the reason gets written down.

## 1. Symfony idiom, not Laravel idiom

Sylament is a Symfony toolkit, built for Symfony applications and for developers
who write Symfony. The framework's conventions are the house style, and a Laravel
pattern does not become acceptable here by arriving through Filament.

**What this binds is how a thing is built. What it exempts is what the user
types.** `Action::make('save')->label(fn ($component) => …)` stays exactly as it
is — Filament's public API is the product, and a migrating user greps for it.
The principle governs everything behind that surface.

### The test

Laravel origin is what makes a pattern worth examining. It is never the verdict:
plenty of good ideas are Laravel's, and a pattern we invent ourselves fails this
test just as easily. What is rejected is the property, not the pedigree.

1. **A dependency that arrives from anywhere but `$this`.** Facades, ambient
   globals, service location, static reach into a service. Symfony's answer is
   constructor injection on a container-built object, or `#[Required]` setter
   injection. A static method that needs a dependency is a signal to drop
   `static`, not to add a locator.
2. **An API that neither PHPStan nor an IDE can see.** `__call()`-based method
   injection, magic properties, string-addressed dispatch — this is why
   [Macroable is not ported](../progress/support/component.md#macroable-is-not-ported).

The test has already turned down a convenient shortcut: a `sylament.injectable`
tag plus a static registry of the tagged services, which would give a static
method `app()`-style reach into the container. It is service location under
another name, and it makes the pattern the test rejects comfortable to write, so
a static context that needs a service drops `static`, or its holder becomes a
container service.

Reimplementing something Symfony already ships is the same mistake wearing a
different hat, but it has nothing to do with Laravel and is governed by
[§2](#2-prefer-the-ecosystem-over-invention) instead.

### What passes

A pure value transformation with no framework coupling, whoever wrote it first.
`blank()` and `filled()` are Laravel's, and they are namespaced free functions
over `mixed` — no container, no global state, nothing a Symfony developer has to
learn. Copying a *function* is not importing an *idiom*.

A closure parameter filled from the container by its type passes, though it
resembles Laravel's method injection: Symfony resolves a controller action's
arguments the same way (`ServiceValueResolver`), the dependency is declared in a
signature PHPStan reads, and a private service is refused with the constructor
route instead
([component.md](../progress/support/component.md#closure-resolution-lives-in-a-service)).

**Naming is out of scope.** This principle governs mechanisms, not vocabulary.
A method name Laravel also uses — `*OrFail`, `make()`, `configure()` — costs a
Symfony developer nothing to read and takes nothing away from the framework. The
question is never whether a word appears in Laravel; it is whether the thing
behind it makes Symfony behave less like Symfony. `getSchemaComponentOrFail()`
was briefly renamed to dodge an Eloquent association, which was this principle
misapplied by the person who had just finished writing it — evidence enough that
the limit was worth stating.

Deferral is also not rejection. `Conditionable` and `Tappable`
[are skipped](../progress/support/component.md#conditionable-and-tappable-are-not-ported)
because nothing wants them yet, and that note says so in as many words — a later
need reverses it without reopening this principle.

### Mechanisms, not names

[`translations.md`](../progress/translations.md#idiom) maps the idiom translations a
migrating user greps for, mechanisms included (`Htmlable` → `Markup`, Blade → Twig,
`__()` → a message). These are the mechanisms behind the first principle, which have
no rename to record because the Laravel side is simply absent.

| Laravel | Sylament |
| --- | --- |
| `app()`, facades, `resolve()` | constructor or `#[Required]` injection |
| `data_get()` / `Arr::get()` against an object | `symfony/property-access` |
| `__()` | an injected translator ([translations.md](../progress/translations.md#idiom)) |
| `config()` | bundle configuration and injected parameters |

The table is not exhaustive, and an unmapped case is a decision waiting to be
made rather than a license to reach for the Laravel shape. Validation was the
open one, and it is settled: Filament emits Laravel rule strings, which have
no Symfony analogue, so
[`rule()` and `rules()` became `constraint()` and `constraints()` over Symfony `Constraint` objects](../progress/forms/can-be-validated.md#rule-and-rules-become-constraint-and-constraints-over-symfony-constraint-objects).

## 2. Prefer the ecosystem over invention

Symfony's ecosystem is a reason to choose Symfony, so Sylament uses it rather
than routing around it: `symfony/ux-icons` renders icons,
`symfony/ux-twig-component` renders components, `symfony/stimulus-bundle` wires
behavior. When something we need already exists there, adopting it is the
default and building our own is the case that has to be argued.

### Four rungs, not two

"Use it or build it" is a false binary. In order of preference:

| Rung | What it means | Example |
| --- | --- | --- |
| **Use** | The package fits. Depend on it directly. | ux-twig-component, StimulusBundle |
| **Wrap** | The package works, our API differs. Their maintenance, our ergonomics. | `IconManager` over ux-icons' `IconRendererInterface` |
| **Fill a gap beside it** | Keep the package, add only the piece it lacks. | `PropertyAccessor`'s array trio beside `symfony/property-access` |
| **Replace** | Build our own instead. | — nothing today |

### "We can do it better" means wrap

Wrapping answers almost every version of that thought, and
[`IconManager`](../../packages/support/src/Icons/IconManager.php) is the shape: it
holds ux-icons' `IconRendererInterface`, exposes the API our components want, and
throws naming `UXIconsBundle` when the package is absent. We get the API we
wanted; they keep maintaining the renderer.

Replacing outright needs a **named, checkable gap** — a sentence a reader could
prove wrong.
[`PropertyAccessor`](../progress/schemas/property-accessor.md#the-detached-array-trio-ports-laravels-arr-helpers-because-propertyaccess-is-host-only-and-has-no-key-removal)
sets the standard: *PropertyAccess is host-only and has no key removal.*

Not sufficient, in any combination: cleaner, nicer API, we only need a tenth of
it, their naming is off, it pulls in too much.

### Adopting still costs a dependency

Preferring the ecosystem does not suspend the
[dependency-declaration rules](../../.claude/rules/repository/manifests.md),
which are deliberately strict about which package declares what. Nor does it make
adoption automatic: a new dependency is proposed and agreed, never added in
passing. A package we adopt is a package every consumer installs — the ecosystem
is the default, not a free pass.

### Dev tools: the same rungs, a wider circle

The checks and machinery around the code climb the same rungs, but the circle is
wider: a well-known dev tool beats a check of our own whoever maintains it,
because a dev tool never ships, so it costs an install in this repository and
nothing in an application.

A tool replaces a check when its shipped rules, configured, catch every fault the
check's planted cases plant. Configuring a shipped rule is using the tool; a rule
we write inside it (a PHPStan rule class, a GritQL plugin, a Pest closure) is
still our own code. A tool that misses a planted fault replaces only the part it
catches, and the rest stays ours.

"Well-known" means a 1.0 or later release, a release within the last year and
installs in the hundreds of thousands a month; a pre-1.0 tool does not qualify,
however good. Each vendor is still signed off one at a time, with a row in
[the grants table](dependencies.md#third-party-grants). What a package requires
at runtime stays inside the Symfony circle.
