# The website

Why the public docs are a PHP compiler in front of a replaceable Starlight shell, and why the compiler and the shell work as they do. The rules an author follows are in `.claude/rules/public-docs.md`.

## What the docs have to do

The docs live in this repository, in `docs/public/`, so the change that alters a feature also changes its page, and the rendered site is where they are read.
Every documented API shows its code beside the result Sylament renders from that same code: no screenshots, and no second copy of the code that could drift from what the preview shows.
A broken page or example has to fail `composer test`, before merge, not in a site build after it.

## Why a PHP compiler and a replaceable shell

Three other shapes were weighed.

- **Astro and Starlight with Markdoc, the site in its own repository.** Its tag checks would have run only in the other repository, after merge. Markdoc's `{% %}` collides with Twig, which a Twig example's page has to show, and a JavaScript-only toolchain puts no check in `composer test`.
- **Starlight with MDX, the site in this repository.** The content would be written against Starlight's components, tag handling would move into the JavaScript build, and MDX is strict about `{` and `<` in prose, which pages about PHP and Twig are full of.
- **Our own Symfony site, dumped to static HTML.** One toolchain, examples inline and styled by Sylament itself, but we would build and keep the whole docs shell: layout, sidebar, table of contents, search, mobile and accessibility. It remains the fallback shell.

The chosen shape puts everything Sylament-specific in PHP in this repository, where it runs in `composer test`: parsing pages with `league/commonmark`, validating every tag, loading and rendering every example, and slicing the shown code from the example file with `nikic/php-parser`.
Starlight receives finished, plain Markdown and only presents it.
That is why page bodies stay plain Markdown and the compiler writes the one Starlight token, `not-content`: replacing the shell later changes the compiler's output, never the pages.

## Why examples render through a default-install kernel

The compiler boots its own kernel, `Sylament\Website\Kernel`, with Sylament's bundles and the Symfony bundles they need, and nothing else.
The root suite's fixture kernel would be the cheaper choice, but it overrides templates and draws placeholder icons, so its markup is not what an application renders.
A minimal default install rendered markup identical to the fixture kernel's except for the icons, which is the difference that matters.
The kernel turns Iconify off, so the icons an example draws are committed beside the compiler and `docs:check` needs no network in CI.

An action or table example needs a live host, and the compiler drives it through Sylament's testing API, which is how a preview can show a modal already open while the shown code stays the action's configuration.

## Why the head contract

A preview is Sylament's markup inside Starlight's page, so the page's head has to carry what Sylament needs, in an order that was found by breaking it.

- **The layer statement comes first.** Starlight declares its cascade layers after Sylament's stylesheet otherwise, and its later layers then win over Sylament's: inputs rendered 32 px tall instead of 36. Declaring `starlight` before Sylament's own layer names fixes the order once.
- **The importmap maps `@symfony/ux-live-component`** although no preview runs UX's `live` controller. Support's live-host module imports it, every live-aware controller imports that module, and a bare specifier the importmap lacks fails the whole module graph, so a missing entry stopped every controller on the page.
- **The bootstrap registers each controller on its own**, from each package's `symfony.controllers`, as StimulusBundle would. A library that fails to load then stops only the controller importing it, and a `lazy` one such as the file upload's loads only on a page that shows it.
- **The theme bridge** follows Starlight's `data-theme` onto Sylament's `.dark`, in the page and in every frame.

Starlight's Tailwind plugin is ruled out for the same reason as the layer statement: its layer order reuses Sylament's Tailwind layer names.

## Why a preview is inline or framed

Inline is the default: fields, sections, tabs, dropdowns and tables with rows all work inside the docs page, and a reader sees them in the flow of the text.

Two kinds cannot be inline.
An open modal is a `<dialog>` in the top layer, which covers the whole host page, so an opened action renders in an iframe document of its own.
A panel page is a whole document, with its own layout and stylesheets, so it is framed too, with its asset URLs rewritten to the copies the site serves.
A frame is as wide as the docs column, so a panel in one shows its mobile layout.

Inline previews share one page, which brings two constraints the compiler enforces.
Markdown ends an HTML block at a blank line and turns the rest into paragraph fragments, so every blank line inside a preview is removed, with `<textarea>` and `<pre>` content encoded so its newlines survive.
Ids must be unique across the page, so each schema is keyed per example and each live root gets a real id, and the compile fails on any duplicate that remains.

No preview has a server.
UX's `live` controller is stripped, and what runs in the browser alone works, while validation, sorting, saving and opening a modal through its live action need a running application.
A controller that needs a live host stays inert without one rather than throw or show an error state, so a static preview logs nothing.

## Why there is no deploy yet

The site builds on every pull request in CI's `website` job, so a broken shell fails before merge, but nothing is published.
The deploy waits for the brand and a real landing page; it will be a job in this repository's CI after the existing gates, publishing to GitHub Pages.

## Why the browser check is manual

The compile proves that every page parses and every example renders, but not that the controllers in a preview run, or that the console stays clean.
That needs a browser, and a CI job would need a browser dependency the project does not take for it.
So the browser pass is a manual step in the rule, run by whoever adds or changes a page.

## Why the site has its own lockfile

The shell installs `astro` and `@astrojs/starlight` from `apps/website/package.json`, with its own lockfile, outside the library's pnpm workspace, whose lockfile would otherwise grow Astro's dependency tree.
Both are pinned exactly, because Starlight is pre-1.0 and its minor releases break.

## Operating the site

The one-time steps below are the owner's; CI's `website-deploy` job does the rest after every push to `main` that passes every gate.
The first deploy runs from the owner's machine with the same commands as the job, before CI takes over, and after steps 1 to 3.
Export `APP_SECRET` with the exact value given to `wrangler secret put` in step 3 before compiling: locally an unset variable falls back to the development default, the compile succeeds, and the pages ship signed with a secret the container does not hold.
Export `CLOUDFLARE_API_TOKEN` and `CLOUDFLARE_ACCOUNT_ID` too, because Wrangler's OAuth login would otherwise bypass the token, which is then first exercised by CI: `APP_SECRET=<value> composer docs:compile && pnpm --dir apps/website build && CLOUDFLARE_API_TOKEN=<token> CLOUDFLARE_ACCOUNT_ID=<id> pnpm --dir apps/website exec wrangler deploy`.

1. **Create the API token.** In the Cloudflare dashboard, create an account API token scoped to the one account and to the `sylament.com` zone, from the "Edit Cloudflare Workers" template.
   Check that it holds at least:
   - Account, Workers Scripts: Edit;
   - Account, Containers: Edit;
   - Account, Cloudchamber: Edit, which Wrangler uses to build and roll out the container image;
   - Zone, Workers Routes: Edit, which the custom domain in `wrangler.jsonc` needs.

   Durable Objects have no permission group of their own: the Worker script's edit right covers them.
   If the first deploy is refused for the custom domain's DNS record, add Zone, DNS: Edit; the docs do not list it for custom domains, so add it only on that error.
   Containers needs the Workers Paid plan on the account; Workers scripts alone run on the free plan.
2. **Add the GitHub Actions secrets** `CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_ACCOUNT_ID` and `APP_SECRET`, in the repository's Settings, Secrets and variables, Actions.
   Make `APP_SECRET` a long random string, for example the output of `openssl rand -hex 32`.
3. **Set the Worker's secret** with the same value: `pnpm --dir apps/website exec wrangler secret put APP_SECRET`.
   The compile signs every live example with `APP_SECRET` and the container verifies it, so a mismatch makes every interaction fail while the pages still look right.
   Set the secret before the first deploy that serves traffic, and again whenever the GitHub secret changes.
4. **Add a rate-limiting rule** for the backend paths, in the dashboard under the zone's Security, then WAF, then Rate limiting rules.
   - Expression: `starts_with(http.request.uri.path, "/_components/") or starts_with(http.request.uri.path, "/docs-preview") or http.request.uri.path eq "/_wake"`.
     The rule builder's "starts with" and "equals" operators on the Path field joined by Or express the same condition in one rule; one rule per path would take three rules, so it needs a plan with at least three slots (Business).
   - Characteristic: IP, the only one on the Free and Pro plans; Business adds IP with NAT support, and IP is still the right choice.
   - Numbers for the Free plan, whose rule has one slot, a fixed 10-second counting period and a 10-second mitigation timeout: 30 requests per 10 seconds per IP, action Block.
   - On Pro or Business, the period may reach 1 minute (Pro) or 10 minutes (Business) and the timeout longer: 100 requests per minute per IP, block for 1 minute.
   - Why these numbers: a person clicking through a form, table or modal sends a request per click, a few per second at the very most, so a person clicking never hits the rule, and a script hammering the pool does.
   - Plan facts: the Free plan includes one rule, Pro two, Business five; the zone's plan decides this, while the Workers Paid plan the container needs is a separate, account-level subscription, so a Free zone with a Workers Paid account has the Free column's limits.
5. **Create a budget alert**, in the dashboard under Manage Account, Billing, Billable Usage, Create budget alert: a dollar threshold a little above the expected monthly bill, and the owner's email.
   It measures the account's whole usage-based spend, sends one email when the threshold is crossed and resets each billing period; it is informational and stops nothing.
   The hard bound is the fixed pool, `POOL_SIZE` in `worker/index.ts` times one `basic` container, and changing it is the owner's call.
6. **Rotate the secret** by choosing a new value, setting it in both places and deploying, in this order:
   1. update the GitHub secret `APP_SECRET`;
   2. run `wrangler secret put APP_SECRET` with the new value;
   3. re-run the latest `website-deploy` job, which recompiles every page with the new secret.

   Between steps 2 and 3 the live pages carry signatures of the old secret and their interactions fail; run both steps back to back.
