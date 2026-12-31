---
description: The state contracts a user's enum implements to give its cases a color, description, icon, label or collapsed state, the ScalableIcon contract for size-aware icon sets, the formatting defaults a formatter reads off its host, and the ConfiguresDefaults hook an application's app-wide defaults run from.
ports:
  - vendor/filament/support/src/Contracts/Collapsible.php
  - vendor/filament/support/src/Contracts/HasColor.php
  - vendor/filament/support/src/Contracts/HasDescription.php
  - vendor/filament/support/src/Contracts/HasIcon.php
  - vendor/filament/support/src/Contracts/HasLabel.php
  - vendor/filament/support/src/Contracts/ScalableIcon.php
owns:
  - packages/support/src/Contracts/
---
# Contracts (support)

Each contract ported from Filament declares the methods Filament's does, with `Twig\Markup` where Filament's declares `Htmlable` ([translations](../translations.md#idiom)), and the two text contracts also admit a `TranslatableInterface`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Collapsible::isCollapsible()` / `isCollapsed()`](../../../packages/support/src/Contracts/Collapsible.php) | [`Contracts/Collapsible.php`](../../../vendor/filament/support/src/Contracts/Collapsible.php) | done | — | [navigation-group.md](../panels/navigation-group.md) |
| [`ConfiguresDefaults::configureDefaults()`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) | — (an application service provider's `boot()`) | done | — | [diverges](#app-wide-defaults-run-from-a-configuresdefaults-service-not-a-service-provider) |
| [`HasColor::getColor()`](../../../packages/support/src/Contracts/HasColor.php) | [`Contracts/HasColor.php`](../../../vendor/filament/support/src/Contracts/HasColor.php) | done | — | [semantics](#three-support-symbols-are-named-hascolor-and-this-one-is-the-state-contract) |
| [`HasDescription::getDescription()`](../../../packages/support/src/Contracts/HasDescription.php) | [`Contracts/HasDescription.php`](../../../vendor/filament/support/src/Contracts/HasDescription.php) | done | — | [diverges](#text-a-contract-answers-may-be-a-message-which-its-reader-translates) |
| [`HasDefaultDataFormattingSettings` — the five defaults a formatter reads](../../../packages/support/src/Contracts/HasDefaultDataFormattingSettings.php) | — (Filament reads them off its `Table` or `Schema`) | done | — | [semantics](#an-applications-component-may-name-the-formatting-settings) · [has-default-data-formatting-settings.md](has-default-data-formatting-settings.md) |
| [`HasIcon::getIcon()`](../../../packages/support/src/Contracts/HasIcon.php) | [`Contracts/HasIcon.php`](../../../vendor/filament/support/src/Contracts/HasIcon.php) | done | — | — |
| [`HasLabel::getLabel()`](../../../packages/support/src/Contracts/HasLabel.php) | [`Contracts/HasLabel.php`](../../../vendor/filament/support/src/Contracts/HasLabel.php) | done | — | [diverges](#text-a-contract-answers-may-be-a-message-which-its-reader-translates) |
| [`ScalableIcon::getIconForSize()`](../../../packages/support/src/Contracts/ScalableIcon.php) | [`Contracts/ScalableIcon.php`](../../../vendor/filament/support/src/Contracts/ScalableIcon.php) | done | — | — |

## Semantics

### An application's component may name the formatting settings

`HasDefaultDataFormattingSettings` is public, because a component of an application that composes [`CanFormatState`](can-format-state.md) names it as the return type of its `getDataFormattingSettings()`, answering its table or its schema.

### Three support symbols are named `HasColor`, and this one is the state contract

[`Contracts\HasColor`](../../../packages/support/src/Contracts/HasColor.php) is implemented by a user's enum, so that a field or a column can color an option or a cell from its value.
Forms' [`HasColors`](../../../packages/forms/src/Components/Concerns/HasColors.php) and support's [`HasStateColor`](../../../packages/support/src/Components/Concerns/HasStateColor.php) read it.
[`Components\Concerns\HasColor`](../../../packages/support/src/Components/Concerns/HasColor.php) is the trait that gives a component `color()`, `defaultColor()`, `getColor()` and `hasColor()`.
[`Colors\Contracts\HasColor`](../../../packages/support/src/Colors/Contracts/HasColor.php) is the contract every color policy implements, declaring `getColorMap()`.
Filament has the same clash: its infolists `Concerns\HasColor` trait imports the enum contract `as ColorInterface`, and `HasStateColor` here imports it `as ColorContract` for the same reason.

## Divergences

### App-wide defaults run from a `ConfiguresDefaults` service, not a service provider

A Filament application calls its static setters and app-wide `configureUsing()` in a service provider's `boot()`, which Laravel runs once per application boot.
Symfony has no service provider, and the kernel's own `boot()` is no substitute: `Kernel::handle()` calls it on every request and `parent::boot()` returns early once booted, so the lines an override adds after it run again per request, and a long-lived kernel (a worker, a `disableReboot()` test client) collects one more registration each time.
A bundle's `boot()` runs only on a real boot, but an application has no bundle of its own.
So an application implements [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php), which support's `build()` autoconfigures with the `sylament.configures_defaults` tag (`SylamentSupportBundle::CONFIGURES_DEFAULTS_TAG`), and support's `boot()` runs each tagged service's `configureDefaults()` right after the static instances boot, in the tagged iterator's order, so a tag's `priority` orders them.
Each real boot runs them once, into the fresh component manager [a reboot starts from](component-manager.md#a-reboot-starts-from-an-empty-manager), and a `boot()` call on a booted kernel runs nothing.
The service takes its dependencies through its constructor, as any service does.
Where each kind of default lives is in [php.md](../../internals/php.md#where-a-default-lives).

### Text a contract answers may be a message, which its reader translates

[`HasLabel::getLabel()`](../../../packages/support/src/Contracts/HasLabel.php) and [`HasDescription::getDescription()`](../../../packages/support/src/Contracts/HasDescription.php) return `string|Markup|TranslatableInterface|null`, where Filament's return `string | Htmlable | null`.
A user's enum is built by PHP, not by the container, so no translator can reach it, and the component reading the contract translates what it answers through its own [`translateText()`](component.md#a-message-is-translated-through-an-injected-translator-which-a-new-built-component-lacks) before any test, cast or concatenation.
Its readers are listed in [i18n.md](../../internals/i18n.md#where-no-translator-sits-on-the-source-the-reader-translates).
A plain string stays a literal, as in Filament, and every implementation declaring the narrower return type stays valid, because PHP lets an implementation narrow a return type.
