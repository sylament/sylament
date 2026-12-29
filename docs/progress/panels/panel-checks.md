---
description: The checks of sylament:check that read the panels, and the context and runner through which the panels bundle hands them the panels.
ports: []
owns:
  - packages/panels/src/Checks/
---
# The panels' checks (panels)

The classes of [`Checks\`](../../../packages/panels/src/Checks/) are the checks of [`sylament:check`](../support/check-command.md) that read the panels, which run beside support's, in `sylament:check` and at the end of [`sylament:install`](../support/install-command.md#the-command-checks-what-other-recipes-own-at-its-end-and-exits-with-a-failure-for-an-error).
Every class there is `@internal`; how a finding prints, what its severity means and how a source that fails is reported are support's ([check-command.md](../support/check-command.md)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| The panels as a source of the checks, read once and before the routes, through the runner that decorates support's | no counterpart | done | — | [semantics](#the-panels-are-read-once-and-before-the-routes-so-a-provider-that-throws-is-one-error) |
| `ImportmapEntrypointCheck`: each panel's entrypoints in `importmap.php` | no counterpart | done | — | [semantics](#a-panels-entrypoint-must-be-an-entrypoint-of-importmapphp-that-resolves-to-an-asset) |
| `SpaTurboCheck`: a `spa()` panel without Turbo installed, registered and wired | no counterpart | done | — | [semantics](#a-spa-panel-needs-turbo-installed-registered-and-wired) |
| `DiscoveryRegistrationCheck`: a resource or page in a discovery directory that no service registers | no counterpart | done | — | [semantics](#a-class-in-a-discovery-directory-that-no-service-registers-is-left-out-of-the-panel) |
| `ThemeAssetCheck`: a panel theme no asset path holds, or one with no path | no counterpart | done | — | [semantics](#a-panels-theme-must-be-a-path-an-asset-path-holds) |
| `StylesheetAssetCheck`: a stylesheet a panel's `assets()` registers that no asset path holds | no counterpart | done | — | [semantics](#a-stylesheet-a-panel-registers-must-be-a-path-an-asset-path-holds) |
| The kernel's firewalls and `access_control` as a source of the checks: what they make of a request a check fabricates, null without SecurityBundle | no counterpart | done | — | [semantics](#a-check-asks-the-kernels-firewalls-and-rules-about-a-request-it-fabricates) |
| The account checks' readers: the authenticators and the user class of a path's firewall, whether the application names its hosts and has a lock factory | no counterpart | done | — | [semantics](#the-account-checks-read-the-firewall-the-hosts-and-the-lock-from-the-context) |
| `LoginSecurityBundleCheck`: a panel with `login()` in a kernel that does not register SecurityBundle | no counterpart | done | — | [semantics](#a-login-panel-needs-securitybundle-registered) |
| `LoginGuestAccessCheck`: a login URL that a rule keeps from a guest | no counterpart | done | — | [semantics](#a-login-page-a-guest-cannot-open-redirects-to-itself) |
| `LoginGuestAccessCheck`: a `PUBLIC_ACCESS` rule that opens the login page and a route beside it | no counterpart | done | — | [semantics](#a-public_access-rule-that-opens-the-login-page-must-not-open-the-routes-beside-it) |
| `LoginGuestAccessCheck`: the register and password reset pages, judged as the login page is | no counterpart | done | — | [semantics](#the-register-and-reset-pages-are-judged-as-the-login-page-is) |
| `LoginThrottlingCheck`: a `login()` panel whose firewall has no `login_throttling` | no counterpart | done | — | [semantics](#a-login-firewall-with-no-login_throttling-lets-a-password-be-guessed) |
| `AccountUserClassCheck`: an account page whose user class no entity provider and no `$userClass` tells | no counterpart | done | — | [semantics](#the-user-class-of-an-account-page-comes-from-its-firewall-or-the-page) |
| `AccountUserClassCheck`: `emailVerification()` over a user class without `MustVerifyEmail`, and a member a shipped page writes that it cannot | no counterpart | done | — | [semantics](#a-user-class-must-have-what-the-shipped-pages-ask-of-it) |
| `AccountUserClassCheck`: the shipped registration page over a user class whose constructor requires arguments or is not public | no counterpart | done | — | [semantics](#the-shipped-registration-page-needs-a-user-class-it-can-build) |
| `AccountUserClassCheck`: account pages that look users up by email over an entity that maps no field `email` | no counterpart | done | — | [semantics](#the-account-pages-look-users-up-by-a-mapped-email) |
| `AccountUserClassCheck`: an `EquatableInterface` user class under `passwordReset()` or `profile()` | no counterpart | done | — | [semantics](#an-equatableinterface-user-class-decides-alone-whether-a-new-password-ends-sessions) |
| `TrustedHostsCheck`: a panel that emails links on any host | no counterpart | done | — | [semantics](#a-panel-that-emails-links-must-not-build-them-on-any-host) |
| `UnenforcedEmailVerificationCheck`: a page asking for a verified address on a panel without `emailVerification()` | no counterpart | done | — | [semantics](#a-page-that-asks-for-a-verified-address-on-a-panel-that-verifies-none-is-not-gated) |
| `AccountLimiterLockCheck`: account pages limited with no `lock.factory` | no counterpart | done | — | [semantics](#without-a-lock-factory-requests-that-arrive-together-can-pass-a-limit) |
| `PanelAccessRuleCheck`: a panel whose home URL no `access_control` rule covers | no counterpart | done | — | [semantics](#a-panel-whose-home-url-no-rule-covers-may-be-public-so-it-is-a-warning) |
| `LogoutAccessCheck`: a `login()` panel's logout URL under a rule a signed-in user can fail | no counterpart | done | — | [semantics](#a-logout-url-under-a-rule-a-signed-in-user-can-fail-keeps-a-refused-user-signed-in) |
| `LiveRuleParityCheck`: a page whose live `POST` URL draws other `access_control` attributes than its `GET` URL | no counterpart | done | — | [semantics](#a-rule-must-hold-for-a-pages-live-requests-as-for-the-page) |
| `LiveRuleParityCheck`: a page no firewall secures on a panel whose home one does, and live requests under another firewall than their page | no counterpart | done | — | [semantics](#a-page-or-its-live-requests-can-fall-under-another-firewall-than-the-panel) |
| `LiveComponentsRuleCheck`: a rule on UX's `/_components`, which now covers only the application's own live components | no counterpart | done | — | [semantics](#a-rule-on-_components-is-a-note-since-it-covers-only-the-applications-own-components) |

## Semantics

### The panels are read once, and before the routes, so a provider that throws is one error

[`PanelCheckRunner`](../../../packages/panels/src/Checks/PanelCheckRunner.php) decorates support's runner, `sylament_support.check_runner`, so both commands run every check on a [`PanelCheckContext`](../../../packages/panels/src/Checks/PanelCheckContext.php), support's context with the panels as one more source ([semantics](../support/check-command.md#a-source-that-cannot-be-read-is-one-error-naming-the-checks-it-skipped)).
A provider whose `panel()` throws is memoized as the panels' failure, so it is one error naming every check that needed the panels.
The panels' route loader builds the panels, so the context reads the panels before the routes, and a throwing provider is reported once, as the panels, never again as the router's loading failure.
A check that reads the panels takes the context through `PanelCheckContext::of()`, which throws a `LogicException` for a context support's own runner built, since only the decorating runner hands the panels over.

### A panel's entrypoint must be an entrypoint of importmap.php that resolves to an asset

`ImportmapEntrypointCheck` reads `getImportmapEntrypoints()` of every panel, never the name `sylament` alone, since a panel can load others (`->importmap(['sylament', 'admin'])`).
Each name must be an entry of `importmap.php`, marked `'entrypoint' => true`, and, for a local entry, its path must resolve to an asset, or the page fails to render; a remote entry has no file to resolve.
The repair for the `sylament` entry is `sylament:install`, and for another name the line to add or the call to remove.

### A spa panel needs Turbo installed, registered and wired

`SpaTurboCheck` calls `hasSpaMode()` of each panel, so a `Closure` condition is evaluated as the panel evaluates it, and turns that getter's `LogicException` (`symfony/ux-turbo` is missing, [spa-mode.md](spa-mode.md)) into the panel's error, then goes on to the next panel.
For a panel whose `spa()` holds, it reports one error naming each piece that is missing: `symfony/ux-turbo` among the installed packages, `Symfony\UX\Turbo\TurboBundle` among the kernel's bundles, an `@hotwired/turbo` entry in `importmap.php` and the `turbo-core` controller enabled in `controllers.json`, since without them `spa()` silently does nothing.
`sylament:install` synchronizes only StimulusBundle and UX LiveComponent, so an application without Flex can lack these.
The repair is `composer require symfony/ux-turbo` for a package that is missing, and the registration, the entry and the controller by hand for one that is installed and not wired.

### A class in a discovery directory that no service registers is left out of the panel

`DiscoveryRegistrationCheck` lists the PHP files of each directory a panel passes to `discoverResources()` and `discoverPages()` ([discovery.md](discovery.md)), derives each class from the namespace and the file's path, and warns about a class the panel would list that the compiled [`DiscoverableComponents`](../../../packages/panels/src/DependencyInjection/DiscoverableComponents.php) lacks, which only a missing service explains (an `exclude` of the application's service glob, or a directory outside it).
It applies the compiler passes' own filter: a concrete `Resource` or `Page` that is not a `SimplePage`, whose `isDiscovered()` holds and that carries no `#[AsDecorator]`.
It loads each class through the autoloader, so a class file that fails to load is a fatal no `try` catches, and a file whose class does not match its path is skipped.
A decorator the application declares in configuration rather than by attribute is a false positive.
It is a warning, since leaving a class out may be deliberate.

### A panel's theme must be a path an asset path holds

`ThemeAssetCheck` reads `getTheme()` of every panel and reports an error for a theme whose path no asset path holds, looked up through `AssetMapperRepository::find()` as `AssetMapper::getAsset()` looks it up, because [`sylament_styles()`](../support/color-manager.md#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged) then throws on every page of the panel unless a compiled manifest holds the path.
A theme not compiled yet is the usual cause, since [`make:sylament-theme`](makers.md#the-theme-source-sits-outside-assetmappers-paths-unless-tailwind-bundle-compiles-it) prints the `theme()` line beside the compile command, and the repair names both that command and `debug:asset-map`.
A `Theme` with no path is an error too, since `sylament_styles()` throws for it on every page as well.
A remote theme has no file to look up, and a panel that names no theme keeps Sylament's own sheet, which support's bundle maps whenever the container compiles, so neither is checked.
The check reads no compiled manifest, so a theme that only `asset-map:compile`'s manifest holds, with no source on an asset path, is reported although its pages render.
A theme `symfonycasts/tailwind-bundle` builds passes the check before `tailwind:build` ran, since its source sits on an asset path and only compiling it would tell whether the build exists.
Its pages then fail with TailwindBundle's own "run `tailwind:build`" message, a `RuntimeException` in its strict mode, the default outside the `test` environment, which the check does not repeat because [no check compiles an asset](../support/check-command.md#a-check-reads-and-reports-and-changes-nothing).

### A stylesheet a panel registers must be a path an asset path holds

`StylesheetAssetCheck` reads `getAssets()` of every panel and reports an error for a stylesheet whose path no asset path holds, or that has none, since `sylament_styles()` throws for it on every page of the panel ([why](../support/color-manager.md#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged)); support's [`AppWideStylesheetAssetCheck`](../support/check-command.md#a-stylesheet-sylamentstylesheets-registers-must-be-a-path-an-asset-path-holds) checks the app-wide `sylament.stylesheets`.
Its finding names the panel, the package, the id and the path.
It looks the path up as `ThemeAssetCheck` does, through `AssetMapperRepository::find()` and never `AssetMapper::getAsset()` or `getPublicPath()`, which compile, and skips a remote URL, which has no file to look up.

### A login panel needs SecurityBundle registered

`LoginSecurityBundleCheck` reads `hasLogin()` of every panel and the kernel's bundles, and reports one error for a panel with `login()` in a kernel that does not register `SecurityBundle`, which is the case the panels' route loader refuses with a `LogicException` when it builds the routes.
It reads neither the routes nor the access map, so the finding names the cause where the routes' loading failure would hide it behind a generic one.
The repair is `composer require symfony/security-bundle` when the package is missing, and the registration in `config/bundles.php` when it is installed.

### A check asks the kernel's firewalls and rules about a request it fabricates

`PanelCheckContext::getRequestAccess()` builds a request for a method, a path and a host, and answers a `RequestAccess`: the name of the firewall that matches it, whether that firewall secures it, and the attributes of the first `access_control` rule that matches, which is how the firewall's own listener reads them.
The panels' runner hands the context SecurityBundle's `security.helper` for the firewalls and its `security.access_map`, a private id wired by id, and only a kernel that registers SecurityBundle wires them, so the method answers null on a kernel without it and a check that needs the rules finds nothing there.
Every request is matched through the router first, which reads the request's own host and method, so a rule keyed on `route`, `attributes`, `host` or `methods` is judged with the `_route` and the defaults it meets at the firewall; a request no route answers keeps no route attributes, as a 404 does.
The request carries a client address from RFC 5737's documentation range, `192.0.2.1`, which no application's `ips` rule names, so a rule that opens a path to localhost only does not read as open: the probe is a remote guest.
The routes load first, through the context's `getRoutes()`, so a route loader that throws is the one "routes could not be loaded" failure and never one more per check that probes.
`AccessMapInterface` exposes no rule, only `getPatterns()` for a request, so a check that asks which rule covers a URL asks about the URL and compares answers, and never reads a pattern.
A guest passes a request that no rule covers, one a firewall without security covers, and one a `PUBLIC_ACCESS` rule covers; a rule with any other attribute refuses a guest; a rule whose `allow_if` expression decides is unknown, which `isOpenToGuests()` answers as null, so a check that reports an error never reports an expression it cannot evaluate.
A signed-in user passes a request no rule covers and one whose rule lists `PUBLIC_ACCESS` or an authentication level, which `isOpenToSignedInUsers()` answers, as null for a rule whose `allow_if` expression decides.
A rule that lists several attributes, which SecurityBundle deprecates, is read as the default affirmative strategy decides it, granted on any one of them, as `isOpenToGuests()` reads `PUBLIC_ACCESS`, so an application on another strategy can see a user refused where the answer reads open.
The answer carries the matching firewall's `logout.path`, a route name or a path, null for a firewall with no logout, and `getFirewallPathUrls()` turns such a path into the URLs to probe: each route the router holds under the name, read as `getPanelRoutes()` reads a panel's, or the path itself on the host the caller gives.

### A login page a guest cannot open redirects to itself

`LoginGuestAccessCheck` asks the context for the access of a `GET` to each `login()` panel's login route, `auth.login`, and reports an error when the rule that matches it asks a guest for a role or an authentication level.
The firewall then redirects a guest who opens the login page to the login page, and nobody can sign in.
The URLs come from the router's route collection through `getPanelRoutes()`, which answers the routes under a name of the panel, an alias resolved and a localized import's locales each one, so an import prefix is in the path the rule is judged on, and a panel served on a host is probed on it.
A route counts as a locale's only when the suffix after the name is a locale it carries, its `_locale` default or a `_locale` requirement it meets, as a localized import gives each route, so a route whose name merely continues the name (`auth.login` under `auth`, a `home.feed` a panel's `routes()` adds under `home`) is never probed for it.
The repair names the rule to add ahead of the rule that gates the panel, `^<login path>(?:/|$)` with `PUBLIC_ACCESS`.
A login path no rule covers, a rule an `allow_if` expression decides and a kernel without SecurityBundle find nothing: the first is open, the second cannot be judged, and the third is `LoginSecurityBundleCheck`'s.

### A PUBLIC_ACCESS rule that opens the login page must not open the routes beside it

A rule written `^/admin/login` opens `/admin/logins` and every route of the panel whose path starts with the login path, because a `path` rule is an unanchored regular expression.
`LoginGuestAccessCheck` cannot read the rule, since the access map answers only for a request, so it asks about a request: when a `PUBLIC_ACCESS` rule covers the login page, it asks the same of the login path with an `s` appended, a path that need not be a route of the panel, and of the panel's home route.
It warns when the sibling is public too and the home URL is refused a guest, which only a rule that is too wide explains, and words it as what the rule would open, and a panel a rule opens whole, with a public home, stays silent.
The repair is the rule anchored to the page and what is under it, `^/admin/login(?:/|$)`.
A rule that deliberately opens a sibling route by its own `PUBLIC_ACCESS` rule is reported all the same, since the probe cannot tell it from the wide rule, which is why the finding is a warning.

### A panel whose home URL no rule covers may be public, so it is a warning

`PanelAccessRuleCheck` asks the context for the access of a `GET` to each panel's home route, `home`, an alias of its root page, on every domain the panel is served on, and warns when no rule covers it, or no firewall secures it.
Where no firewall secures it, the finding names the firewall as the cause, because a rule that matches the URL applies nowhere without one, and asking for a rule the application already has would lead nowhere.
On a kernel without SecurityBundle no rule can cover any panel, so each panel without `login()` is warned about there too, and one with `login()` is [an error of its own](#a-login-panel-needs-securitybundle-registered).
It reads the home URL as the login check reads the login URL, so an import prefix is in the path it judges and a panel served on a domain is probed on that host, where a rule keyed on the host covers it, and the finding names the host.
Under an import's `{_locale}` it probes each locale the requirement lists, and one that meets a requirement such as `[a-z]{2}`, and the rule it asks for holds a `[^/]+` in that place, so it covers every locale.
A home no sample value meets the requirements of is a warning that it could not be judged, because silence would read as closed.
A panel that lets a guest into its home page is usually a gate that was never written, whether it signs its users in through `login()` or through a single sign-on of the firewall's own, and the finding names the rule to add.
It is a warning, since a panel may be public by design, and it says to leave it there, or to end it with a `PUBLIC_ACCESS` rule on the panel's path, which states the design where the next reader looks for it.
Either rule goes after every narrower one, because a bare prefix listed first would put its weaker role over a stricter rule below it.
The `PUBLIC_ACCESS` one ends where the panel's path does, `(?:/|$)`, because a bare prefix would open another panel whose path starts with the same letters, and nothing would report it.
A rule keyed on `host` or on `ips` that the probe does not meet is no reason to leave the warning, because the panel then answers every other host or every other address, so the finding asks for a rule without either key.

### A logout URL under a rule a signed-in user can fail keeps a refused user signed in

`LogoutAccessCheck` asks the context which firewall answers a `GET` to each `login()` panel's home route and where that firewall signs out, its `logout.path`, and asks for the access of a `POST` to each URL that path stands for, on the home URL's host.
It warns when the rule covering the logout URL asks only for what a signed-in user can lack, a role or a voter's attribute, because a lazy firewall judges `access_control` before its logout listener, so a user the panel's rule refuses gets a 403 for the sign-out and stays signed in ([authentication.md](authentication.md#a-user-the-panels-rule-refuses-signs-out-only-through-a-rule-that-admits-the-logout-path)).
The repair names the rule to add ahead of the one covering the logout URL, `^<logout path>$` with `IS_AUTHENTICATED`, anchored at both ends since the logout listener answers that one path.
A rule that lists `PUBLIC_ACCESS` or an authentication level (`IS_AUTHENTICATED`, `IS_AUTHENTICATED_REMEMBERED`, `IS_AUTHENTICATED_FULLY`, `IS_AUTHENTICATED_RECENTLY`, `IS_AUTHENTICATED_VERY_RECENTLY`), beside a role or alone, stays silent, since the firewall sends a user who lacks the level to sign in again rather than refusing them, and so does a rule an `allow_if` expression decides, which a check cannot evaluate.
It judges the firewall's logout path, never the panel's `auth.logout` route alone, so a firewall whose `logout.path` names another route is judged where its users sign out, and a firewall with no logout, where nobody signs out, is not judged.
It is a warning, because `FirewallConfig` does not say whether a firewall is lazy, and a firewall that is not runs its logout listener ahead of `access_control`.

### A rule must hold for a page's live requests as for the page

`LiveRuleParityCheck` walks the route collection for each route with a `_sylament_page` that answers `GET`, and the home of a panel that has no page there, under which the panel's search and user menu post, fills the placeholders with a sample (`{record}` takes `1`, a requirement that lists words its first) through `getSamplePath()`, and asks the context for the access of `GET <page>` and of `POST <page>/_live/component/get`, the URL every component of the page posts to, on the route's host.
It reports an error when the two draw other attributes, since a rule the developer wrote for the page then does not hold for the page's live requests: a rule anchored with `$`, one keyed on `route`, `attributes` or `methods`, since the live request's route is `sylament_live` and its method is `POST`.
The routes come from the router's collection, so an import prefix is already in the path the rule is judged on.
A route whose sample fails a placeholder's requirement is skipped, and so is a route whose host holds a placeholder, since a request cannot name its host.
Where nothing guards the live requests, the fix is the prefix-shaped rule, the shape every live request of the page shares, as the page's own path does.
Where another rule guards them, or the page's rule is `PUBLIC_ACCESS`, it is the page's own pattern ending in `(?:/_live/|$)`, because a prefix listed first would put the page's weaker rule over every page below it, and no check would report it.
A home that only redirects has nothing a live request could replay, so it is reported only when it refuses a guest and its live requests do not.
The prefix it names is built from the route's path, each placeholder a `[^/]+`, so it covers every record of a record page and not the sample the probe filled in; the bounded form names no pattern for such a path, because a `[^/]+` would match the pages beside the record too, `create` among them.
A page is judged in each locale its import lists, and reported once.
The check asks nothing without SecurityBundle, and every page of a panel no rule covers is equal: no rule on either URL.

### A page or its live requests can fall under another firewall than the panel

The first firewall whose pattern matches a path answers it, and the `dev` firewall of SecurityBundle's recipe answers `^/assets/` with `security: false`, where no `access_control` rule applies and no token is read.
On a panel at the site's root, a resource with the slug `assets` has its edit page there, and its list page's live requests, while the list itself is under `main`.

A page that lies whole there draws no rule on either URL, so comparing the two says nothing: `LiveRuleParityCheck` compares it with the panel's home instead, on the page's own host, and in its own locale where the import has more than one, and reports it when a firewall secures the home and none secures the page.
A home no firewall secures either is [the panel access rule's finding](#a-panel-whose-home-url-no-rule-covers-may-be-public-so-it-is-a-warning), once for the panel and not once per page.
A page under another secured firewall is not reported, since that firewall applies its rules to it.

Where the page and its live requests draw two firewalls, the finding names both and asks for one that covers the two, because the rule's shape is not the cause and rewriting it repairs nothing.
Two firewalls that share a `context` count as one, since a user signed in under either is signed in under both, and the same rule then holds for both URLs.
The repair always narrows the firewall that strays or widens the one that secures, since the opposite would end the finding and open both URLs.
Under `/assets/` it asks for another path alone, because AssetMapper answers that prefix in development whatever the firewall's pattern is.

Each is an error where a rule that would refuse a guest matches one of the two URLs, applied there or not, since a rule the developer wrote does not hold, and a warning where none does, as on a panel guests can open, which loses only its signed-in user there.

### A rule on /_components is a note, since it covers only the application's own components

Every component a panel registers posts to the live route under its page's path, so a rule on UX's `/_components` is correct and covers only the application's own live components.
`LiveComponentsRuleCheck` reports it as a note, never a warning, because the rule may be exactly what the application wants, and says how an application component joins its page's rule, `#[AsLiveComponent(route: SylamentPanelsBundle::LIVE_ROUTE)]`.
The rule's pattern is not readable, so the check asks for the access of a `POST` to a sample of the route `ux_live_component` and of a path no rule singles out, and reports a rule when the first is ruled and the second differs, which is why a rule covering the whole site, `^/`, stays silent.
It is silent in an application with no panel and in a kernel without SecurityBundle.

### The account checks read the firewall, the hosts and the lock from the context

`getFirewallAuthenticators()` and `getFirewallUserClass()` answer for the firewall that matches a `GET` of a path, probed as `getRequestAccess()` probes it: the authenticators' keys, `login_throttling` among them, and the class the firewall's provider loads, looked up in the `sylament_panels.user_classes` parameter the panels' [`UserClassPass`](../../../packages/panels/src/DependencyInjection/Compiler/UserClassPass.php) fills from the Doctrine entity providers.
`hasTrustedHosts()` reads the `kernel.trusted_hosts` parameter, which `framework.trusted_hosts` fills and which is otherwise the `SYMFONY_TRUSTED_HOSTS` environment variable, null when unset.
It answers true only for a list whose every pattern is filled, a string split as the kernel splits it, because `Request::setTrustedHosts()` turns an empty entry, such as an empty environment variable, into a pattern that matches every host.
`hasLockFactory()` says whether the application has the `lock.factory` service, which the runner takes as a closure null on a kernel without it and never calls.

### The register and reset pages are judged as the login page is

`LoginGuestAccessCheck` asks of `auth.register`, `auth.password-reset.request` and `auth.password-reset.reset` what it asks of `auth.login`: an error for a page a rule keeps from a guest, a warning for a `PUBLIC_ACCESS` rule that opens a route beside it.
The two reset pages sit under one prefix, which one rule covers, so their repair names `^<panel>/password-reset(?:/|$)` and the warning probes `<panel>/password-resets`, once for both: a probe beside each page would report the anchored prefix rule itself.
A panel that mounts them without a prefix is judged on each page's own path.

### A login firewall with no login_throttling lets a password be guessed

`LoginThrottlingCheck` warns of a `login()` panel whose login URL a securing firewall answers without `login_throttling` among its authenticators, because sign-in is SecurityBundle's and Sylament limits only the account pages.
It is a warning, since a proxy, a web application firewall or the application's own listener may limit sign-in instead.

### The user class of an account page comes from its firewall, or the page

`AccountUserClassCheck` judges the class of each account page's firewall, or for a register or reset page the `$userClass` the page declares, which wins as it does at runtime.
A page for signed-in users whose firewall tells no class is judged on the `$userClass` a register or reset page of the panel declares.
A `$userClass` naming a class that does not exist is an error that names the page, and the firewall's class is no stand-in, since the page asks for the one it names.
Where neither tells, it is an error with `registration()` or `passwordReset()`, whose pages throw there, and a warning on a panel whose account pages are all for signed-in users, `profile()` and the verification and email-change links: those refuse a user no Doctrine manager holds, but work when the application's own provider loads Doctrine entities, so the fix says what is wrong if they are none.
Where no firewall covers the page it is an error on any panel, since nobody can be signed in there.
A page that overrides `getUserClass()` answers the class at request time, so the check says nothing about a class it cannot ask.
A firewall whose provider is the application's own service is no entity provider either, so such a panel is reported too.

### A user class must have what the shipped pages ask of it

With `emailVerification()`, a user class without `MustVerifyEmail` is an error.
So is a `name`, `email` or `password` a shipped page writes that `PropertyAccessorInterface::isWritable()` refuses: `Register` and `EditProfile` write all three, `ResetPassword` the password, and `emailChangeVerification()`'s link the email.
The check asks on an instance built without its constructor, so a class whose constructor is private is judged too.
The members of an application's own subclass or controller are not judged, since its form may leave a field out.

### The shipped registration page needs a user class it can build

`Register`'s `makeUser()` builds the user class with no arguments, so a class whose constructor requires some, or is not public, fails every registration, and the check reports it as an error naming both ways out: a subclass that overrides `makeUser()`, or a public constructor with a default for every argument.
Only the shipped page is judged, since a page of the application's own may build its user as it likes.

### The account pages look users up by a mapped email

The shipped pages of `registration()`, `passwordReset()` and `profile()`, and the link of `emailChangeVerification()`, find a user, or refuse a taken address, by the field `email`, so an entity that maps none is an error, read from Doctrine's metadata.
A panel's own page or controller in their place, a subclass included, is not judged, since its form may leave the field out.
A kernel without Doctrine has no metadata, and a class no manager maps is no entity, so neither is judged.
Neither is a manager that has to ask an absent database for its platform, as one with a generated identifier and no `serverVersion` does, so a build without a database keeps the check's other findings.

### An EquatableInterface user class decides alone whether a new password ends sessions

Symfony compares passwords to end a user's other sessions only for a class that is no `EquatableInterface`, so with `passwordReset()` or `profile()` a user class implementing it is a warning, whose `isEqualTo()` has to compare the password itself.

### A panel that emails links must not build them on any host

A link is built on the request's host, so with neither `framework.trusted_hosts` nor a panel `domain()`, a request under a forged `Host` puts an attacker's address into a genuine email, and a reset link opened there hands the account over.
`TrustedHostsCheck` reports an error for a panel with `passwordReset()`, `emailVerification()` or `emailChangeVerification()` in that state.
It stays silent too when every route an emailed link is built from, the reset page, the verification link, and the change and block links, names a literal host, as an import's `host:` gives it, since the router writes that host into the link and a forged `Host` matches none; a host with a placeholder takes the request's value and does not count.
A panel's own `domain()` is always a literal host, since [`domains()` refuses a placeholder](routing.md#a-domain-is-a-literal-host-and-the-routes-keep-the-one-they-were-built-with).
A proxy that routes by host stops it too, which the check cannot see.

### A page that asks for a verified address on a panel that verifies none is not gated

The gate runs only on a panel with `emailVerification()`, so on any other panel `requiresEmailVerification()`, or a page or resource whose `isEmailVerificationRequired()` answers true, reads as gated and is not.
`UnenforcedEmailVerificationCheck` reports it as an error over the panel's pages, its resources' pages and its profile page, asking each as the gate does.
It is a check and no exception, since `Panel::configureUsing()` may spread the setting over panels that never verify, and a setting no page takes up is left alone.
A condition that throws outside a request reports nothing and fails no check, while a page beside it that asks on its own is still reported.

### Without a lock factory requests that arrive together can pass a limit

`RateLimiterBuilder` counts one request at a time only through `lock.factory`, which `symfony/lock` brings, so `AccountLimiterLockCheck` warns of a panel with any account page on an application without it.
It reads the service alone, so an application that names another factory in `framework.rate_limiter.builder.lock_factory` is warned although it locks, and one that sets it to `null` is not.
