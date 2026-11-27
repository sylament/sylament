<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Twig\Markup;

use function Sylament\Support\template;

/**
 * The host {@see ActionsRenderHooks} scopes its modal hooks to: `hooked` fills every slot they bracket, its content
 * footer a template, and `schemaless` has no schema.
 */
#[AsLiveComponent(name: 'Actions:RenderHooksHost', template: '@Fixtures/actions/RenderHooksHost.html.twig')]
class RenderHooksHost implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    public function schemas(): array
    {
        return [];
    }

    public function hookedAction(): Action
    {
        return Action::make('hooked')
            ->modalContent(new Markup('<p data-slot="content">Before the form</p>', 'UTF-8'))
            ->schema([
                TextInput::make('title'),
            ])
            ->modalContentFooter(template('@Fixtures/actions/render-hooks-footer.html.twig', ['note' => 'After the form']));
    }

    public function schemalessAction(): Action
    {
        return Action::make('schemaless')
            ->modalContent(new Markup('<p data-slot="content">Are you sure?</p>', 'UTF-8'));
    }
}
