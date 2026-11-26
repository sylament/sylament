<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\RenderHook;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\HasRenderHookScopes;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host that names its own class as its render-hook scope, holding a `RenderHook` scoped to `fixture-own-scope`
 * and a Tabs whose start and end positions render `SchemasRenderHooks`' tabs hooks.
 */
#[AsLiveComponent(name: 'Schemas:RenderHookScopesHost', template: '@Fixtures/schemas/RenderHookScopesHost.html.twig')]
class RenderHookScopesHost implements HasRenderHookScopes, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    public function schema(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make('fixture::schemas.render-hook', scopes: 'fixture-own-scope'),
            Tabs::make('Orders')
                ->startRenderHooks(['fixture::schemas.tabs.start'])
                ->endRenderHooks(['fixture::schemas.tabs.end'])
                ->tabs([Tab::make('Open')->components([Text::make('Awaiting dispatch')])]),
        ]);
    }

    public function getRenderHookScopes(): array
    {
        return [static::class];
    }
}
