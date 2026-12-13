<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host whose template omits `<twig:SylamentActions:Modals />`: `confirm` needs a modal to run,
 * `quick` runs without one, each recording in the request's {@see HookLog} when it runs.
 */
#[AsLiveComponent(name: 'Actions:ModalsOmittingHost', template: '@Fixtures/actions/ModalsOmittingHost.html.twig')]
class ModalsOmittingHost implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    public function __construct(
        private readonly HookLog $hookLog,
    ) {}

    public function confirmAction(): Action
    {
        return Action::make('confirm')
            ->requiresConfirmation()
            ->action(function (): void {
                $this->hookLog->record('confirm');
            });
    }

    public function quickAction(): Action
    {
        return Action::make('quick')->action(function (): void {
            $this->hookLog->record('quick');
        });
    }
}
