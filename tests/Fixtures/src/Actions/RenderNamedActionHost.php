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
 * and two whose methods answer an action made under another name, `disguised` as a button
 * and `linked` as a link that never mounts; `confirmed` is a link asking for a confirmation
 * it can never show, and `modal` the same link with a modal of its own.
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

    public function linkedAction(): Action
    {
        return Action::make('go')->url('/somewhere');
    }

    public function confirmedAction(): Action
    {
        return Action::make('confirmed')->url('/somewhere')->requiresConfirmation();
    }

    public function modalAction(): Action
    {
        return Action::make('modal')->url('/somewhere')->requiresConfirmation()->modal();
    }
}
