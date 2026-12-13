---
description: The Html schema component, which prints its content as raw HTML with no wrapper element.
ports:
  - vendor/filament/schemas/src/Components/Html.php
owns:
  - packages/schemas/src/Components/Html.php
  - packages/schemas/templates/partials/Html/
---
# Html (schemas)

[`Sylament\Schemas\Components\Html`](../../../packages/schemas/src/Components/Html.php) extends the schemas [`Component`](component.md).
Its template, [`Html/index.html.twig`](../../../packages/schemas/templates/partials/Html/index.html.twig), prints a string or a `Twig\Markup` unescaped and `null` as nothing, as Filament's `toEmbeddedHtml()` does.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(string\|Markup\|Template\|TranslatableInterface\|Closure\|null $content)`](../../../packages/schemas/src/Components/Html.php) | [`Html::make()`](../../../vendor/filament/schemas/src/Components/Html.php) | done | — | — |
| [`content()` / `getContent()`](../../../packages/schemas/src/Components/Html.php) | [`Components/Html.php`](../../../vendor/filament/schemas/src/Components/Html.php) | done | — | [semantics](#a-message-prints-as-the-markup-it-translates-to) |
| [`Html/index.html.twig`](../../../packages/schemas/templates/partials/Html/index.html.twig) | [`Html::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/Html.php) | done | — | [component.md](component.md#each-template-ports-a-php-toembeddedhtml-not-a-blade-view) · [semantics](#extraattributes-reaches-nothing-because-the-component-renders-no-element-of-its-own) |
| `HasEmbeddedView` contract / `toEmbeddedHtml()` | [`Html::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/Html.php) | skipped | — | [diverges](../support/view-component.md#render-returns-a-string-the-htmlable--embedded-view-machinery-is-dropped) |

## Semantics

### extraAttributes() reaches nothing, because the component renders no element of its own

`extraAttributes()` is accepted and reaches no element, as in Filament: the template prints the content bare, with no root element to carry the attributes.
Put the attributes in the content's own markup, or in the components that markup holds.
A `configureUsing()` registered on `Component` sets them on every component, `Html` among them, and the call is right for the components that do render an element, so nothing refuses it.

### A message prints as the markup it translates to

`content()` takes a message, and `getContent()` translates it into a string that the template prints raw, exactly as it prints a plain string.
`content()` also takes a [`Template`](../support/helpers.md#template-names-a-template-that-a-getter-renders-once-per-request), which `getContent()` renders to a `Markup` before it translates, as every human-text getter does ([component.md](../support/component.md#a-template-renders-in-the-getter-through-an-injected-renderer-which-a-new-built-component-lacks)).
A message parameter carrying markup therefore stays markup here, and the application owns what it interpolates, with a message as with a string; the toolkit's own catalogue messages are plain text.
