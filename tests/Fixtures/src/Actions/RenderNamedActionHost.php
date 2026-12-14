<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Renders the action of the name it is mounted with through `sy_render_action()`: `delete`,
 * and three whose methods answer an action made under another name, `disguised` as a button,
 * `linked` as a link that never mounts, and `shadowed` as a button made as `delete`, which the host
 * answers under its own name.
 */
#[AsLiveComponent(name: 'Actions:RenderNamedActionHost', template: '@Fixtures/actions/RenderNamedActionHost.html.twig')]
class RenderNamedActionHost implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    #[LiveProp]
    public string $actionName = 'delete';

    public function deleteAction(): Action
    {
        return Action::make('delete');
    }

    public function disguisedAction(): Action
    {
        return Action::make('remove')->action(static function (): void {});
    }

    public function shadowedAction(): Action
    {
        return Action::make('delete')->action(static function (): void {});
    }

    public function linkedAction(): Action
    {
        return Action::make('go')->url('/somewhere');
    }
}
