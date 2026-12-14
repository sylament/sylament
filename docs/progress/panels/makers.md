---
description: The make:sylament-panel, -resource, -page, -relation-manager and -theme makers on MakerBundle, the panel and location rules they share, and the Doctrine mapping that --generate reads.
ports:
  - vendor/filament/filament/src/Commands/MakeResourceCommand.php
  - vendor/filament/filament/src/Commands/MakePageCommand.php
  - vendor/filament/filament/src/Commands/MakeRelationManagerCommand.php
  - vendor/filament/filament/src/Commands/MakePanelCommand.php
  - vendor/filament/filament/src/Commands/MakeThemeCommand.php
  - vendor/filament/filament/src/Commands/FileGenerators/
  - vendor/filament/support/src/Commands/Concerns/HasPanel.php
  - vendor/filament/support/src/Commands/Concerns/HasResourcesLocation.php
  - vendor/filament/support/src/Commands/Concerns/CanReadModelSchemas.php
owns:
  - packages/panels/src/Commands/Concerns/
  - packages/panels/src/Commands/FileGenerators/
  - packages/panels/src/Commands/MakePageCommand.php
  - packages/panels/src/Commands/MakePanelCommand.php
  - packages/panels/src/Commands/MakeRelationManagerCommand.php
  - packages/panels/src/Commands/MakeResourceCommand.php
  - packages/panels/src/Commands/MakeThemeCommand.php
  - packages/panels/src/Commands/Page.stub
  - packages/panels/src/Commands/PageTemplate.stub
  - packages/panels/src/Commands/RelationManager.stub
  - packages/panels/src/Commands/Resource.stub
  - packages/panels/src/Commands/ResourceCreateRecordPage.stub
  - packages/panels/src/Commands/ResourceEditRecordPage.stub
  - packages/panels/src/Commands/ResourceListRecordsPage.stub
  - packages/panels/src/Commands/ResourceManageRelatedRecordsPage.stub
  - packages/panels/src/Commands/ResourcePage.stub
  - packages/panels/src/Commands/ThemeCss.stub
---
# The panel makers (panels)

`make:sylament-panel`, `make:sylament-resource`, `make:sylament-page`, `make:sylament-relation-manager` and `make:sylament-theme` are the counterparts of Filament's `make:filament-*` commands, written as [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) makers (`AbstractMaker`) and registered only in a kernel that runs MakerBundle.
Each is `@internal`, with its `Concerns/` and `FileGenerators/` classes and its `.stub` skeletons, and keeps Filament's class name and option names; the commands' names, arguments and options are Stable by row C7 of [stability.md](../../internals/stability.md#configuration-and-routing), as `sylament:install`'s are.
What the makers share with the component makers of forms, tables and schemas, the file writer and the guard, is in [support's makers.md](../support/makers.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| The makers are services only in a kernel that runs MakerBundle | no counterpart: Filament registers its commands unconditionally | done | — | [semantics](#the-makers-register-only-in-a-kernel-that-runs-makerbundle) |
| [`make:sylament-resource <model>`](../../../packages/panels/src/Commands/MakeResourceCommand.php): the resource and its list, create and edit pages | [`MakeResourceCommand.php`](../../../vendor/filament/filament/src/Commands/MakeResourceCommand.php) | done | — | [semantics](#a-resource-embeds-its-form-and-table-and-its-pages-are-live-components) · [semantics](#the-registration-reminders-are-filaments-and-the-makers-edit-no-php) |
| `--generate` and `--record-title-attribute` | `--generate` and the `CanReadModelSchemas` mapping | done | — | [semantics](#generation-reads-the-doctrine-mapping-through-orms-class-metadata) · [diverges](#the-title-attribute-must-be-a-field-the-entity-maps) |
| `--model-namespace`, the namespace a short entity name resolves in | `--model-namespace` | done | — | [diverges](#the-resource-maker-leaves-the-entity-and-its-migration-to-symfonys-makers) |
| `--panel` and `--resource-namespace`, and the prompts for the model, title attribute, panel, namespace and generation | the same options and prompts | done | — | [semantics](#the-panel-is-the-argument-the-only-panel-or-the-default-one) · [semantics](#a-resource-or-page-goes-where-the-panel-discovers-it-else-where-psr-4-maps-the-default-namespace) |
| `--force` and the collision check | `--force` and `checkForCollision()` | done | — | [diverges](../support/makers.md#the-collision-check-throws-where-filaments-asks-to-overwrite) |
| `--simple`, `--view`, `--soft-deletes`, `--nested`, `--cluster` | the same options | skipped | — | [diverges](#the-resource-maker-rejects-the-options-whose-feature-is-not-ported) |
| `--model`, `--migration`, `--factory` | the same options | skipped | — | [diverges](#the-resource-maker-leaves-the-entity-and-its-migration-to-symfonys-makers) |
| `--embed-schemas`, `--embed-table`, `--not-embedded` and the `Schemas/` and `Tables/` classes | the same options | skipped | — | [diverges](#a-resource-embeds-its-form-and-table-because-they-are-instance-methods-of-a-service) |
| [`make:sylament-page <name>`](../../../packages/panels/src/Commands/MakePageCommand.php): a custom page and its template, or a page of a resource of Filament's `--type` values | [`MakePageCommand.php`](../../../vendor/filament/filament/src/Commands/MakePageCommand.php) | done | — | [semantics](#a-custom-page-is-a-class-and-a-template-named-after-its-namespace) · [semantics](#a-resource-page-goes-in-the-resources-pages-directory-whichever-layout-the-resource-has) · [diverges](#the-page-maker-refuses-a-resource-option-without---resource) |
| `--type=view` | the `view` type | blocked | `ViewRecord` | [diverges](#the-page-maker-rejects-the-view-type-and-the-cluster-option) |
| [`make:sylament-relation-manager <resource> <relationship> [<recordTitleAttribute>]`](../../../packages/panels/src/Commands/MakeRelationManagerCommand.php) with `--attach`, `--associate`, `--generate` | [`MakeRelationManagerCommand.php`](../../../vendor/filament/filament/src/Commands/MakeRelationManagerCommand.php) | done | — | [semantics](#the-relation-manager-attaches-or-associates-as-doctrines-mapping-says) · [semantics](#the-owner-needs-an-adder-and-a-remover-and-the-maker-notes-when-it-lacks-them) |
| `--record-title-attribute` of `make:sylament-relation-manager`, which wins over its `<recordTitleAttribute>` argument | `--record-title-attribute` | done | — | [diverges](#the-title-attribute-must-be-a-field-the-entity-maps) |
| `--related-model`, `--form-schema`, `--infolist-schema`, `--table`, `--view`, `--related-resource`, `--soft-deletes`, `--cluster` | the same options | skipped | — | [diverges](#the-relation-manager-maker-rejects-the-options-doctrine-or-the-layout-answers) |
| [`make:sylament-panel [id]`](../../../packages/panels/src/Commands/MakePanelCommand.php) | [`MakePanelCommand.php`](../../../vendor/filament/filament/src/Commands/MakePanelCommand.php) | done | — | [diverges](#make-panel-fails-where-install-skips) |
| [`make:sylament-theme [panel]`](../../../packages/panels/src/Commands/MakeThemeCommand.php) | [`MakeThemeCommand.php`](../../../vendor/filament/filament/src/Commands/MakeThemeCommand.php) | done | — | [semantics](#the-theme-source-sits-outside-assetmappers-paths-unless-tailwind-bundle-compiles-it) · [diverges](#the-theme-maker-installs-nothing-builds-nothing-and-edits-no-provider) |
| `HasPanel`, the panel and the location of what a maker writes | [`Concerns/HasPanel.php`](../../../vendor/filament/support/src/Commands/Concerns/HasPanel.php), [`HasResourcesLocation.php`](../../../vendor/filament/support/src/Commands/Concerns/HasResourcesLocation.php) | done | — | [semantics](#the-panel-is-the-argument-the-only-panel-or-the-default-one) |
| `RecordSchemaGenerator` | [`CanReadModelSchemas.php`](../../../vendor/filament/support/src/Commands/Concerns/CanReadModelSchemas.php) and the model-schema generators of forms, tables and infolists | done | — | [semantics](#generation-reads-the-doctrine-mapping-through-orms-class-metadata) · [diverges](#a-timestamp-field-is-recognised-by-a-wider-name-set-than-filaments-three) |
| _rest not audited yet_ | — | — | — | — |

## Semantics

### The makers register only in a kernel that runs MakerBundle

`SylamentPanelsBundle::loadExtension()` registers the five makers behind [`hasKernelBundle()`](../support/support-bundle.md#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle), each under a dotted id (`sylament_panels.make_resource_command`) with its class, explicit arguments and the `maker.command` tag.
In a kernel that does not run MakerBundle (installed for `dev` only, or `composer install --no-dev`) no maker is a service, the container builds, and no `make:sylament-*` command exists; Symfony itself prints its hint that the MakerBundle provides `make:` commands, so no stub command is registered.
`symfony/maker-bundle` is a `suggest` of panels and of the other packages that register makers, and a root `require-dev`; the guard is in [dependencies.md](../../internals/dependencies.md#the-guarded-optionals-and-their-pins).
The theme maker is told whether `Symfonycasts\TailwindBundle\SymfonycastsTailwindBundle` is in the kernel by that class name as a string, since the package is installed in no checkout of this repository.
A maker takes the directories it writes to as constructor arguments, the templates directory (`%twig.default_path%`) and for the theme the project directory, so a test hands it a scratch directory and never the fixture project.

### The panel is the argument, the only panel or the default one

`--panel` names a panel; without it the only panel is used, with several the prompt offers their ids with the default panel's preselected, and a run without prompts takes the default panel.
With no panel registered a maker fails with `Sylament has not been installed yet: run `php bin/console sylament:install --panels``, and with several and none the default a run without prompts fails naming `--panel` and the ids.
`make:sylament-theme` also takes the panel as an argument, as Filament's does.

### A resource or page goes where the panel discovers it, else where PSR-4 maps the default namespace

A maker pairs the panel's discovered namespaces with their directories, drops a directory inside `vendor/` (a plugin's), and uses the only one left; with several it takes `--resource-namespace` (matched in any letter case, and refused when the panel does not discover it) or asks, as Filament's `getResourcesLocation()` does.
A panel that discovers none gets `src/Sylament/Resources` and `src/Sylament/Pages` (`App\Sylament\Resources`) for the default panel and `src/Sylament/<Studly id>/…` beside it, the pairs [`sylament:install --panels` writes](install-command.md#the-provider-discovers-one-directory-pair-per-panel-under-srcsylament), and the directory is where Composer's PSR-4 map loads the namespace, never `<project>/src` by assumption.
On the resource maker `--resource-namespace` is also the namespace to write to when the panel discovers none; on the page and relation manager makers it names the namespace to look for the resource in, and a custom page's namespace is asked among several with no option, as Filament's page maker asks it.
A discovered directory is used with its dot segments collapsed as text.

### The registration reminders are Filament's, and the makers edit no PHP

No maker rewrites a provider or a resource: each prints Filament's reminder, worded as Filament's, after `Sylament <kind> [<class>] created successfully.`
A resource and a custom page print `Make sure to register the resource with [resources()] or discover it with [discoverResources()] in the panel service provider.` (`pages()` and `discoverPages()` for a page) only when the panel's list of discovered namespaces is empty, so a panel that discovers a namespace needs no edit for a resource or a custom page.
A page of a resource prints `Make sure to register the page in [<Resource>::getPages()].` and a relation manager `Make sure to register the relation in [<Resource>::getRelations()].`, since neither is found by discovery.

### A resource embeds its form and table, and its pages are live components

The resource is `<Plural>/<Model>Resource.php` (`final`, `$recordClass`, `$navigationIcon = 'heroicons:rectangle-stack'`, the title attribute when given, instance `form()`, `table()`, `getRelations()` and `getPages()`) beside `Pages/List<Plural>.php` with a `CreateAction` in its header, `Create<Model>.php`, and `Edit<Model>.php` with a `DeleteAction` in its header.
Each page carries the bare `#[AsLiveComponent]` the page passes require, and the list and edit pages declare their header actions in a public `getHeaderActions()`, where Filament's protected one would be an access-level fatal.
Without `--generate` the form and table hold `TextInput::make('<title>')->required()->maxLength(255)` and `TextColumn::make('<title>')->searchable()` when a title attribute is given, else a `//`, as Filament's embedded fallback does.
The plural is support's `plural()`, the helper `Resource::getSlug()` uses, so the generated resource's slug and its directory agree.

### Generation reads the Doctrine mapping through ORM's class metadata

`RecordSchemaGenerator` reads the entity's field and association mappings (ORM 3 objects, no array access) through `RecordManager`, so it asks the manager that maps the class.
The resource, page and relation-manager makers take the registry as an optional service: a kernel without DoctrineBundle still compiles, and each maker throws a `RuntimeCommandException` naming `doctrine/doctrine-bundle` where it reads the mapping (the page maker only for a related-records page).

| Mapping | Form | Table |
| --- | --- | --- |
| generated identifier, version field | skipped | skipped |
| `created*`, `updated*`, `deleted*` date and time (`createdAt`, `updated_at`, `deleted`) | skipped | `->toggleable(isToggledHiddenByDefault: true)` |
| string, `ascii_string` | `TextInput`, `->maxLength(length)`, and `->email()`, `->password()`, `->tel()` or `->url()` by the snake-cased name (`email`, `*_email`; `*password*`; `phone`, `tel`, `*_phone`; `url`, `website`, `*_url`, `*_website`) | `TextColumn->searchable()`; none for `*password*` |
| text | `Textarea->columnSpanFull()` | none |
| integer, smallint, bigint, decimal, float, smallfloat | `TextInput->numeric()` | `TextColumn->numeric()->sortable()` |
| boolean | `Toggle` | `IconColumn->boolean()` |
| date, datetime, datetimetz and time, each with its immutable twin | `DatePicker`, `DateTimePicker`, `TimePicker` | `->date()`, `->dateTime()`, `->time()`, with `->sortable()` |
| any type with an `enumType`, not a `simple_array` or `json`, which are skipped with the note | `Select->options(Enum::class)` | `TextColumn->badge()` |
| many-to-one, owning one-to-one | `Select::make('<association>')->relationship('<association>', '<title>')` | `TextColumn::make('<association>.<title>')->searchable()` |
| one-to-many, many-to-many, inverse one-to-one | skipped, with a note (the first two name `make:sylament-relation-manager`) | skipped |
| json, simple_array, binary, blob, any other type, an embeddable | skipped, with a note | skipped |
| a non-nullable field, or an association with a non-nullable join column | `->required()` | — |

The target's title is its `name`, else its `title`, else its first string field, else its only identifier field, so a composite key never names a title: an association whose target has none is skipped with a note.
Filament reads database columns and guesses names (`*_image` becomes a `FileUpload`, a price a money column); the mapping here names every type, so none of those guesses is ported.
The generated code compiles against PHPStan at level max unedited, and a column template the maker does not write is the application's to add.

### A custom page is a class and a template named after its namespace

`make:sylament-page Settings` writes `#[AsLiveComponent] final class Settings extends Page` with `protected string $template` naming a Twig template, and the template, which extends `@SylamentPanels/partials/Page/index.html.twig` and fills `page_content`.
A name ends at the end of the string, so a trailing newline is refused.
The template is at the class's namespace below the root namespace, kebab-cased (`App\Sylament\Pages\Settings` is `templates/sylament/pages/settings.html.twig`), never under `templates/components/`, which ux-twig-component would register as an anonymous component.

### A resource page goes in the resource's `Pages` directory, whichever layout the resource has

`--resource` names a resource by class or short name, with or without `Resource`, looked up as `<namespace>\<Name>Resource` and `<namespace>\<Plural>\<Name>Resource` under the namespaces the panel discovers and the default one; the class is loaded by the autoloader, since a resource generated a moment ago is in no compiled list.
The page goes in `Pages/` of a resource in its plural's namespace (`Posts\PostResource`), else in a directory named after the resource file, as Filament places it.
`--type` takes `custom` (a record page with `InteractsWithRecord` and a template), `create`, `edit` and `managerelated` (also `related`, `relation`, `relationship`), each a class Sylament ships; the manage-related page asks for the relationship and its title attribute, as Filament does, and takes its actions from the mapping as the relation manager does.

### The relation manager attaches or associates as Doctrine's mapping says

A many-to-many gets `AttachAction`, `DetachAction` and `DetachBulkAction`, a one-to-many `AssociateAction`, `DissociateAction` and `DissociateBulkAction`, and `--attach` or `--associate` overrides the mapping (both is refused); a to-one association is refused, naming the owner's to-many associations.
The manager's class is `<Studly relationship>RelationManager` in `RelationManagers/` of the resource, with the bare `#[AsLiveComponent]`, `$relationship`, and instance `form()` and `table()`.
The record class is read from the resource's static `$recordClass`, and `--generate` runs the generator on the related entity, leaving out the association back to the owner.
The title attribute must be a field of the related entity, as [the resource maker's](#the-title-attribute-must-be-a-field-the-entity-maps) must be, and the related-records page applies the same rule.

### The owner needs an adder and a remover, and the maker notes when it lacks them

An attach or an associate writes through the owner's collection, which Sylament's relationship contract reaches through an adder and a remover (`addPigment()` and `removePigment()` for `pigments`).
The maker looks for both by reflection and prints a note when either is missing, since the records the generated actions attach would be lost without them.

### The theme source sits outside AssetMapper's paths unless tailwind-bundle compiles it

`make:sylament-theme` writes `tailwind/<id>-theme.css`, which imports support's source entry from `vendor/` and scans `src/` and `templates/` with `@source` lines, both relative to the file, and prints the Tailwind compile line (the standalone CLI or `npx @tailwindcss/cli`, 4.1 or later) and `->theme('styles/<id>-theme.css')` for the provider.
A source under `assets/` with any compiler but tailwind-bundle breaks `debug:asset-map` in debug, because AssetMapper's CSS compiler cannot resolve the `@import` of a vendor file, so with `symfonycasts/tailwind-bundle` in the kernel the source is `assets/styles/<id>-theme.css`, which that bundle swaps the built file into, and the printed line is `tailwind:build assets/styles/<id>-theme.css` after listing the file under `symfonycasts_tailwind.input_css`.
The maker prints the `->theme()` line and never edits the provider, since `theme()` only assigns the path and the first render of a page throws for an asset AssetMapper does not know yet, so a provider edited before the build breaks the panel.

## Divergences

### The resource maker rejects the options whose feature is not ported

`--simple` and `--view` need `ManageRecords` and `ViewRecord`, which are not ported ([README](README.md#unported)); `--soft-deletes` has no Doctrine counterpart, and the soft-delete actions are skipped project-wide; `--nested` and `--cluster` land with their features.
Each is an unknown option, not a silent no-op.

### The resource maker leaves the entity and its migration to Symfony's makers

`--model`, `--migration` and `--factory` call Laravel's makers; `make:entity` and `make:migration` are Symfony's, and the resource maker names the entity it needs (`No class … exists: create the entity first, for instance with make:entity.`).
`--model-namespace` defaults to `App\Entity`.

### A resource embeds its form and table because they are instance methods of a service

Filament 5 writes `Schemas/PostForm.php` and `Tables/PostsTable.php` and calls them from static `form()` and `table()`; a Sylament resource is a service whose `form()` and `table()` are instance methods, so the only layout is the embedded one and `--embed-schemas`, `--embed-table` and `--not-embedded` do not exist.

### A timestamp field is recognised by a wider name set than Filament's three

Filament skips `created_at`, `updated_at` and `deleted_at` in a form and hides them by default in a table, matching those three names exactly.
`RecordSchemaGenerator::isTimestamp()` snake-cases the field name and accepts `created`, `updated` or `deleted`, bare or with an `_at`, `_on`, `_date` or `_time` suffix, so `createdAt`, `updated_on` and `deleted` match too, and only on a field whose mapped type is a date, a date-time or a time.
A boolean `deleted` or a string `created_by` is therefore an ordinary field, where Filament would treat a column named `deleted_at` as a timestamp whatever its type.

### The page maker rejects the view type and the cluster option

`ViewRecord` is not ported, so `--type=view` is refused with that reason, and `--cluster` lands with clusters.
There is no Sylament-only option: Filament asks the relationship of a manage-related page in a prompt, and so does the maker.

### The title attribute must be a field the entity maps

Filament's makers take any string; ours refuse anything but a mapped field, because the maker writes a `TextInput` and a `TextColumn` for it and the title feeds the record title and global search, none of which reads an association.
The resource maker, the relation manager maker and the related-records page of the page maker refuse alike, naming the entity and the attribute.

### The page maker refuses a resource option without --resource

`--type` other than `custom` and `--resource-namespace` only mean something for a page of a resource; Filament ignores both without `--resource`, and the maker refuses them, so an option that has no effect never reads as done.

### The relation manager maker rejects the options Doctrine or the layout answers

`--related-model` is Doctrine's mapping naming the target; `--form-schema`, `--infolist-schema` and `--table` name classes of a layout that embeds everything; `--soft-deletes` is the resource maker's; `--view` shows an infolist and infolists is a placeholder package; `--related-resource` needs a related-resource seam `RelationManager` does not have; `--cluster` lands with clusters.

### Make panel fails where install skips

`make:sylament-panel` calls `generatePanel($io, $id, isForced: $force, failIfExists: ! $force)`, so a provider that exists fails with `src/Panels/<Class>.php already exists: run the command again with --force to overwrite it.` as `RuntimeCommandException`, where `sylament:install --panels` prints "Skipped" and goes on.
MakerBundle's command returns 0 whatever the maker does, so the exit 1 comes from that exception.
The panel maker registers nothing in `bootstrap/providers.php`, since a Symfony kernel finds the provider by tag, and has no `--login`, middleware or widget lines, which the provider stub does not write either.

### The theme maker installs nothing, builds nothing and edits no provider

Filament's `make:filament-theme` installs Tailwind and the Vite plugin with the package manager, regex-edits `vite.config.js` and the provider, and offers to build; `--pm`, `--skip-install` and `--skip-build` do not exist here, because the maker runs no package manager and no build and prints the lines instead.
Its source is `tailwind/` or tailwind-bundle's `assets/styles/`, not `resources/css/filament/<id>/`.
