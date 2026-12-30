---
paths:
  - "packages/*/assets/src/styles/**"
description: How component stylesheets are written, scoped and colored, and what the CSS build generates.
---
# CSS rules

- **Select a component by its semantic `sy-<code>-<name>` class (support's carry no code: `sy-input`);** Tailwind scans no templates (`source(none)`), so the stylesheet is the only place a utility takes effect.
- **Write one file per component, `styles/components/<name>.css`, with `@apply`,** and import it into the package's aggregator (`styles/index.css`, support's `styles/components.css`) with `layer(components)`; support's `index.css` raw-imports every package's aggregator, as the precompiled sheet's build entry and the source entry a custom theme compiles, so a new package's aggregator joins it only once `sylament/panels` requires that package, or a theme compiled from a panels install fails to resolve it.
- **Ship every rule inside a cascade layer** (Tailwind's flat `theme`, `base`, `components`, `utilities`, declared at the top of support's `core.css`), so a host's unlayered CSS overrides Sylament without `!important`.
- **Never write `!important` or Tailwind's `!` modifier in a component stylesheet (`styles/components/`),** save where an inline style a third-party library writes must be beaten, and list that exception in `docs/internals/stability.md` and in the `!important` table of `docs/public/customization/css.md`, because a layered `!important` beats the application's unlayered CSS, which the promise says always wins.
- **Make a rule that must beat a shared focus or state chain repeat that chain,** as `fused-group.css` repeats the input wrapper's, never force it with `!`, for the same reason.
- **Place a utility by how widely it is needed:** nest it under the component's class when one component needs it (support's `fieldset.css`), make it a package-prefixed class when several components of one package do (panels' `.sy-pa-skip-link`), and move it, code-less, to support's `utilities.css` once two packages do (`sy-sr-only`; `sy-prose`, a sheet of its own in the same layer, for its length); a class is then shared exactly as widely as it is used.
- **Move a component's skin to support's `styles/components/` (imported in its `styles/components.css`) once a second package emits its class, under Filament's support name with no code (`.sy-input`, `select.sy-select-input`, `.sy-toggle`), and move with it a skin Filament files beside it (`.sy-radio-input`),** leaving in the first package only the rules of classes the other never renders (forms' `.sy-fo-textarea`, `.sy-fo-select-ctn`); a rule lives where its emitters are, and a class two packages emit carries no code.
- **Pass a per-instance value as an inline CSS variable, never a dynamic class;** prefix a new one as `shipped/stability.md` says (`--sy-` for a token applications set or read, `--_sy-` for a component-local knob) and keep a Filament-verbatim set (the grid's `--cols-*`) unprefixed.
- **Put a declaration every element of a panel page must inherit, such as the panel's font and `--_sy-font-sans`, on `.sy-pa-document` (the Document's `<body>`), never on `.sy-pa-body`;** the Document renders the notifications outlet beside the layout, outside `.sy-pa-body`, so the outlet would miss it.
- **Read colors through the `--sy-*` tokens,** and in plain CSS write `var(--sy-gray-950)`, never `var(--color-gray-950)` or another Tailwind variable: `--sy-*` is the runtime palette, while `--color-*` is only Tailwind's compile-time alias of it, and `theme(inline)` declares none of Tailwind's variables.
- **Never hardcode a shade a contrast policy picks;** read its slot variable (`text-(--sy-text)`), since palettes do not share a lightness curve and one fixed shade fails contrast on some.
- **Hardcode a shade only where the element's policy returns `[]`** (icons do); an empty policy means the stylesheet picks the shade.
- **Read only a slot the element's policy sets;** an unset slot paints its default in silence, which `ColorPolicyStylesheetTest` catches by scanning these files.
- **Write dark styles with the `dark:` variant, never a `prefers-color-scheme` query;** the variant is class-based (`@variant dark (&:where(.dark, .dark *))`) because the page, or the theme switcher, decides by putting `.dark` on `<html>`, and `base.css`'s `:root.dark { color-scheme: dark }` is the one rule that follows that class outside a component.
- **Never ship preflight page-wide;** `scope-preflight.mjs` regenerates it scoped to `.sy` markup, so a host page is never reset.
- **Keep `fonts.css` a sibling of support's `index.css`;** its relative `url('./fonts/…')` resolves only because source and built output sit at the same depth.
- **Keep `fonts.css`'s `format('woff2-variations')`,** the legacy keyword copied verbatim from `@fontsource-variable/inter`; the modern `format('woff2') tech('variations')` drops older engines the vendor still targets.
- **Never select a class a third-party JS library emits bare at the top level;** hand the library a `sy-` class through its own settings, or nest under the `sy-` class of the element it builds inside, since the stylesheet is page-wide.
- **Never import a redistributed vendor stylesheet bare;** add it to `scope-vendor-css.mjs`, which rewrites it under the component's class and renames its keyframes.
- **Never hand-edit a `*.generated.css`, and commit it with the rebuild that changed it;** support's `build:css` regenerates all of them from the installed packages, and a custom theme compiles them from an install that has no `node_modules` to regenerate them.

Background: `docs/internals/styling.md`, `docs/internals/assets.md`, `docs/progress/support/color-policies.md`.
