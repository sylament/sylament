---
description: The View schema component, which renders a template the application names, handed the schema component context.
ports:
  - vendor/filament/schemas/src/Components/View.php
owns:
  - packages/schemas/src/Components/View.php
---
# View (schemas)

[`Sylament\Schemas\Components\View`](../../../packages/schemas/src/Components/View.php) extends the schemas [`Component`](component.md).
It renders the template it is made with, which receives the component as `component` and the [schema component context](component.md#a-components-template-receives-get-operation-and-record-and-every-override-merges-them), `get`, `operation` and `record`, beside whatever `templateData()` adds.
`view()` → `template()` is the Blade → Twig translation the [idiom table](../translations.md#idiom) records, not a rename.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(string $template)`](../../../packages/schemas/src/Components/View.php) | [`View::make()`](../../../vendor/filament/schemas/src/Components/View.php) | done | — | [diverges](#make-sets-the-template-where-filaments-final-constructor-does) |

## Divergences

### `make()` sets the template where Filament's final constructor does

Filament declares `final public function __construct(string $view)` and resolves the class through `app(static::class, ['view' => $view])`.
A Sylament component takes no constructor, because an application's subclass takes its own services through one ([why](../../internals/stability.md#a-class-an-application-extends-never-gains-a-constructor)), so `make()` builds the instance through `newInstance()`, sets the template with `template()` and then runs `configure()`, the order every other `make()` follows.
