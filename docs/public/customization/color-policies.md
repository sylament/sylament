---
title: Color policies
description: "Color a component of your own, write or replace the policy that picks the shades of an element, and measure contrast."
---

A color policy is a class that implements `Sylament\Support\Colors\Contracts\HasColor` and picks, for one palette, the shade each part of one element paints with.
`sylament/support` provides the contract, the maps that measure contrast and the policies of its own components.
Each package that colors an element ships its own policies.
Palettes do not share a lightness curve, so a policy measures contrast per palette, as [Colors](../styling/colors.md#how-a-component-picks-its-shades) explains.
Write a policy to color a component of your own, or replace a shipped one to change the shades it picks.
The example is the policy of a chip.
Its text is readable on the shade 100 of its palette, and in dark mode on the shade 900.

<Example name="customization/color-policies/chip-policy" no-preview />

## Coloring a component of your own

`sy_color_attributes()` takes the class name of a policy and a color.
It returns the `class` list and the `style` list that color an element through that policy.

A color name returns the classes the policy's map names.

A palette constant or a shade map, as [Colors](../styling/colors.md#what-a-color-can-be) describes, returns the class `sy-color` and a `style` that holds the palette and the slots.

A blank color returns two empty lists.
A name that nothing registered returns `sy-color` and `sy-color-<name>` without a shade class, so the element draws without a color, as [Colors](../styling/colors.md#adding-a-color-of-your-own) warns.

The container's `get()` resolves the policy by its class name, which a Twig string writes with doubled backslashes.
It cannot reach a private service, so a render with a private policy throws a `RuntimeError` that wraps a `ServiceNotFoundException`.
`#[Autoconfigure(public: true)]` makes a policy of your own public.

The classes come from Sylament's stylesheet, which `sylament_styles()` links on a page outside a panel, as [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.

The example is the template of the chip, which takes `color` and `label` from the template that includes it.
It puts the policy's classes and styles on the chip.

<Example name="customization/color-policies/chip" no-preview />

## Writing a color policy

`HasColor` is the interface of a color policy, not the interface of an enum that [Enums](../support/enums.md#coloring-the-cases) explains.
Its `getColorMap()` receives a palette, a map of the eleven shades 50 to 950 to colors.
It returns the shade each slot paints with, such as `['text' => 700]`.

A key is one of eight slots, and any other key makes a render with a color name throw a `LogicException` that names it.

A shade is one of the eleven, and a text slot also takes 0, which is white.

`ComponentColorMap::make()` takes the palette, and each `slot()` call picks the shade of one slot.
`slot()` picks the lightest shade whose contrast against `surface`, the color the slot is painted over, reaches `minRatio`, which is 4.5 unless you pass another.
`shouldStartFromDarkest` searches from the darkest shade, `minShade` and `maxShade` bound the search, and `fallback` is the shade when none reaches the ratio.
`ComponentColorMap::get()` returns the slots set so far.

A policy for an element on the page or a section measures against a shade of the palette named `gray`.
That palette paints those surfaces.
Take `ColorManager` in the constructor.
Its `getColor('gray')` returns the palette a name resolves to in the current panel, as [Colors](../styling/colors.md#changing-the-colors-of-one-panel) explains, or `null` for a name that nothing registered.

A policy returns `[]` when its stylesheet picks the shades itself, and the element still gets `sy-color` and `sy-color-<name>`, which swap the palette.

Sylament keeps a policy's answer for each color as long as the process runs, and a panel's until the request ends.
A policy's map must therefore depend only on the palettes it reads, never on the request or the user.

A slot colors only what its element's stylesheet reads from it, as [Painting the slots in your stylesheet](#painting-the-slots-in-your-stylesheet) shows.
A policy therefore sets the slots that stylesheet reads.
The example measures a chip link, whose text sits on the page instead of on a fill.
It measures against the shade 50 of `gray` in light mode, and the shade 900, a section's background, in dark mode.
It sets the text slot with its hover and dark forms.

<Example name="customization/color-policies/chip-link-policy" no-preview />

| Key | What it colors |
| --- | --- |
| `bg` | The background |
| `text` | The text |
| `hover:bg` | The background while the user hovers the element |
| `hover:text` | The text while the user hovers the element |
| `dark:bg` | The background in dark mode |
| `dark:text` | The text in dark mode |
| `dark:hover:bg` | The background in dark mode while the user hovers the element |
| `dark:hover:text` | The text in dark mode while the user hovers the element |

## Painting the slots in your stylesheet

`sy-color` marks every element a policy colored, and a variable per slot holds the shade the policy picked.
Your stylesheet reads a slot's variable for each shade the policy picks.
It reads a palette variable such as `--sy-color-100` only for a shade no slot holds.

An element colored with a name carries `sy-color` and `sy-color-<name>`, and one colored with a shade map carries `sy-color` alone.

`sy-color-<name>` points `--sy-color-50` to `--sy-color-950` at the shades of the palette `<name>`.
Sylament's stylesheet holds the swap of the six default names, and `sylament_styles()` prints the swap of any other registered name.
A shade map sets the eleven variables inline instead.

Each slot the policy set adds one more class to the element, which gives the slot's variable its shade.
A shade map writes the variable inline.

The variables are set in every mode, so your stylesheet chooses.
It reads `--sy-text` in light mode, and `--sy-dark-text` under `.dark`, the class on `<html>` while the page's mode is dark ([Dark mode](../styling/dark-mode.md)).
Likewise it reads the hover variables under `:hover`.

A stylesheet of your own wins over Sylament's without `!important`, as [CSS classes and tokens](css.md#the-cascade-layers-and-the-load-order) explains.
The example reads the slots of the chip and the chip link.
It also sets the text of every colored [Badge](../support/badge.md) in uppercase, which shows a rule that combines a shipped class with `sy-color`.

```css
.chip.sy-color {
    background-color: var(--sy-color-100);
    color: var(--sy-text);
}

.dark .chip.sy-color {
    background-color: var(--sy-color-900);
    color: var(--sy-dark-text);
}

.chip-link.sy-color {
    color: var(--sy-text);
}

.chip-link.sy-color:hover {
    color: var(--sy-hover-text);
}

.dark .chip-link.sy-color {
    color: var(--sy-dark-text);
}

.dark .chip-link.sy-color:hover {
    color: var(--sy-dark-hover-text);
}

.sy-badge.sy-color {
    text-transform: uppercase;
}
```

| Class | What it marks |
| --- | --- |
| `sy-color` | An element that a color policy colored |
| `sy-color-<name>` | An element colored with the color `<name>` |

| Variable | What it holds |
| --- | --- |
| `--sy-bg` | The shade of the `bg` slot |
| `--sy-text` | The shade of the `text` slot |
| `--sy-hover-bg` | The shade of the `hover:bg` slot |
| `--sy-hover-text` | The shade of the `hover:text` slot |
| `--sy-dark-bg` | The shade of the `dark:bg` slot |
| `--sy-dark-text` | The shade of the `dark:text` slot |
| `--sy-dark-hover-bg` | The shade of the `dark:hover:bg` slot |
| `--sy-dark-hover-text` | The shade of the `dark:hover:text` slot |
| `--sy-color-<shade>` | Shade `<shade>`, from 50 to 950, of the element's palette |

## Leaving gray to the stylesheet

`HasDefaultGrayColor` is an interface with no method, and a policy that implements it leaves the color named `gray` to the stylesheet.
For `gray`, the element then gets no class at all, so it looks as it does with no color.
Its stylesheet paints gray in its `:not(.sy-color)` branch.

Without the interface, `gray` is a palette like any other: the element gets `sy-color`, `sy-color-gray` and the slots the policy measures on the `gray` palette.

The example colors the icon of a chip.
Its policy returns `[]`, so the stylesheet picks the shades, and implements the interface, so a gray icon keeps the gray its own stylesheet paints.

<Example name="customization/color-policies/chip-icon-policy" no-preview />

The stylesheet of the chip icon paints the gray branch and the palette's shades itself.

```css
.chip-icon:not(.sy-color) {
    color: var(--sy-gray-400);
}

.dark .chip-icon:not(.sy-color) {
    color: var(--sy-gray-500);
}

.chip-icon.sy-color {
    color: var(--sy-color-500);
}

.dark .chip-icon.sy-color {
    color: var(--sy-color-400);
}
```

## Replacing a color policy

A color policy is a container service whose id is its class name.
A class of your own marked `#[AsDecorator]` therefore replaces the shipped policy the attribute names, wherever Sylament colors that element.
[Service Decoration](https://symfony.com/doc/current/service_container/service_decoration.html) explains the attribute.
The replacement implements `HasColor` itself, and needs no public service of its own, since the id it replaces stays public.

The replacement applies to the whole application, panels included.
Each shipped policy is an id of its own, so replacing `ButtonComponent` leaves `OutlinedButtonComponent` as it was.

The element's stylesheet reads the slots the shipped policy sets, so the replacement sets those slots.
It implements `HasDefaultGrayColor` when the policy it replaces does, because without it `gray` starts to add classes.
The example replaces the policy of the Badge with one that reads at the AAA contrast ratio, 7 to 1.
It keeps the badge's two text slots.

<Example name="customization/color-policies/high-contrast-badge" no-preview />

Every shipped policy lives in the `Colors\Components` namespace of its package and is a public service, and every one but `Sylament\Infolists\Colors\Components\TextEntryComponent\ItemComponent` and `Sylament\Tables\Colors\Components\TextColumnComponent\ItemComponent` implements `HasDefaultGrayColor`.

| Policy | What it colors |
| --- | --- |
| `Sylament\Infolists\Colors\Components\IconEntryComponent\IconComponent` | The icons of an icon entry |
| `Sylament\Infolists\Colors\Components\TextEntryComponent\ItemComponent` | The values of a text entry not drawn as badges |
| `Sylament\Infolists\Colors\Components\TextEntryComponent\ItemComponent\IconComponent` | The icons beside the values of a text entry |
| `Sylament\Notifications\Colors\Components\NotificationComponent` | A [Notification](../notifications/notification.md#coloring-the-notification), by its color |
| `Sylament\Notifications\Colors\Components\NotificationComponent\IconComponent` | The icon of a notification, by its icon color, or its status without one |
| `Sylament\Schemas\Colors\Components\IconComponent` | A schema [Icon](../schemas/icon.md) |
| `Sylament\Schemas\Colors\Components\TextComponent` | A schema [Text](../schemas/text.md) |
| `Sylament\Support\Colors\Components\BadgeComponent` | A [Badge](../support/badge.md), the selected options of a non-native [Select](../forms/select.md), the badge of a [Tabs](../schemas/tabs.md) tab, and a Text column's badges |
| `Sylament\Support\Colors\Components\ButtonComponent` | A filled [Button](../support/button.md), and the options of [Toggle buttons](../forms/toggle-buttons.md) |
| `Sylament\Support\Colors\Components\DropdownComponent\ItemComponent` | An item of a [Dropdown](../support/dropdown.md#coloring-an-item) |
| `Sylament\Support\Colors\Components\IconButtonComponent` | An [Icon button](../support/icon-button.md) |
| `Sylament\Support\Colors\Components\InputComponent\WrapperComponent\IconComponent` | The prefix and suffix icons of an [Input wrapper](../support/input-wrapper.md) |
| `Sylament\Support\Colors\Components\LinkComponent` | A [Link](../support/link.md), and the browse link in the drop area of a [File upload](../forms/file-upload.md) |
| `Sylament\Support\Colors\Components\ModalComponent\IconComponent` | The icon of a [Modal](../support/modal.md) |
| `Sylament\Support\Colors\Components\OutlinedButtonComponent` | A Button drawn with `outlined` |
| `Sylament\Support\Colors\Components\SectionComponent\IconComponent` | The icon of a [Section](../support/section.md) |
| `Sylament\Support\Colors\Components\ToggleComponent` | A [Toggle](../forms/toggle.md) and a [Toggle column](../tables/toggle-column.md), in both states |
| `Sylament\Tables\Colors\Components\IconColumnComponent\IconComponent` | The icons of an [Icon column](../tables/icon-column.md) |
| `Sylament\Tables\Colors\Components\TextColumnComponent\ItemComponent` | The items of a [Text column](../tables/text-column.md) not drawn as badges |
| `Sylament\Tables\Colors\Components\TextColumnComponent\ItemComponent\IconComponent` | The icons beside the items of a Text column |

## Picking the shades of a button or an icon button

`Sylament\Support\Colors\Maps\ButtonComponentColorMap` and `Sylament\Support\Colors\Maps\IconButtonComponentColorMap` pick the slots of an element whose shades depend on each other, where `ComponentColorMap` picks one slot at a time.
Both return their slots from `get()`, for `getColorMap()` to return.

`ButtonComponentColorMap` finds a text shade for every background shade.
It then takes the first candidate whose background takes light text and whose hover, or else its `alternateHover`, does too.
It takes the light-mode and the dark-mode candidate the same way, each from its own list.
When none does, as for a pale palette, it takes the last candidate added to that list.
That candidate's hover is its `alternateHover` when `hover` does not keep the text on the same side, light or dark, as the background.

It returns all eight slots, and a text shade of 0 is white.

`IconButtonComponentColorMap` returns the four text slots.
In light mode it takes the lightest shade that reaches the ratio on `lightSurface()`.
Up to 500 that shade is the hover, and the text is one shade darker.
Above 500 the text is that shade, and the hover is one shade darker.
In dark mode it takes the darkest shade, up to `darkMaxShade()`, that reaches the ratio on `darkSurface()`, and the hover is one shade lighter.
When no shade reaches the ratio, the light text is 900 with a hover of 800.
The dark text is then 200 with a hover of 100.

The example gives a pill a 700 background with a 600 hover, and an `alternateHover` of 800 in dark mode.
A pale palette such as amber falls back to the last light-mode candidate, a 400 background.

<Example name="customization/color-policies/pill-policy" no-preview />

The glyph policy picks the text shade of an icon over the gray surfaces at the text ratio, 4.5 to 1.
The shade 400 is the darkest it considers in dark mode.

<Example name="customization/color-policies/glyph-policy" no-preview />

| Method | What it does |
| --- | --- |
| `ButtonComponentColorMap::make()` | Takes the palette that `getColorMap()` receives |
| `ButtonComponentColorMap::minContrastRatio()` | Sets the contrast a text shade must reach on its background, `Color::WCAG_AA_TEXT` unless you set it |
| `lightBackground()` | Adds a light-mode candidate: a background shade, its hover shade and an optional `alternateHover`; candidates are tried in the order added |
| `darkBackground()` | Adds a dark-mode candidate, tried as the light-mode ones are |
| `ButtonComponentColorMap::get()` | Returns the eight slots; it throws a `LogicException` unless a light and a dark candidate were added |
| `IconButtonComponentColorMap::make()` | Takes the palette that `getColorMap()` receives |
| `IconButtonComponentColorMap::minContrastRatio()` | Sets the contrast a shade must reach on its surface, `Color::WCAG_AA_NON_TEXT` unless you set it |
| `lightSurface()` | Sets the color the icon sits on in light mode |
| `darkSurface()` | Sets the color the icon sits on in dark mode |
| `darkMaxShade()` | Sets the darkest shade the dark-mode search considers, 500 unless you set it |
| `IconButtonComponentColorMap::get()` | Returns `text`, `hover:text`, `dark:text` and `dark:hover:text`; it throws a `LogicException` unless both surfaces are set |

## Measuring contrast

`Sylament\Support\Colors\Color` measures the contrast that every policy uses.
Each method takes a color as a three- or six-digit hex string, an `rgb()` string or an `oklch()` string.
A color a method cannot read throws an `InvalidArgumentException` naming it.
The example tells whether white text reads on the shade 600 of a registered color.

<Example name="customization/color-policies/brand-contrast" no-preview />

| Method | What it does |
| --- | --- |
| `Color::convertToOklch()` | Returns a color as `oklch(L C H)`; an `oklch()` string passes through as it is |
| `Color::convertToRgb()` | Returns a hex or `oklch()` color as `rgb(r, g, b)` |
| `Color::convertToHex()` | Returns a color as a lowercase hex string; a hex color comes back as written, lowercased |
| `Color::calculateContrastRatio()` | Returns the contrast ratio of two colors, from 1 to 21, in either order |
| `Color::isTextContrastRatioAccessible()` | Tells whether the ratio of two colors reaches `Color::WCAG_AA_TEXT` |
| `Color::isNonTextContrastRatioAccessible()` | Tells whether the ratio of two colors reaches `Color::WCAG_AA_NON_TEXT` |
| `Color::findShade()` | Returns the first shade of a palette whose contrast against a surface reaches a ratio, or `null` when none does |
| `Color::isLight()` | Tells whether the color's OKLCH lightness is at least 0.65 |

The constants hold the contrast ratios of the Web Content Accessibility Guidelines 2.1.

| Constant | What it holds |
| --- | --- |
| `Color::WCAG_AA_TEXT` | 4.5, for normal text at level AA, criterion 1.4.3 |
| `Color::WCAG_AA_LARGE_TEXT` | 3.0, for large text at level AA, criterion 1.4.3 |
| `Color::WCAG_AA_NON_TEXT` | 3.0, for a control or a graphic at level AA, criterion 1.4.11 |
| `Color::WCAG_AAA_TEXT` | 7.0, for normal text at level AAA, criterion 1.4.6 |
| `Color::WCAG_AAA_LARGE_TEXT` | 4.5, for large text at level AAA, criterion 1.4.6 |
