---
paths:
  - "/apps/website/src/**"
  - "/apps/website/shell/**"
  - "/apps/website/config/**"
  - "/apps/website/package.json"
description: How the docs compiler's kernel, the head contract and the Starlight shell are kept.
---
# Website compiler and shell rules

- **The compiler lives in `apps/website/` (`Sylament\Website\`) and renders examples through its own kernel, a default install of Sylament's bundles, never the root suite's fixture kernel;** the fixture kernel overrides templates and draws placeholder icons, and a preview must show what an application renders. Configure it only as an application would.
- **Keep the head contract in its order, written once by `AssetWriter`:**
  1. `<style>@layer starlight, properties, theme, base, components, utilities;</style>`, without which Starlight's later layers override Sylament's previews;
  2. the importmap from `apps/website/config/importmap.php`, which must map `@symfony/ux-live-component`, because support's live-host module imports it and a missing entry fails every controller that imports `@sylament/support`, which only the controllers that import nothing from it survive;
  3. support's `index.css` and `fonts.css`;
  4. the bootstrap module, which registers UX's `live` controller, then every controller a package's `symfony.controllers` declares (the file upload's excepted) under its StimulusBundle identifier, wakes the backend once when the document holds a live root, bridges Starlight's `data-theme` to Sylament's `.dark`, and clears the state a `submit` preview printed at the first write to that preview's model (UX's `model:set` hook).

  The compiler writes it to `head.json`, which `shell/astro.config.mjs` hands to Starlight, and into every frame with Sylament's own layer order. A frame also gets a classic inline script just before the bootstrap module, after the panel document's own theme script, that sets `.dark` from the page's `data-theme`, because the module is deferred and the frame would first paint in the system's scheme.
- **Never write a sidebar entry in the shell:** the compiler writes `sidebar.json` from `docs/public/navigation.yaml`, and `shell/astro.config.mjs` only reads it and hands it to Starlight, so an entry added there would be missing from `llms.txt`.
- **Map every bare specifier a dist file imports in `config/importmap.php`:** a third-party library as an exact-version jsDelivr `+esm` URL, `@symfony/ux-live-component` and `@sylament/support` as their copies under `/sylament/`; `ImportmapTest` fails on a missing one.
- **Never add Starlight's Tailwind plugin:** its layer order reuses Sylament's Tailwind layer names; the look goes in through Starlight's variables in `shell/src/styles/docs.css`, which reads the tokens in `tokens.css`, with as few rules and component overrides as possible.
- **Keep `shell/src/components/PageTitle.astro`, the shell's one component override, a wrapper:** it renders Starlight's own title, then the link and the copy button of the page's `markdownUrl` frontmatter and the tags of its `featureTags`, which the compiler writes and `shell/src/content.config.ts` declares, because Starlight's schema drops an undeclared key, and a replaced shell only renders or ignores a key.
- **Start every `docs.css` selector at a Starlight structure or at a `sy-docs-` element the compiler or a docs host writes, and never let one restyle Sylament's markup, placing a notification on the page excepted:** the file is unlayered, so it beats Sylament's own layers, and a preview must keep the panel's look.
- **Keep `--force` on the site build:** Astro's content cache keeps a page's link to the code-block stylesheet, whose name changes with every code-block setting.
- **Pin `astro`, `@astrojs/starlight` and `wrangler` to exact versions in `apps/website/package.json`, and commit `apps/website/pnpm-lock.yaml` with it;** Starlight is pre-1.0 and its minors break, and the site installs on its own (`pnpm --dir apps/website install`), outside the root workspace, whose lockfile must not grow Astro's tree.
- **Never edit or commit what `shell/scripts/sync.mjs` copies in** (`shell/src/content/docs/docs/`, `shell/src/assets/brand/`, `shell/public/{assets,sylament,docs-frames,docs}/`, `shell/public/llms.txt`, `shell/public/favicon.svg`); every build regenerates it, and a `brand/` file reaches the site only this way.

Background: `docs/internals/website.md`.
