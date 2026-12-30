# Translations

Systematic translations that follow the conventions in [CLAUDE.md](../../CLAUDE.md), and the names and namespaces with no Filament source.
They are **not** renames and never go in [the Renames table](renames.md#renames).

## Idiom

| Laravel / Filament | Sylament | Example |
| --- | --- | --- |
| `Htmlable` | `Twig\Markup` | — |
| Livewire | UX LiveComponent | `getLivewire()` → `getLiveComponent()`, `livewireProperty()` → [`liveComponentProperty()`](schemas/tabs.md), `Schemas\Components\Livewire` → [`LiveComponent`](schemas/live-component.md), `getLivewireKey()` → [`getLiveComponentKey()`](schemas/live-component.md#the-host-id-is-minted-by-the-host-because-ux-has-no-stable-component-id), `getSubmitFormLivewireMethodName()` → [`getSubmitFormLiveComponentMethodName()`](panels/form-actions.md#one-method-name-drives-both-the-form-element-and-the-submit-action), a closure's `HasTable $livewire` → `InteractsWithTable $liveComponent`, and `$wire.mountAction('publish')` in Alpine → `live_action('mountAction', {name: 'publish'})` in Twig; `hiddenOn()`'s parameter is [a rename](renames.md#hiddenon-takes-host-class-strings-so-its-parameter-is-hosts) |
| Livewire's `WithPagination` trait (`gotoPage()`, `nextPage()`, `previousPage()`, `resetPage()`, the query-string page name) | a `#[LiveProp] int $tablePage` on the host and one `#[LiveAction]` that moves it | `gotoPage($page, $pageName)` → [`gotoTablePage(page)`](tables/host-can-paginate-records.md#gototablepage-replaces-livewires-paginator-trio) |
| Eloquent | Doctrine | — |
| `Carbon\CarbonInterface` / `Illuminate\Support\Carbon` | `DateTimeInterface` / `DateTimeImmutable` | `minDate(CarbonInterface \| string \| Closure \| null $date)` → [`minDate(DateTimeInterface\|string\|Closure\|null $date)`](forms/date-time-picker.md) ([why](#carbon-types-become-the-php-date-interfaces)) |
| Eloquent `Builder` | Doctrine `QueryBuilder` | `query(Builder $query)` → [`query(QueryBuilder $query)`](tables/has-query.md#every-read-clones-a-memoized-base-query); `modifyQueryUsing(fn (Builder $query) => …)` → `fn (QueryBuilder $query) => …` |
| Blade view | Twig template | `view()` → `template()`, `viewData()` → `templateData()`, `safeViews()` → `safeTemplates()`, `isViewSafe()` → `isTemplateSafe()`, and the `*_VIEW` constants that name one — `Action::ICON_BUTTON_VIEW` → [`ICON_BUTTON_TEMPLATE`](actions/action.md) |
| A view handed to a slot that takes HTML (Laravel's `view()` helper, a `View` as an `Htmlable`) | a `Sylament\Support\Twig\Template` from `Sylament\Support\template()`, which the component's getter renders to a `Twig\Markup` | `->modalContent(view('posts.preview', ['record' => $record]))` → `->modalContent(template('posts/preview.html.twig', ['record' => $record]))` ([helpers.md](support/helpers.md#template-names-a-template-that-a-getter-renders-once-per-request)) |
| Blade component scope inheritance (`$this` is the Livewire component) | an explicit host — resolved from the Twig component stack, or passed as a prop | `<x-filament-actions::modals />` → `<twig:SylamentActions:Modals />` ([modals.md](actions/modals.md#the-modals-renderer-resolves-its-host-from-the-render-stack-not-from-template-scope)) |
| Publishing a package's views to edit them | a template in the application's `templates/bundles/<Bundle>/` that extends the shipped one through `@!` and overrides its blocks | a published copy of a view → `templates/bundles/SylamentTablesBundle/partials/Table/index.html.twig`, which extends `@!SylamentTables/partials/Table/index.html.twig` and redefines `table_toolbar` ([diverges](support/view-component.md#render-returns-a-string-the-htmlable--embedded-view-machinery-is-dropped) · [templates.md](../internals/templates.md#why-is-a-block-named-template_region)) |
| Spatie's `PackageServiceProvider`, one `<Package>ServiceProvider` per package | a Symfony `AbstractBundle` through support's [`SylamentBundle`](../../packages/support/src/SylamentBundle.php), one `Sylament<Package>Bundle` per package | `NotificationsServiceProvider` → [`SylamentNotificationsBundle`](notifications/notifications-bundle.md), and the panel package's `FilamentServiceProvider` → [`SylamentPanelsBundle`](panels/panel.md) ([why](support/support-bundle.md#packageserviceprovider-bootstrapping-is-replaced-by-abstractbundle-mechanics)) |
| `FilamentView::registerRenderHook()` from a service provider's `boot()`, and `FilamentView::renderHook()` in Blade | a `RenderHookProvider` service's `renderHooks()` or `Panel::renderHook()`, and `sy_render_hook()` in Twig | `FilamentView::registerRenderHook(PanelsRenderHook::BODY_START, fn () => …)` → `$view->registerRenderHook(PanelsRenderHook::BODY_START, fn () => …)` in a provider's `renderHooks(ViewManager $view)` ([diverges](support/view-manager.md#app-wide-hooks-come-from-provider-services-not-the-facade)) |
| `app()->bind()` of a component class, and a macro on it | `#[AsDecorator(decorates: …)]` on a subclass, which every `make()` of the class returns | `app()->bind(Action::class, AuditedAction::class)` → `#[AsDecorator(decorates: Action::class)]` on `AuditedAction` ([diverges](support/component.md#asdecorator-replaces-a-component-everywhere) · [diverges](support/component.md#macroable-is-not-ported)) |
| Rebinding the `LoadingIndicator` contract in a service provider | `#[AsAlias(LoadingIndicator::class)]` on an application class that implements it | `app()->bind(LoadingIndicator::class, RingLoadingIndicator::class)` → `#[AsAlias(LoadingIndicator::class)]` on `RingLoadingIndicator` ([semantics](support/loading-indicator.md#an-application-replaces-every-spinner-by-aliasing-the-contract-to-its-own-class)) |
| A Livewire event's `livewireId` payload key | dropped — a browser event is scoped by the live root that dispatched it | `sy:form-validation-error` and `sy:reset-schema-component-state` ([why](#a-browser-event-needs-no-livewireid-because-its-target-is-the-host)) |
| A browser event Sylament dispatches or listens to, and the attributes of the action protocol | `sy:<kebab-case name>` with Filament's name verbatim behind the prefix, a controller's own event `sy:<controller key>-<event>`, and `data-sy-action-*` for the attributes | `open-modal` → `sy:open-modal`, `next-wizard-step` → `sy:next-wizard-step`, `expand` → `sy:expand`, a sortable's end event → `sy:sortable-end` ([why](#a-browser-event-takes-the-sy-prefix-not-the-controller-identifier)) |
| A queued notification (`ShouldQueue`) built from a `MailMessage` | a Symfony `TemplatedEmail` sent after the response, through `symfony/mailer` | `$user->notify(new ResetPassword($token))` → a `ResetPassword` `TemplatedEmail` held until `kernel.terminate`, and Messenger's routing of `SendEmailMessage` to send it asynchronously ([diverges](panels/account-emails.md#every-account-email-goes-out-after-the-response) · [diverges](panels/account-emails.md#the-emails-are-templatedemails-not-notifications)) |
| `Timebox`, which holds an answer to a fixed time | the work done after the response, so the answer's time does not depend on it | `app(Timebox::class)->call(…)` around the account lookup → the lookup queued for after the response ([diverges](panels/password-reset.md#the-account-is-looked-up-after-the-response)) |
| Laravel's password broker and its tokens (`Password::broker()`, `password_reset_tokens`) | signed, expiring links of Symfony's `UriSigner`, versioned by the stored password hash | `Password::broker()->createToken($user)` → `$panel->getResetPasswordUrl($user)`, with no table to migrate or clean ([diverges](panels/account-pages.md#a-link-holds-only-while-what-it-depends-on-is-unchanged)) |
| The `verified` middleware on a route | the panel's own gate, a request listener over page loads and live requests | `->middleware('verified')` → `emailVerification()` on the panel, and `isEmailVerificationRequired()` on a page or resource ([diverges](panels/email-verification.md#the-gate-is-a-request-listener-and-takes-no-middleware-name)) |
| Binding the `RegistrationResponse` contract | the firewall's answer to the sign-in that follows a registration | the response of `Security::login()`, so `form_login`'s target path ([diverges](panels/registration.md#where-a-registration-lands-is-the-firewalls-answer)) |
| `Gate`, a model's policy and Laravel's authorization `Response` | the application's voters, asked through `isGranted()`, and the `AccessDecision` it fills, which `DenyResponse` extends | `PostPolicy::update()` → a voter that votes on the attribute `update` of a `Post`; `Response::deny('Locked.')` in a closure → `DenyResponse::make('locked', 'Locked.')`, whose first argument is the denial's key ([diverges](actions/can-be-authorized.md#the-voters-subject-is-the-record-else-its-class-and-explicit-arguments-replace-it) · [diverges](actions/can-be-authorized.md#a-voters-denial-carries-no-message-a-user-reads) · [diverges](support/deny-response.md#a-denial-is-symfonys-accessdecision-not-laravels-response)) |
| `TooManyRequestsException` of `danharrin/livewire-rate-limiting` | Symfony's `RateLimitExceededException` ([symfony/rate-limiter](../../vendor/symfony/rate-limiter)) | `rateLimitedNotification(fn (TooManyRequestsException $exception) => …)` → `rateLimitedNotification(fn (RateLimitExceededException $exception) => …)`, and `$exception->secondsUntilAvailable` → the injected `$seconds` ([diverges](actions/can-be-rate-limited.md#a-rate-limit-without-the-builder-throws) · [semantics](actions/can-notify.md#the-rate-limited-notification-counts-the-wait-from-the-exceptions-retry-after)); the account pages' `getRateLimitedNotification()` is [a rename](renames.md#renames) |
| Laravel's `Illuminate\Auth\Events`, which Filament's account pages dispatch | the events of `Sylament\Panels\Auth\Events` | `Illuminate\Auth\Events\Verified` → `Sylament\Panels\Auth\Events\Verified`, and `PasswordReset` and `PasswordResetLinkSent` alike ([diverges](panels/account-pages.md#an-event-holds-the-user-itself-and-is-final)) |
| A guard of `config/auth.php`, which `authGuard()` names | a firewall of `security.yaml`, with its user provider | `->authGuard('staff')` → no call on the panel: the firewall that matches the panel's path signs its users in ([diverges](panels/authentication.md#a-firewall-replaces-the-guard-and-the-panel-gate)) |
| `filament()->auth()->user()`, `filament()->getUserName()` and `filament()->getUserAvatarUrl()` in a Blade view, and a form there that posts to `filament()->getLogoutUrl()` | `sy_current_user()`, `sy_user_name()` and `sy_user_avatar_url()` in Twig, and a form built from `sy_logout_form()` | `filament()->getUserName($user)` → `sy_user_name(user)`; `action="{{ filament()->getLogoutUrl() }}"` → the `action` and the hidden `fields` of `sy_logout_form()`, its CSRF token among them, or `null` under a firewall without a logout ([diverges](panels/authentication.md#the-current-user-is-read-through-a-service-that-needs-no-securitybundle-to-exist) · [diverges](panels/authentication.md#the-logout-url-answers-null-for-a-panel-without-a-login)) |
| Alpine.js | Stimulus | `x-data` / `x-on:` → a controller under `packages/*/assets/src/controllers/`, wired with StimulusBundle's Twig helpers |
| A `window` event broadcast to reach one component among many | a method on the owning Stimulus controller, which its own targets scope | `repeater-collapse` / `repeater-expand` → the repeater controller's `collapseAll` / `expandAll` ([why](#a-window-broadcast-becomes-a-method-on-the-owning-controller)) |
| Filament's unprefixed color custom properties | `--sy-*` custom properties | `--primary-600` → `--sy-primary-600`, `--text` → `--sy-text` ([why](#custom-properties-carry-the---sy--prefix)) |
| `fi-*` classes | `sy-*` classes | `fi-icon-btn` → `sy-icon-btn`, `fi-disabled` → `sy-disabled`, `fi-sortable-ghost` → `sy-sortable-ghost` ([with a package code](#css-class-names-insert-a-package-code)) |
| `filament.*` route names | `sylament.*` route names | `filament.admin.pages.dashboard` → `sylament.admin.pages.dashboard`, built by [`Page::getRouteName()`](panels/page.md); the panel id and the page slug are untouched |
| A Laravel storage disk | A Flysystem storage ([league/flysystem-bundle](../../vendor/league/flysystem-bundle)) | `disk('public')` → `disk('public.storage')`, and `filament.default_filesystem_disk` → `sylament.default_filesystem_disk` ([file-upload.md](forms/file-upload.md#disk-names-a-flysystem-storage-and-there-is-no-publiclocal-swap), [`FilesystemRegistry`](support/filesystem-registry.md)) |
| `Str::uuid()` | `Uuid::v4()->toRfc4122()` ([symfony/uid](../../vendor/symfony/uid)) | [`FileUploadStateCast`](../../packages/schemas/src/State/Casts/FileUploadStateCast.php) keys a file map by uuid; `Str::ulid()` → `new Ulid()->toBase32()` names a stored upload |
| A `Str::` macro Filament declares in its service provider | a function in [`Sylament\Support`'s `helpers.php`](support/helpers.md) | `Str::sanitizeUrl($url)` → `sanitize_url($url)`, `Str::sanitizeCssColor($color)` → `sanitize_css_color($color)` ([why](#a-pure-str-macro-becomes-a-helper-function)) |
| `Arr::first()` | `array_first()` (PHP 8.5 native) | `FileUploadStateCast`'s single-file read; the no-callback arm of `Arr::first()` is `array_first()` exactly |
| `Str::kebab()`, `ucfirst()` and `ucwords()` on a generated label | Symfony String's `kebab()`, `title()` and `title(allWords: true)` ([symfony/string](../../vendor/symfony/string)) | `str($name)->kebab()->replace(['-', '_'], ' ')->ucfirst()` → `u($name)->kebab()->replace('-', ' ')->title()` ([where they differ](#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens)) |
| Laravel's translator (`__('filament-<pkg>::key')`) | a `TranslatableMessage` in the package's domain, which a getter translates through its injected translator ([shipped/catalogues.md](../../.claude/rules/shipped/catalogues.md), [i18n.md](../internals/i18n.md)) | `__('filament-actions::create.single.label', ['label' => …])` → `new TranslatableMessage('create.single.label', ['label' => …], 'sylament-actions')`, read back through [`HasTranslator`](support/component.md#a-message-is-translated-through-an-injected-translator-which-a-new-built-component-lacks) |
| Filament's lang arrays (`resources/lang/en/<file>.php`), `:label` placeholders and `trans_choice()` | `translations/<domain>+intl-icu.en.yaml`, nested as the array nests, a lang file's path segments included, each `/` turned into `.` and each `-` into `_`, with ICU `{label}` arguments and `{count, plural, …}` ([shipped/catalogues.md](../../.claude/rules/shipped/catalogues.md)) | `'label' => 'New :label'` in `create.php` → `create:` › `single:` › `label: 'New {label}'` in `sylament-actions+intl-icu.en.yaml`; `'breadcrumb' => 'Edit'` in `resources/pages/edit-record.php` → `resources:` › `pages:` › `edit_record:` › `breadcrumb: 'Edit'` in `sylament-panels+intl-icu.en.yaml` |
| Livewire's testing helper `Livewire::test()` | UX LiveComponent's `createLiveComponent()`, which actions' `InteractsWithLiveComponents` trait keeps and makes return Sylament's tester, on Symfony's test client | `Livewire::test(PostPublisher::class, ['postId' => 6])` → `$this->createLiveComponent(PostPublisher::class, ['postId' => 6])` in a `KernelTestCase` ([semantics](actions/testable.md#createlivecomponent-builds-uxs-tester-through-uxs-own-method) · [diverges](actions/testable.md#the-tester-mounts-its-component-outside-any-request)) |
| `Filament::setCurrentPanel()` before a test mounts a page | the page's `panelId` mount data | `Filament::setCurrentPanel('catalog')` → `createLiveComponent(EditPost::class, ['panelId' => 'catalog'])` ([page.md](panels/page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates)) |
| `Filament::getCurrentPanel()`, and `filament()` in a Blade view | the `CurrentPanel` service's `get()`, which a class takes through its constructor, and `sy_current_panel()` in Twig | `Filament::getCurrentPanel()?->getId()` → `$this->currentPanel->get()?->getId()`; `filament()->getBrandName()` in Blade → `sy_current_panel().getBrandName` in Twig ([diverges](panels/panel.md#the-current-panel-is-derived-from-the-request-not-stored-on-a-manager) · [diverges](panels/panel.md#a-template-reads-its-panel-through-sy_current_panel-not-a-global-helper)) |
| Livewire's `wire:navigate` on a link, which SPA mode adds (`wire:navigate.hover` when it prefetches) | Turbo Drive of `symfony/ux-turbo`, which navigates every link and form of a `spa()` panel's pages, so a link carries no attribute | a link a custom view writes with `wire:navigate` → a plain `href`; `spa(hasPrefetching: true)` keeps its name and leaves Turbo's hover prefetch on, which the Document of every other panel turns off with a `turbo-prefetch` meta of `false` ([diverges](panels/spa-mode.md#turbo-drive-navigates-every-link-in-a-spa-panel-so-no-component-renders-a-per-link-attribute)) |
| A plugin that implements `Filament\Contracts\Plugin` and writes its own `make()` and `get()` | a class that extends `Sylament\Panels\Plugin`, whose `make()` and `get()` reach the plugin through the panels' plugin resolver | `class BlogPlugin implements Plugin` with `make()` returning `app(static::class)` → `class BlogPlugin extends Plugin` with neither; a leftover `get(): static` fails at load against the base's `get(?Panel $panel = null)` ([diverges](panels/plugins.md#a-plugin-extends-plugin-where-a-filament-plugin-implements-the-interface) · [semantics](panels/plugins.md#a-plugin-ported-from-filament-deletes-its-make-and-get)) |
| A service provider's `register()` and `boot()`, and `app()` to resolve a class | the service container: autoconfiguration registers panel providers, resources, pages and relation managers as services, which take what they use through their constructors | a resource's static `form()` that calls `app(CategoryOptions::class)` → an instance `form()` that reads the `CategoryOptions` the resource's constructor received ([diverges](panels/resource.md#resource-is-a-service-not-a-static-class-string-registry)) |
| A resource's static methods (`form()`, `table()`, `getUrl()`, `getEloquentQuery()`) | instance methods of the resource service | `PostResource::getUrl('edit', ['record' => $post])` → `$this->postResource->getUrl('edit', ['record' => $post])` in a class that takes `PostResource` in its constructor ([diverges](panels/makers.md#a-resource-embeds-its-form-and-table-because-they-are-instance-methods-of-a-service)) |
| A resource's, a page's and a relation manager's static gates (`canAccess()`, `can*()`, `authorize*()`, `canViewForRecord()`) | instance methods, asked through the application's voters; a page's `shouldRegisterNavigation()` stays static | `public static function canAccess(): bool` → `public function canAccess(): bool` on a page, which takes its services through its constructor ([diverges](panels/resource.md#a-resources-authorization-methods-are-instance-methods) · [diverges](panels/page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators)) |
| `configureUsing()` called in a service provider's `boot()` | a service implementing `ConfiguresDefaults`, whose `configureDefaults()` runs once per kernel boot and calls `configureUsing()` there | `TextInput::configureUsing(fn (TextInput $input) => $input->maxLength(255))` in `AppServiceProvider::boot()` → the same call in a `ConfiguresDefaults` service's `configureDefaults()` ([diverges](support/contracts.md#app-wide-defaults-run-from-a-configuresdefaults-service-not-a-service-provider)) |
| The `FilamentColor`, `FilamentIcon` and `FilamentAsset` facades | the `sylament.colors`, `sylament.icons` and `sylament.stylesheets` configuration, or the `ColorManager` and `IconManager` services a class takes through its constructor | `FilamentColor::register(['primary' => Color::Teal])` → `primary: !php/const Sylament\Support\Colors\Color::Teal` under `sylament.colors` in `config/packages/sylament.yaml` ([semantics](support/color-manager.md#the-config-node-is-a-variable-prototype-with-key-normalization-off) · [diverges](support/icon-manager.md#the-facade-is-replaced-by-plain-injection) · [semantics](support/assets.md#app-wide-sheets-merge-in-reverse-bundle-order-and-the-application-replaces-a-plugins-sheet-in-place-and-appends-its-own)) |
| Vite, which builds a panel's theme for `viteTheme()` | AssetMapper, with the theme compiled by a Tailwind CLI, and `theme()` taking its AssetMapper path | `->viteTheme('resources/css/filament/admin/theme.css')` → `->theme('styles/admin-theme.css')` ([diverges](panels/panel.md#a-panels-theme-replaces-sylaments-sheet)) |
| A Blade component of Filament's (`<x-filament::button>`), with kebab-case attributes and a dotted name for a nested one | a Twig component of the support package (`<twig:SylamentSupport:Button>`), with camelCase props and one name for a nested one | `<x-filament::button icon-position="after">` → `<twig:SylamentSupport:Button iconPosition="after">`; `<x-filament::input.wrapper>` → `<twig:SylamentSupport:InputWrapper>` ([input-wrapper.md](support/input-wrapper.md)); `<x-filament::dropdown.list.item>` → `<twig:SylamentSupport:DropdownItem>` ([dropdown-item.md](support/dropdown-item.md)) |
| Blade Icons and its `heroicon-o-`, `heroicon-s-`, `heroicon-m-` and `heroicon-c-` names | Symfony UX Icons with Iconify names | `heroicon-o-envelope` → `heroicons:envelope`, `heroicon-s-envelope` → `heroicons:envelope-solid`, `heroicon-m-envelope` → `heroicons:envelope-20-solid`, `heroicon-c-envelope` → `heroicons:envelope-16-solid` ([diverges](support/icon-manager.md#icon-rendering-is-delegated-to-symfony-ux-icons) · [semantics](support/icon-manager.md#an-unprefixed-heroicon-case-is-the-mini-20px-set-and-our-literals-must-spell-it)) |
| Laravel's `LengthAwarePaginator`, which a table's `records()` closure returns | `Sylament\Support\Pagination\Paginator`, one page of rows with the counts the footer needs | `new LengthAwarePaginator($items, $total, $recordsPerPage, $page)` → `new Paginator($items, totalRecordCount: $total, page: $page, recordsPerPage: $recordsPerPage)` ([diverges](support/pagination.md#the-carrier-is-first-party-rather-than-an-ecosystem-package) · [diverges](support/pagination.md#one-carrier-expresses-both-shapes-rather-than-a-length-aware-and-a-simple-sibling)) |
| A table or a form echoed in a Livewire component's Blade view (`{{ $this->table }}`, `{{ $this->form }}`) | `sy_render_table()` and `sy_render_schema()` in the Live Component's Twig template | `{{ $this->table }}` → `{{ sy_render_table() }}`; `{{ $this->form }}` → `{{ sy_render_schema('form') }}` ([diverges](tables/tables-bundle.md#the-bundle-registers-a-sy_render_table-twig-extension-which-filament-has-no-counterpart-for) · [diverges](schemas/schema-extension.md#sy_render_schema-replaces-filaments-magic-schema-property-in-a-template)) |
| `$get('title')` in a field's Blade view | `get.value('title')` in the field's Twig template | `{{ $get('email') }}` → `{{ get.value('email') }}` ([diverges](schemas/get.md#value-is-a-sylament-only-reader-because-a-template-cannot-call-the-object)) |

### Carbon types become the PHP date interfaces

Carbon is a Laravel-ecosystem package with no place here, so every Filament signature naming a Carbon type takes the PHP interface it extends, and a value the port constructs is a `DateTimeImmutable`.
The lost surface is Carbon's fluent parsing and formatting sugar, which the consumers replace with `DateTimeImmutable::createFromFormat()` and `->format()` ([the cast](schemas/date-time-state-cast.md), [the pickers](forms/date-time-picker.md)).
Where a Carbon method has no `DateTime` equivalent at all, the port ports it: `$state->diffForHumans()` becomes [`Sylament\Support\diff_for_humans($date, $now)`](support/helpers.md#diff_for_humans-is-a-carbon-port-not-a-carbon-dependency), which walks Carbon's own cascade at its `$parts = 1` default.
The helper takes `$now` explicitly where the method reads the clock, so it stays pure; that is the only shape difference.

### A browser event needs no `livewireId`, because its target is the host

Filament dispatches `form-validation-error` with `livewireId: $this->getId()`, and `reset-schema-component-state` with `{livewireId, schemaKey}`, because Livewire broadcasts an event to every component on the page and the id is how a listener recognizes its own host.
Here both travel as browser events dispatched on the host's own root through `dispatchBrowserEvent()`, and the listeners compare `event.target` with `this.element.closest('[data-controller~="live"]')`, so the id has nothing left to disambiguate.
`sy:form-validation-error` carries `schemaKey` instead, which Filament's carries nowhere; the root controller's reveal reads no payload, so no toolkit listener reads the identity.
Both event names carry over behind the [`sy:` prefix](#a-browser-event-takes-the-sy-prefix-not-the-controller-identifier); only the payload translates, so neither is a rename.

### A browser event takes the `sy:` prefix, not the controller identifier

Every browser event Sylament dispatches or listens to is `sy:<kebab-case name>`, one flat shape, and Filament's name follows the prefix verbatim where Filament has the event, so a migrator's grep for Filament's name still hits.
A controller's own event is `sy:<controller key>-<event>`, dispatched with `this.dispatch(name, { prefix: 'sy' })`: `sy:sortable-end`, `sy:modal-dismissed`.
Filament's `modal-closed` (`{ id }`, after any close) has no Sylament counterpart: `sy:modal-dismissed` is another event, bubbling from the dialog with `{}` only when it closes in the browser while the server still holds it open ([modal.md](support/modal.md#the-client-side-close-reports-itself-with-a-symodal-dismissed-event)), so it is not a rename of Filament's.
The plumbing events take the prefix too (`sy:notification`, `sy:select-refresh-selected-option-label`, `sy:schema-component-method-result`), and so do the action protocol's attributes, `data-sy-action-*`, beside the existing `data-sy-group`.
Native DOM events (`change`, `input`), UX LiveComponent's `live:*` events and Turbo's `turbo:*` events, which the toolkit listens to and never dispatches, are not ours to name and keep their names.
Controller identifiers keep `sylament`, and `localStorage` keys keep their names: `sylament.*` for Sylament's own, Filament's shapes for the per-instance ones.

Stimulus's default event prefix is the controller identifier, and Sylament does not use it: the identifier follows the file's path (`sylament--support--sortable`), so a controller that moves between packages would rename its event, and an application that registers a class under an identifier of its own would rename the events it listens to.
Because the prefix is systematic, no name in it is a row of [the Renames table](renames.md#renames).

### A window broadcast becomes a method on the owning controller

Filament's `repeater-collapse` / `repeater-expand` are dispatched on `window` and keyed by state path, so every repeater on the page hears them and matches itself.
Here the collapse-all and expand-all triggers bind straight to `collapseAll` / `expandAll` on the repeater's own controller, which iterates its `item` targets.
Stimulus scopes targets to the nearest controller of the same identifier, so a nested repeater's items are never touched and two cards rendering the same state path cannot cross-talk.
The events have no Sylament names because nothing dispatches them; nothing public is renamed.

### A pure `Str::` macro becomes a helper function

There is no `Str` class here to extend and no provider to boot it in, so a macro whose body is pure lands in `helpers.php` under the snake_case naming the rest of that file uses.
The body ports verbatim, `// Security:` comments included; only the call site changes shape.
A macro that needs a service goes onto the service or Twig extension owning the dependency instead; [`generate_icon_html()`](support/helpers.md#generate_icon_html-moved-to-the-twig-extension) is the precedent, and the reason `helpers.php` is pure-only.

### Symfony's `kebab()` and `title()` differ from Laravel's on acronyms, a leading separator and hyphens

Every label the port generates from a name where Filament does goes through Symfony String: `kebab()` where Filament calls `Str::kebab()`, `title()` where it calls `ucfirst()`, and `title(allWords: true)` where it calls `ucwords()`.
`title()` keeps its default `allWords: false` at every `ucfirst()` site, so it capitalizes the first letter only, and `releasedAt` reads "Released at" in both.
The two libraries differ in three places:
- `kebab()` keeps a run of capitals as one word where Laravel splits each: `URL` reads "Url" here and "U r l" in Filament, `userID` "User id" and "User i d", `HTMLParser` "Html parser" and "H t m l parser".
- A leading separator differs: `kebab()` drops it where Laravel's keeps it, and `title()` capitalizes the first letter after a word boundary where `ucfirst()` capitalizes the first character, so a field named `_name` reads "Name" here and " name" in Filament, and a tab keyed `_draft` " Draft" and " draft".
- `title(allWords: true)` capitalizes after every word boundary where `ucwords()` capitalizes after whitespace only, so a record label `e-mail` title-cases to "E-Mail" here and "E-mail" in Filament.
The port keeps Symfony's casing: the differences touch only acronyms, a leading separator and a hyphenated word, and a copy of Laravel's `Str` would be code the ecosystem principle leaves to Symfony String.
A `translateLabel()` key is the generated label, so for these names a catalogue written against Filament answers under a different key.
[`get_record_label()`](support/helpers.md#get_record_label-is-a-rename-and-it-is-what-put-symfonystring-in-supports-manifest) records the same acronym handling for the record label.

### CSS class names insert a package code

CSS class names are not a flat prefix swap: bundles above support insert a package code (`sy-fo-field`, `sy-sc-grid`), support-level classes carry none (`sy-icon-btn`), and every template root also gets the bare `sy` marker class.
A class handed to a third-party library, such as `sy-sortable-ghost` through SortableJS's `ghostClass`, follows [the third-party-library rule](../internals/styling.md#why-is-a-third-party-library-styled-under-a-sylament-class).
Why: [`docs/internals/styling.md`](../internals/styling.md#why-do-templates-carry-only-semantic-classes).

### Custom properties carry the `--sy-` prefix

The same `fi-` → `sy-` translation covers CSS custom properties, and there it is load-bearing rather than cosmetic.
Filament's color variables are unprefixed — `--primary-600`, `--color-600`, `--text`, `--dark-hover-bg` — and Sylament's are `--sy-primary-600`, `--sy-color-600`, `--sy-text`, `--sy-dark-hover-bg`, whether they are written in a stylesheet, emitted inline by `ColorManager::getComponentCustomStyles()`, or emitted into a `<style>` element by `sylament_styles()`.
Custom properties inherit and Sylament embeds into a page it does not own, so one `:root { --text: … }` in the host app would otherwise repaint every Sylament component.
The exception is the Filament-verbatim grid variables (`--cols-lg`, `--col-span-default`), which stay unprefixed on purpose — [styling.md](../internals/styling.md#why-are-per-instance-values-inline-variables) draws that line.
The porting cost and the reasoning: [color-manager.md](support/color-manager.md#every-emitted-custom-property-carries-the---sy--prefix).

## Namespace segments

Segments carry over from Filament **verbatim** — `Components\`, `Enums\`, `Exceptions\`, `Concerns\`, `Contracts\`, `Icons\` and the rest all keep Filament's spelling, so `Filament\Support\Components\Concerns\` is `Sylament\Support\Components\Concerns\`.
Two segments change, each only because the thing it named was replaced or has no Symfony counterpart at all, and the panel package gains one:

| Filament | Sylament | Why |
| --- | --- | --- |
| `View\` | `Twig\` | The Blade → Twig idiom; Laravel's `ComponentAttributeBag` and Filament's `SupportIconAlias` both live in `Sylament\Support\Twig\`. |
| `Filament\` (the panel package's root) | `Sylament\Panels\` | Every package's namespace is `Sylament\<Package>\`, so the panel package, whose classes Filament keeps at its root, gains `Panels\`: `Filament\Panel` is `Sylament\Panels\Panel`. |
| `Http\Controllers\` | `Controllers\` | Symfony has no `Http\` application tier; the plural `Controllers` is [Filament's, kept](#no-segment-is-renamed-for-style). |

### No segment is renamed for style

Only the Laravel `Http\` tier drops from `Http\Controllers\`: middleware became event listeners and a response is Symfony's own object, so the segment names nothing here.
The plural `Controllers` is Filament's spelling kept verbatim, matching the repository's plural object directories (`Pages\`, `Components\`, `Exceptions\`), although Symfony's own bundles use a singular `Controller\` (FrameworkBundle, WebProfilerBundle).
Symfony's habit of a singular `Exception\` is not followed either: matching Filament costs a migrating user nothing to learn, and one carve-out is worse than none.

### Three namespaces leave `Components\`

What they hold is not part of the component tier — neither a component, nor a concern or contract of one.
Two of them land under `State\` rather than at the root, filing beside the [`PropertyAccessor`](schemas/property-accessor.md) they read and write through; each drops the segment that `State\` says for it (`StateCasts` → `Casts`, `Utilities` → nothing, since the word named no category):

| Filament | Sylament | Holds |
| --- | --- | --- |
| `Filament\Schemas\Components\StateCasts\` | `Sylament\Schemas\State\Casts\` | `StateCast` and its implementations — value objects that transform state |
| `Filament\Schemas\Components\Utilities\` | `Sylament\Schemas\State\` | `Get` / `Set` — the closure-injected state accessors |
| `Filament\Support\Components\ComponentManager` | `Sylament\Support\Configuration\ComponentManager` | The `configureUsing()` registry, [filed by capability](support/component-manager.md#the-manager-lives-in-configuration-not-components) |

A migrating user importing `Filament\Schemas\Components\Utilities\Get` will not find it by prefix swap alone, which is why these are recorded here rather than left to the verbatim rule.

### The color tier files under `Colors\`, not under `Twig\Components\`

The color tier leaves `View\` for the same reason, and is the one place the `View\` → `Twig\` translation is deliberately **not** applied:

| Filament | Sylament | Holds |
| --- | --- | --- |
| `Filament\Support\View\Components\` (the policy objects) | `Sylament\Support\Colors\Components\` | `BadgeComponent`, `ButtonComponent`, … — the per-element contrast policies |
| `Filament\Support\View\Components\ColorMaps\` | `Sylament\Support\Colors\Maps\` | `ComponentColorMap` and the two specialized resolvers |
| `Filament\Support\View\Components\Contracts\` | `Sylament\Support\Colors\Contracts\` | `HasColor` (the `getColorMap()` one) and `HasDefaultGrayColor` |
| `Filament\Schemas\View\Components\` | `Sylament\Schemas\Colors\Components\` | schemas' `TextComponent` and `IconComponent` |
| `Filament\Tables\View\Components\Columns\` | `Sylament\Tables\Colors\Components\` | tables' `TextColumnComponent\ItemComponent`, `TextColumnComponent\ItemComponent\IconComponent` and `IconColumnComponent\IconComponent` |
| `Filament\Notifications\View\Components\` | `Sylament\Notifications\Colors\Components\` | notifications' `NotificationComponent` and `NotificationComponent\IconComponent` |

`Sylament\Support\Twig\Components\` — where the translation would have put them — means a class-backed **renderable** Twig component, the shape actions' `Modals` has.
A color policy is never rendered and has no template, so it is filed by capability at `src/` level like `Evaluation\Invoker` and `Configuration\ComponentManager`.
Class names, including the nesting (`DropdownComponent\ItemComponent`, `TextColumnComponent\ItemComponent\IconComponent`), are Filament-verbatim to any depth; only the leading segments move.
Detail: [color-policies.md](support/color-policies.md#the-tier-is-filed-under-colors-not-under-twigcomponents).

The tables row absorbs one more segment than the others: Filament groups its tables policies under a `Columns\` directory, which is the **only** child `View\Components\` has there, so it separates nothing from anything and is dropped into the leading segments rather than carried.
Everything below it is untouched, so an icon policy belonging to the text column's item is `TextColumnComponent\ItemComponent\IconComponent` here exactly as it is there, the same nesting support's blocked [`DropdownComponent\ItemComponent\IconComponent`](support/color-policies.md#surface) row names.
The nesting is a class-string a consumer types into `sy_color_attributes()`, so a flatter spelling would be a rename in everything but name.

### Support-level traits split by who composes them

`Filament\Support\Concerns\` has two destinations:

| Filament | Sylament | Which traits |
| --- | --- | --- |
| `Filament\Support\Concerns\` | `Sylament\Support\Components\Concerns\` | Everything only a component composes — `HasIcon`, `HasColor`, `HasExtraAttributes`, … and `Configurable`, whose sole consumer is `Component` |
| `Filament\Support\Concerns\` | `Sylament\Support\Concerns\` | `EvaluatesClosures` and `HasDefaultDataFormattingSettings` |

`EvaluatesClosures` stays at root because a non-component composes it, which is checkable in Filament rather than a matter of taste: of its three direct importers there, two — `Colors\ColorManager` and `TimezoneManager` — are plain manager classes.
[`Sylament\Support\Colors\ColorManager`](../../packages/support/src/Colors/ColorManager.php) composes the trait to evaluate a `Closure` palette registration, and it is not a component, so a trait under `Support\Components\Concerns\` would be the wrong import.
The hold moves only if that consumer goes away.

### `CanBeMarkedAsRequired` moves down into schemas

This trait moves **down a package** for the same who-composes-it reason, except that here the layering forces it rather than merely suggesting it:

| Filament | Sylament | Which trait |
| --- | --- | --- |
| `Filament\Forms\Components\Concerns\` | `Sylament\Schemas\Components\Concerns\` | `CanBeMarkedAsRequired` |

Filament hosts the trait in forms yet imports it from schemas' `Fieldset` (`vendor/filament/schemas/src/Components/Fieldset.php`) — an upward import from schemas into forms.
Here `forms` depends on `schemas`, so that direction cannot be reproduced, and the trait has to sit at or below the lower package for both consumers to reach it.
Nor is that a style question: the CI split publishes each package standalone, so a package leaning on a symbol only a sibling declares breaks the moment it is installed on its own.
The class name, methods and body are unchanged, which is why this is a relocation rather than a rename.
See [schemas/can-be-marked-as-required.md](schemas/can-be-marked-as-required.md).

### `HasHint` moves down into schemas

| Filament | Sylament | Which trait |
| --- | --- | --- |
| `Filament\Forms\Components\Concerns\` | `Sylament\Schemas\Components\Concerns\` | `HasHint`, which infolists' copy folds into |

Forms' `Field` composes it and infolists' entries are its intended second consumer.
Infolists may not require forms, so the trait sits below both.
See [schemas/has-hint.md](schemas/has-hint.md#one-trait-in-schemas-serves-what-filament-writes-twice).

### `CanFormatState` moves down into support

| Filament | Sylament | Which trait |
| --- | --- | --- |
| `Filament\Tables\Columns\Concerns\` | `Sylament\Support\Components\Concerns\` | `CanFormatState`, which infolists' copy folds into |

Filament writes it once for a column, once for an entry and once more for a summarizer.
Nothing in it needs a table or a schema, so the lowest package that reaches every symbol it needs is support, and the summarizer composes its `CanFormatValue` half.
See [support/can-format-state.md](support/can-format-state.md).

### The columns' `CanOpenUrl` folds into the one in schemas

| Filament | Sylament | Which trait |
| --- | --- | --- |
| `Filament\Tables\Columns\Concerns\` | `Sylament\Schemas\Components\Concerns\` | `CanOpenUrl`, which Filament writes once for schema components and once for columns |

Tables requires schemas, so a column composes the schemas trait, and one sanitizer guards every link.
See [schemas/can-open-url.md](schemas/can-open-url.md).

### `FusedGroup` moves up into forms

One **component** moves the other way for the same reason, an upward import from schemas into forms:

| Filament | Sylament | Which class |
| --- | --- | --- |
| `Filament\Schemas\Components\FusedGroup` | `Sylament\Forms\Components\FusedGroup` | `FusedGroup` alone |

The criterion in both directions is **the lowest package that reaches every symbol the thing needs**.
For a trait two tiers compose, that is the lower package, so `CanBeMarkedAsRequired` goes down.
The reasoning, with the three forms concerns, the forms contract and the CSS class code, is in [forms/fused-group.md](forms/fused-group.md#fusedgroup-lives-in-forms-not-schemas).

### `HasCellState` and `CanAggregateRelatedRecords` move up into tables

They are two of the traits Filament's `Column` composes from `Support\Concerns\`, and both reach Doctrine.
`support` depends on neither Doctrine nor schemas — deliberately, since [nothing is pushed down into support that support does not use](../../.claude/rules/repository/manifests.md) — so hosting them there would mean either dragging the ORM into the base package for one consumer or splitting one read across two packages:

| Filament | Sylament | Which trait |
| --- | --- | --- |
| `Filament\Support\Concerns\HasCellState` | `Sylament\Tables\Columns\Concerns\HasCellState` | The cell read, which goes through schemas' `PropertyAccessor` — [why](tables/has-cell-state.md#hascellstate-is-relocated-into-the-column-tier) |
| `Filament\Support\Concerns\CanAggregateRelatedModels` | `Sylament\Tables\Columns\Concerns\CanAggregateRelatedRecords` | The six aggregate declarations, read by tables' own [batched aggregate query](tables/has-query.md#an-aggregate-is-a-batched-side-query-and-a-hidden-subselect-never-a-select-on-the-page-query) |

Filament's placement serves a **second** consumer in both cases — `Actions\Exports\ExportColumn` composes each of them — and the port has no export surface.
When `ExportColumn` is ported, both move to the lowest package both consumers reach, which is `schemas` (`tables` and `actions` each require it) and still not `support`.
The first is a pure relocation; the second is [also renamed](renames.md#renames), which is why it has a table row of its own and this one does not repeat it.

## Names with no Filament source

Methods, classes and events that exist only here, because a port needed behavior Filament has no member for.
Nothing to rename from, so they are listed rather than mapped — and listed at all so a migrating user who greps Filament for the name and finds nothing knows the absence is real.

| Sylament | On | Why it is not a rename |
| --- | --- | --- |
| [`HasSlotSchemas`](schemas/has-slot-schemas.md) | `Sylament\Schemas\Components\Concerns` | Filament [copies the slots into each component](schemas/has-slot-schemas.md#the-slots-are-one-trait-where-filament-copies-them-into-each-component) and has no trait to name. |
| [`HasStateItems`, `HasTextItems`, `HasIconItems`, `HasImageItems`, `HasColorItems`](support/has-state-items.md) | `Sylament\Support\Components\Concerns` | Filament declares these members on each column and entry class, so there is no trait to name. |
| [`EvaluatesItemState`](support/has-related-record.md#the-injection-is-a-trait-of-its-own) | `Sylament\Support\Components\Concerns` | Filament declares its one method on `HasRelatedRecord`, which two composers here cannot take. |
| [`canResolveStoredFile()`](support/has-state-items.md#a-path-can-be-refused-before-the-disk-is-read), `getDefaultImageHeight()` | `Sylament\Support\Components\Concerns\HasImageItems` | Filament writes the check and the height into each class's own body. |
| [`getDefaultBooleanIcon()`, `getBooleanIconText()`, `isBooleanState()`](support/has-state-items.md#the-alias-is-resolved-in-php-and-only-the-icons-have-one) | `Sylament\Support\Components\Concerns\HasIconItems` | Filament writes the alias, the text and the detection into each class's own body. |
| [`HasNullableBranch`](schemas/has-nullable-branch.md) | `Sylament\Schemas\Components\Concerns` | It holds `nullWhenBlank()` and `isBlankStateValue()`, and Filament has no branch pass for them to belong to. |
| [`nullWhenBlank()`](schemas/has-nullable-branch.md#a-declared-branch-is-nulled-whole-before-its-leaves-are-written) | `Sylament\Schemas\Components\Concerns\HasNullableBranch` | Filament's nearest member, `relationship(condition:)`, has the inverted polarity (true means *save*) and no built-in blank test. |
| [`isBlankStateValue()`](schemas/has-nullable-branch.md#the-built-in-blank-test-asks-the-branchs-own-leaves) | `Sylament\Schemas\Components\Concerns\HasNullableBranch`, overridden on `Checkbox` / `Toggle` | Filament has no branch pass for the predicate to serve. |
| [`ownsRecordSubtree()`](schemas/belongs-to-record.md#a-component-can-own-its-whole-record-subtree) | `Sylament\Schemas\Components\Concerns\HasChildComponents` | Filament maps by wholesale array assignment, so it has no record path map to mark. |
| [`itemsAs()`](forms/repeater.md#the-item-cast-fires-at-the-repeaters-two-pipeline-boundaries-not-in-the-generic-seam) | `Sylament\Forms\Components\Repeater` | Filament's nearest member, `relationship()`, is identity-keyed mapping, which is [exclusive with `itemsAs()`](forms/repeater-relationship.md#the-relationship-family-loses-its-caches-its-lifecycle-hooks-and-its-query-scope). |
| [`RecordTypeReader`](schemas/record-type-reader.md), `RecordTarget` | `Sylament\Schemas\State` | Eloquent attributes are untyped, so Filament has no write-side type question to answer ([why](#recordtypereader-and-recordtarget-have-no-filament-counterpart)). |
| [`ObjectStateCast`](schemas/object-state-cast.md) | `Sylament\Schemas\State\Casts` | Filament ships no object-constructing cast, so the name follows the shipped cast family (`BooleanStateCast`, `OptionStateCast`). |
| [`getOptionComparisonState()`](forms/has-options.md#the-option-vocabulary-is-normalized-once-rather-than-per-template) / `normalizeOptionComparisonValue()` | `Sylament\Forms\Components\Concerns\HasOptions` | Filament's Alpine writes `selected` / `checked` client-side, where the port [renders them in PHP](forms/select.md#the-template-renders-the-selected-state-itself); `normalizeOptionComparisonValue()` is the per-value half, public because `CanDisableOptionsWhenSelectedInSiblingRepeaterItems` compares a sibling item's raw value through it from outside the field. |
| [`isMultiple()`](forms/checkbox-list.md#ismultiple-is-port-plumbing-with-no-filament-counterpart) | `Sylament\Forms\Components\CheckboxList` | Filament reads multiplicity off `getRelationship(): ?BelongsToMany`'s return type. |
| [`ValidDate`](forms/date-comparison.md#the-date-comparison-family-builds-constraints-where-filament-builds-rule-strings) | `Sylament\Forms\Validation` | Filament writes the `rule('date')` string; [no stock constraint fits](#a-validation-constraint-is-first-party-only-where-no-stock-one-fits). |
| [`DateComparison`](forms/date-comparison.md#the-date-comparison-family-builds-constraints-where-filament-builds-rule-strings) | `Sylament\Forms\Validation` | Filament writes `"after:{$date}"` and friends; its operator constants carry Filament's rule spellings, so `dateComparisonRule()` passes its argument through. |
| [`Prohibited`](forms/can-be-validated.md#prohibited-is-first-party-because-blank-violates-on-an-empty-array), [`Distinct`](forms/can-be-validated.md#distinct-is-three-arms-of-one-first-party-constraint-not-laravels-rule), [`MatchesField`](forms/can-be-validated.md#same-different-and-confirmed-need-a-first-party-constraint), [`StartsWith`](forms/can-be-validated.md#the-format-sugar-is-stock-where-a-constraint-fits-and-first-party-where-none-does), `EndsWith`, [`Alpha`](forms/can-be-validated.md#the-format-sugar-is-stock-where-a-constraint-fits-and-first-party-where-none-does), `AlphaDash`, `AlphaNum`, `Ascii`, `ActiveUrl` | `Sylament\Forms\Validation` | Filament writes each as a Laravel rule string; [no stock constraint fits](#a-validation-constraint-is-first-party-only-where-no-stock-one-fits). |
| [`UniqueValue`](forms/probes-records.md#unique-and-exists-are-one-dql-probe-behind-a-container-service) / `ExistingValue` | `Sylament\Forms\Validation` | Filament writes the `unique` / `exists` rules; [named to avoid a collision](#uniquevalue-existingvalue-and-requiredvalue-are-named-to-avoid-an-import-collision). |
| [`RequiredValue`](forms/can-be-validated.md#required-carries-laravels-blank-set-not-symfonys) | `Sylament\Forms\Validation` | Laravel's `required` rule, which Symfony's `NotBlank` is not; [named to avoid a collision](#uniquevalue-existingvalue-and-requiredvalue-are-named-to-avoid-an-import-collision). |
| [`MinFileSize`](forms/file-upload.md) | `Sylament\Forms\Validation` | Filament writes Laravel's `min:{n}` rule, and Symfony's `File` caps a size but never floors it; the unit is kibibytes, as `BaseFileUpload::minSize()` translates. |
| [`PresenceGate`](schemas/presence-gate.md) | `Sylament\Schemas\Validation` | Its source, Laravel's `Validator::presentOrRuleIsImplicit()`, is a private method; Symfony's validator has no implicit-rule concept. |
| [`ImplicitConstraint`](schemas/presence-gate.md) | `Sylament\Schemas\Validation\Contracts` | Laravel's equivalent is a hardcoded `$implicitRules` array of rule names. |
| [`Paginator`](support/pagination.md) and its counts — `getRecords()`, `getTotalRecordCount()`, `getPage()`, `getRecordsPerPage()`, `getLastPage()`, `getFirstRecordNumber()`, `getLastRecordNumber()`, `getPageWindow()`, `withRecords()` | `Sylament\Support\Pagination` | Filament returns Laravel's `LengthAwarePaginator` ([why first-party](support/pagination.md#the-carrier-is-first-party-rather-than-an-ecosystem-package), [why named in full](support/pagination.md#the-counts-are-named-in-full-not-abbreviated)). |
| [`getPaginator()`](tables/table.md#getrecords-unwraps-the-paginator-and-getpaginator-is-the-only-seam-to-it) / `getTablePaginator()` | `Sylament\Tables\Table\Concerns\HasRecords`, `Sylament\Tables\Concerns\HasTable` | Filament's `getRecords()` is the paginator; here it answers the keyed array. |
| [`getQueryEntityManager()`](tables/has-query.md#every-read-clones-a-memoized-base-query) | `Sylament\Tables\Table\Concerns\HasQuery` | An Eloquent builder carries its own connection; Doctrine's read side takes an `EntityManagerInterface`. |
| [`getSearchDebounceMilliseconds()`](tables/can-search-records.md#getsearchdebouncemilliseconds-is-a-sylament-only-translation-of-filaments-duration-string) | `Sylament\Tables\Table\Concerns\CanSearchRecords` | Livewire parses Filament's duration string itself; UX's `debounce(N)` takes milliseconds. |
| [`SessionNotifications`](notifications/notifications-bundle.md#a-flash-bag-of-its-own-replaces-filaments-notification-mailbox-and-owns-the-key) — `push()` / `pull()`, `BAG_NAME`, `KEY` | `Sylament\Notifications\Delivery` | Filament's store is `NotificationMailbox`, which `push()`es and `flush()`es through the cache store and keeps only a scope key in the session. |
| [`LiveDeliverySubscriber`](notifications/notifications-bundle.md#the-live-delivery-decision-point-is-a-prerenderevent-subscriber-not-a-publishing-middleware) | `Sylament\Notifications\Delivery` | Filament's counterpart is a closure on the `dehydrate` hook in `NotificationsServiceProvider::packageBooted()`. |
| `sy:notification` (browser event) | dispatched by `Sylament\Notifications\Delivery\LiveDeliverySubscriber`, consumed by the stack's Stimulus controller | Filament's `notificationsSent` / `notificationSent` / `notificationClosed` / `notificationsClosed` are Livewire events with other jobs (its toast dispatches the batched `notificationsClosed` from [`notification.js`](../../vendor/filament/notifications/resources/js/components/notification.js)); this one carries [rendered HTML](notifications/notifications.md#live-delivery-appends-server-rendered-html-instead-of-re-requesting-the-stack), and its name takes the [`sy:` prefix](#a-browser-event-takes-the-sy-prefix-not-the-controller-identifier) like every browser event. |
| [`sy_render_schema()`](schemas/schema-extension.md#sy_render_schema-replaces-filaments-magic-schema-property-in-a-template) | `Sylament\Schemas\Twig\Extension\SchemaExtension` | Blade renders Filament's schema by echoing it (`{{ $this->form }}`), as with `sy_render_table()` and `sy_render_action()`. |
| [`sy_render_table()`](tables/tables-bundle.md#the-bundle-registers-a-sy_render_table-twig-extension-which-filament-has-no-counterpart-for) | `Sylament\Tables\Twig\Extension\TableExtension` | Blade renders Filament's `Htmlable` table by echoing it, as with `sy_render_schema()` and `sy_render_action()`. |
| [`sy_render_action()`](actions/actions-bundle.md#the-bundle-registers-a-sy_render_action-twig-extension-which-filament-has-no-counterpart-for) | `Sylament\Actions\Twig\Extension\ActionExtension` | Blade renders Filament's action by echoing it (`{{ $this->deleteAction }}`), as with `sy_render_table()` and `sy_render_schema()`. |
| [`sy_current_page_path()`](panels/live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) | `Sylament\Panels\Twig\Extension\PanelExtension` | Livewire's updates post to one route whatever page drew them, and Filament's nearest member, `original_request()`, rebuilds the page's whole request, a helper the port [skips](support/helpers.md#surface). |
| [`getFormAction()` / `getSubmitLabel()`](panels/authentication.md#the-login-form-posts-natively-to-form_login) | `Sylament\Panels\Auth\Pages\Login` | Filament's form calls the Livewire method `authenticate()` from the button `getAuthenticateFormAction()` makes, while this one posts natively to `form_login`, so its template reads where the form posts and what its button says. |
| [`getFormattedState()`](support/can-format-state.md#getformattedstate-replaces-the-embedded-views-local-preamble) | `Sylament\Support\Components\Concerns\CanFormatState` | Filament computes it as a local in `toEmbeddedHtml()`. |
| [`getStateItems()`](support/has-state-items.md#getstateitems-is-the-cells-value-list) | `Sylament\Tables\Columns\TextColumn`, [`ColorColumn`](support/has-state-items.md#the-copy-values-are-resolved-only-for-a-copyable-swatch) and [`IconColumn`](support/has-state-items.md#an-item-whose-icon-resolves-blank-contributes-nothing-its-name-included), with `getStateOverListLimitCount()` beside it there, and with [`getStateOverLimitCount()`](support/has-state-items.md#getstateitems-resolves-urls-in-php-not-in-the-template) beside it on `Sylament\Tables\Columns\ImageColumn` | Filament builds the item list inline in `toEmbeddedHtml()`; `TextColumn`'s count says `List` because the column also has a character `limit()`. |
| [`getCellClassName()` / `getHeaderCellClassName()`](tables/column.md#the-hook-class-kebabs-each-dotted-segment-on-its-own) | `Sylament\Tables\Columns\Column` | Filament builds both strings inline, the cell's in `Columns/Column.php` and the header cell's in `Table/Concerns/HasColumns.php`. |
| [`getActionKind()`](tables/table.md#the-cell-wrapper-interleaves-the-column-arms-with-the-record-ones) | `Sylament\Tables\Columns\Column` | Filament's Blade branches on `$columnAction instanceof Action` inline. |
| [`getClientState()`](tables/has-columns.md#the-cell-repaints-from-the-root-because-a-touched-control-is-pinned-through-every-morph) | `Sylament\Tables\Columns\Concerns\CanUpdateState` | Filament's cell keeps the value in Alpine. |
| [`getUpdateStateError()`](tables/has-columns.md#the-refusal-is-request-scoped-and-server-rendered-where-filaments-lives-on-the-client) and [`getTableColumnStateError()`](tables/interacts-with-table.md#a-member-is-on-the-contract-when-something-outside-the-host-trait-calls-it) | `Sylament\Tables\Columns\Concerns\CanUpdateState` and `Sylament\Tables\Contracts\InteractsWithTable` | Filament throws out of `updateTableColumnState()` and Livewire hands the message to the client. |
| [`getInvalidMessage()`](tables/has-columns.md#a-changed-identifier-is-the-cells-own-error) | `Sylament\Tables\Exceptions\RecordWriteException` | Filament's write never refuses, because Eloquent attributes are untyped. |
| [`setTableColumnStateLogger()` / `getTableColumnStateLogger()`](tables/has-columns.md#a-record-type-the-input-cannot-hold-seeds-a-type-constraint-and-the-write-refuses-the-rest) | `Sylament\Tables\Concerns\HasColumns` | Filament logs nothing on a cell write, which Eloquent never refuses. |
| [`getRecordRouteKey()`](panels/resource.md#a-record-is-resolved-through-the-resources-own-query) | `Sylament\Panels\Resources\Resource` | An Eloquent model answers `getRouteKey()` itself through `UrlRoutable`; `getRecordRouteKeyName()` is ported. |
| [`getExtraHtmlAttributes()`](panels/page.md#getextrahtmlattributes-sets-the-documents-root-attributes-beside-its-lang) | `Sylament\Panels\Pages\Page` | Filament's layout writes its own `lang`, `dir` and classes on `<html>` and offers a page no getter beside `getExtraBodyAttributes()`. |
| [`getResourceInstance()`](panels/resource-pages.md) | `Sylament\Panels\Resources\Pages\Page` | Filament's `getResource()` class-string is called straight through, `static::getResource()::getModel()` and friends, throughout `Resources/Pages/Page.php`. |
| The `get*Class()` family — [`getSizeClass()`](support/has-state-items.md#getsizeclass-is-sylament-only-and-the-partial-resolves-the-size-twice), `getAlignmentClass()`, `getWeightClass()`, `getFontFamilyClass()`, [`ImageColumn::getLimitedRemainingTextSizeClass()`](support/has-state-items.md#the-sy-size-base-css-arm-is-not-ported), and schemas' own `Text::getSizeClass()` / forms' `Repeater::getAddActionAlignmentClass()` | `Sylament\Tables\Columns\TextColumn` / `ImageColumn`, `Sylament\Support\Components\Concerns\HasAlignment` / `HasWeight` / `HasFontFamily`, `Sylament\Schemas\Components\Text`, `Sylament\Forms\Components\Repeater` | [One pattern](#the-getclass-family-is-one-pattern-and-filaments-getclass-means-a-class-string). |
| [`resolveSchemaByName()`](schemas/interacts-with-schemas.md#resolveschemabyname-is-a-sylament-only-extraction-with-no-filament-source) | `Sylament\Schemas\Concerns\HasSchemas` | The gate is Filament's, a private step inside `InteractsWithSchemas::cacheSchema()`; only the name is new. |
| [`value()`](schemas/get.md#value-is-a-sylament-only-reader-because-a-template-cannot-call-the-object) | `Sylament\Schemas\State\Get` | Filament's templates call `$get('path')`; a Twig template cannot call the object it holds, so it reads `get.value('path')`. |
| `sy:schema-component-method-result` (browser event) | dispatched by `Sylament\Schemas\Concerns\HasSchemas::callSchemaComponentMethod()` | Filament's `callSchemaComponentMethod()` returns to Livewire, and `#[LiveAction]` has [no return channel](schemas/interacts-with-schemas.md#callschemacomponentmethod-answers-through-a-browser-event-with-no-partial-render). |
| `sy:select-refresh-selected-option-label` (browser event) | dispatched by `Sylament\Forms\Components\Select::refreshSelectedOptionLabel()`, consumed by forms' `select` Stimulus controller | Filament's `filament-forms::select.refreshSelectedOptionLabel` is a Livewire event; this is a [browser event with `{statePath}` alone](forms/select.md#refreshselectedoptionlabel-dispatches-a-browser-event-the-control-answers-by-re-syncing). |
| [`getFileUrl()`](support/filesystem-registry.md#getfileurl-mints-the-browser-facing-url) | `Sylament\Support\Filesystem\FilesystemRegistry` | Filament writes the `temporaryUrl()` / `url()` dance inline at each call site. |
| [`getActiveTabKey()`](schemas/tabs.md) | `Sylament\Schemas\Components\Tabs` | Filament's `getActiveTab(): int` answers a 1-based index for Alpine; the port renders the active tab and needs its key. `getActiveTab()` is ported beside it. |
| [`getStartStepKey()`](schemas/wizard.md) | `Sylament\Schemas\Components\Wizard` | The same split: Filament's ported `getStartStep(): int` answers the index its Alpine component consumes. |
| [`getActiveLiveComponentTab()`](schemas/tabs.md#two-sylament-only-accessors-carry-what-alpine-read-from-the-client) | `Sylament\Schemas\Components\Tabs` | Filament's Blade reads `$wire.{$property}` inside an Alpine expression. |
| [`getTabs()`](schemas/tabs.md#gettabs-filters-hidden-tabs-out-so-every-index-is-a-visible-position) | `Sylament\Schemas\Components\Tabs` | Filament repeats `$this->getChildSchema()->getComponents()` inline; [the name means something else on its page tier](#gettabs-and-getsteps-mean-something-else-on-filaments-page-tier). |
| [`GlobalSearchProviderRegistry`](panels/global-search.md#the-provider-is-resolved-through-a-tagged-registry-rather-than-app) | `Sylament\Panels\GlobalSearch` | Filament resolves the provider with `app()`; the shape follows [`ResourceRegistry`](panels/resource.md). |
| [`hasDetailLabels()`](panels/global-search.md#hasdetaillabels-is-a-per-result-check) | `Sylament\Panels\GlobalSearch\GlobalSearchResult` | Filament's Blade memoizes `Arr::isAssoc()` across the render, so the first result decides for all. |
| [`getGlobalSearchDebounceMilliseconds()`](panels/global-search.md#the-debounce-is-translated-for-ux-live-component-the-way-tables-already-does-it) | `Sylament\Panels\Panel\Concerns\HasGlobalSearch` | The [`getSearchDebounceMilliseconds()`](#names-with-no-filament-source) translation, one package up. |
| [`getWizard()`](schemas/step.md#the-owning-wizard-is-a-method-that-throws-rather-than-a-docblock-assertion) | `Sylament\Schemas\Components\Wizard\Step` | Filament reads the parent into a local inside `Step::toEmbeddedHtml()`; not the panel tier's `getWizardComponent()`. |
| [`CanPersistTableState`](tables/can-persist-table-state.md#the-session-key-is-the-host-class-so-two-instances-of-one-page-share-it) — the trait, plus `persistTableStateToSession()`, `readTableSessionState()`, `forgetTableSessionState()`, `getTableStateMainRequest()` and the `persistTable*InSession()` writers | `Sylament\Tables\Concerns\CanPersistTableState` | Filament's session reads and writes are inline in `bootedInteractsWithTable()`, a hook UX has no counterpart for. |
| [`groupTable()`](tables/grouping.md#the-state-is-one-non-writable-scalar-and-its-getter-is-what-forces-dehydratewith) and [`mountTableGrouping()`](tables/grouping.md#the-mount-clears-a-grouping-the-table-does-not-offer-before-it-seeds-the-default) | `Sylament\Tables\Concerns\CanGroupRecords` | Livewire writes Filament's public `$tableGrouping` straight from the client and seeds it in `bootedInteractsWithTable()`. |
| [`getTableGroupingColumn()`](tables/grouping.md#a-null-direction-is-not-ungrouped) | `Sylament\Tables\Concerns\CanGroupRecords` | Filament splits the token in its Alpine `x-data`; `getTableGroupingDirection()` is ported. |
| [`getTableRecordGroupBoundaries()`](tables/grouping.md#the-group-boundaries-are-one-php-map-rather-than-loop-carried-template-state) | `Sylament\Tables\Concerns\CanGroupRecords` | Filament's Blade loop carries the previous group key from row to row. |
| [`getGroupedTableSummaryQuery()`](tables/summarizer.md#the-per-group-figure-is-one-scoped-query-per-group-not-one-group-by) | `Sylament\Tables\Concerns\CanSummarizeRecords` | Filament computes every group's figures in one `GROUP BY` batch inside its view. |
| [`Columns\Summarizers\Concerns\HasSelectAlias`](tables/summarizer.md#the-alias-trio-is-one-trait-behind-a-marker-interface-where-filament-copies-it-three-times) and its `Contracts\HasSelectAlias` marker | `Sylament\Tables\Columns\Summarizers` | Filament copies the `selectAlias()` / `getSelectAlias()` / `getSelectedState()` trio into `Sum`, `Average` and `Count`. |
| [`Query\SummaryQuery`](tables/summarizer.md#every-summary-read-is-one-clone-with-the-order-reset-and-the-paging-cleared) — `readRow()`, `readDistinct()`, `qualifyAttribute()` | `Sylament\Tables\Query` | Filament writes `$query->select(…)->get()` inline in each summarizer. |
| [`getTableUrlMapping()`](tables/has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page) and the seven `modify*Prop()` modifiers (`modifyTablePageProp()`, `modifyTableSortProp()`, `modifyTableSearchProp()`, `modifyTableColumnSearchesProp()`, `modifyTableFiltersProp()`, `modifyTableGroupingProp()`, `modifyActiveTabProp()`) | `Sylament\Tables\Concerns\HasTable` and its concerns; `Sylament\Panels\Resources\Concerns\HasTabs` | Filament binds the props with a `#[Url]` attribute; a UX `#[LiveProp(modifier: …)]` names a method. `getTableQueryStringIdentifier()` [is Filament's](tables/has-table.md#the-query-string-identifier-is-live-on-the-table-and-dead-in-the-modifiers). |
| [`RecordKey::of()`](schemas/record-key-contract.md#the-api) / `find()` / `fromValues()` / `toIdentifier()` | `Sylament\Schemas\Identity\RecordKey` | Filament's `getRecordKey(Model \| array): string` reads one Eloquent key and has no inverse. |
| [`IdentifierConstraint::equals()`](schemas/record-key-contract.md#the-operations-and-their-dql) / `notEquals()` / `in()` / `notIn()` / `inColumns()` / `correlate()` / `select()` / `groupBy()` / `orderBy()` / `chunk()` / `batch()` | `Sylament\Schemas\Identity\IdentifierConstraint` | Eloquent writes each inline as a single-column comparison (`whereKey`, `whereKeyNot`). |
| [`KeySelection::keyOf()`](schemas/record-key-contract.md#the-operations-and-their-dql) / [`keyOfHydrated()`](schemas/record-key.md#a-hydrated-row-is-keyed-without-reading-its-fields-a-second-time) | `Sylament\Schemas\Identity\KeySelection` | Eloquent hands back models, so no row is re-keyed. |
| [`makeRecord()`](panels/create-record.md) | `Sylament\Panels\Resources\Pages\CreateRecord` | Filament's `handleRecordCreation(array $data)` builds `new ($this->getModel())($data)`; here `handleRecordCreation()` takes the record, a split [the Renames table](renames.md#renames) records. The name is borrowed from `TranslatableContentDriver::makeRecord()`. |
| [`makeUser()`](panels/registration.md#the-form-is-mapped-onto-a-user-that-makeuser-builds) | `Sylament\Panels\Auth\Pages\Register` | Filament's `handleRegistration(array $data)` creates the model from the data; here `handleRegistration()` takes the user, a split [the Renames table](renames.md#renames) records, and the name follows `makeRecord()`. |
| [`signIn()`](panels/authentication.md#a-page-signs-a-user-in-on-the-requests-firewall) | `Sylament\Panels\Auth\Pages\Register` | Filament calls `Filament::auth()->login($user)` inline in `register()`, so it has no method to override. |
| [`validateRecordKey()`](schemas/can-be-validated.md#a-taken-assigned-key-is-a-field-error-not-a-unique-violation) / `isRecordKeyValidated()` | `Sylament\Schemas\Concerns\CanBeValidated` (on `Schema`) | Filament has no automatic key rules; the shape follows its `bool \| Closure $condition = true` switches. |
| [`withEntityManager()`](schemas/association-reader.md#withentitymanager-is-a-clone-so-a-subclassed-reader-survives-the-rebind) | `Sylament\Schemas\State\AssociationReader` | An Eloquent relation carries its own connection; the name follows the house `with*` convention. |
| [`deleteSelectedRecordsByKey()`](actions/delete-action.md#the-by-key-arm-is-a-dql-delete-over-the-plucked-keys) | `Sylament\Actions\DeleteBulkAction` | Filament inlines `$action->getSelectedRecordsQuery()->delete()` in the action's closure. |
| [`HasTranslator`](support/component.md#a-message-is-translated-through-an-injected-translator-which-a-new-built-component-lacks) | `Sylament\Support\Concerns` | Filament calls Laravel's global `__()` and holds no translator, so the trait carrying an injected one has nothing to be named after. |
| [`setTranslator()` / `getTranslator()`](support/component.md#a-message-is-translated-through-an-injected-translator-which-a-new-built-component-lacks) | `Sylament\Support\Concerns\HasTranslator` | Filament holds no translator, so the `#[Required]` setter and the getter that refuses a `new`-built object have no Filament name. |
| [`translateText()`](support/component.md#a-message-is-translated-through-an-injected-translator-which-a-new-built-component-lacks) | `Sylament\Support\Concerns\HasTranslator` | Filament's getters translate with `__()` at the call; here one method turns a message into its string, leaving a string or a `Markup` untouched. |
| [`translateRecordText()`](actions/interacts-with-record.md#a-record-label-plural-label-or-title-is-a-string-or-a-message-translated-before-it-is-composed) | `Sylament\Actions\Concerns\InteractsWithRecord` | Filament's record label and title hooks answer strings `__()` already translated; here a hook may answer a message, which this protected step narrows to `?string` before a message composes it. |

### A validation constraint is first-party only where no stock one fits

Filament writes each of these as a Laravel rule string, so there is no class to rename from, and each was measured against the nearest stock Symfony candidate before being written.
`Blank` violates on `[]`, `IdenticalTo` throws on a null comparison value, `Type('alpha')` is byte-only `ctype_alpha`, `Charset('ASCII')` passes control characters, and nothing in `symfony/validator` resolves DNS.
Why no stock constraint serves `ValidDate` or `DateComparison` is in [date-comparison.md](forms/date-comparison.md#the-date-comparison-family-builds-constraints-where-filament-builds-rule-strings).
`Alpha`, `AlphaDash`, `AlphaNum` and `Ascii` are `Regex` subclasses that reuse Symfony's own validator — [principles §2](../internals/principles.md)'s *wrap* rung — which buys each a readable default message and its own `validationMessages()` class key.

### `UniqueValue`, `ExistingValue` and `RequiredValue` are named to avoid an import collision

They are named for what they assert rather than after Laravel's `unique`, `exists` and `required`.
Symfony ships its own `Constraints\Unique`, which asserts an array has no duplicates, and `Symfony\Contracts\Service\Attribute\Required` is the DI attribute `CanBeValidated` itself imports.
Two classes of one name in an import list would let an IDE auto-import the wrong one as a `validationMessages()` key, and an unmatched key is silently ignored by design.
`RequiredValue` exists at all because Symfony's `NotBlank` violates on `false`, so translating `required` to it would make every boolean field over a non-nullable column unsubmittable while off.

### The `get*Class()` family is one pattern, and Filament's `get*Class()` means a class-string

Each member is a getter beside `getX()` that turns the enum-or-string union `getX()` answers into the CSS class fragment a template emits (`sy-size-lg`, `sy-align-center`, `sy-font-bold`), passing a custom string through untouched.
Filament has no counterpart, because its embedded views hold the resolved value in a local and interpolate `"fi-size-{$size->value}"` at the point of use, which a Twig template cannot do without type-sniffing the union in markup.
The family is the [template-side counterpart](tables/text-column.md#the-cell-renders-a-twig-partial-where-filament-emits-an-embedded-view) of the preamble `getFormattedState()` translates, and a new member follows the pattern rather than earning a row of its own.
The name shape exists in Filament and means something else: `grep -rn "function get[A-Za-z]*Class()" vendor/filament/*/src` finds `getPageClass()` on `RelationGroup`, `RelationManager` and `ManageRelatedRecords`, and `getCsrfMiddlewareClass()` on `PanelProviderClassGenerator`, and every one returns a PHP class-string.
So a migrating user grepping the suffix lands on the panel tier, not on this.

### `getTabs()` and `getSteps()` mean something else on Filament's page tier

`Resources\Concerns\HasTabs::getTabs()` and `Resources\Pages\Concerns\HasWizard::getSteps()` are page methods a user overrides to declare tabs and steps, where the components' members answer what the component already holds.
Filament's `Tabs` names no list, repeating `$this->getChildSchema()->getComponents()` at each use site and filtering by type only where `toEmbeddedHtml()` needs it, while its `Wizard` has a protected [`getSteps()`](schemas/wizard.md#getsteps-is-public-where-filaments-is-protected) that the port makes public.
[`Panels\Resources\Concerns\HasTabs::getTabs()`](panels/has-tabs.md) ships under Filament's spelling, so both meanings of `getTabs()` exist in this codebase, as they do in Filament's.

### `RecordTypeReader` and `RecordTarget` have no Filament counterpart

They are Sylament-only classes rather than renamed Filament ones.
Eloquent attributes are untyped, so the write-side type question these answer cannot be asked there; [record-type-reader.md](schemas/record-type-reader.md) records the reasoning.

## Namespaces with no Filament source

Segments that exist only here, because a port needed classes Filament does not have.
Nothing to rename from, so they are listed rather than mapped.

| Sylament | Holds | Why it exists |
| --- | --- | --- |
| `Sylament\Support\Pagination\` | `Paginator` | Filament carries a page of records in Laravel's `LengthAwarePaginator`; the port supplies the carrier ([pagination.md](support/pagination.md)). |
| `Sylament\Notifications\Delivery\` | `SessionNotifications`, `NotificationsSessionFactory`, `LiveDeliverySubscriber` | Filament's delivery mechanics are a session literal and a provider closure; both are services here ([notifications-bundle.md](notifications/notifications-bundle.md)). |
| `Sylament\Forms\Validation\` | the constraints and their validators, plus `Concerns\ProbesRecords` | Filament emits Laravel rule strings; `Concerns\ProbesRecords` serves the two validators that are container services, `UniqueValueValidator` and `ExistingValueValidator` ([probes-records.md](forms/probes-records.md#unique-and-exists-are-one-dql-probe-behind-a-container-service)). |
| `Sylament\Schemas\Validation\` | `PresenceGate`, `RecordKeyGuard`, `Contracts\ImplicitConstraint` | Laravel's counterpart is a private method plus a string array inside `Validator`; the contract sits here because [neither a host nor a component implements it](../internals/php.md#contracts) ([presence-gate.md](schemas/presence-gate.md)). |
| `Sylament\Support\Evaluation\` | `Invoker`, `ClosureParameter` | Filament inlines the closure-resolution loop in `EvaluatesClosures` and falls back to `app()->make()` ([component.md](support/component.md#closure-resolution-lives-in-a-service)). |
| `Sylament\Schemas\Identity\` | `RecordKey`, `IdentifierConstraint`, `KeySelection`, `IdentifierFields` | Eloquent has no composite-key vocabulary ([record-key.md](schemas/record-key.md)). |

Each is filed by capability at `src/` level, like every other engine.
