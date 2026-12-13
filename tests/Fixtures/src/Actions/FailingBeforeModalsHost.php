<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use RuntimeException;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A host whose template has `<twig:SylamentActions:Modals />`, but fails its render before the
 * tag once `confirm` is mounted.
 */
#[AsLiveComponent(name: 'Actions:FailingBeforeModalsHost', template: '@Fixtures/actions/FailingBeforeModalsHost.html.twig')]
class FailingBeforeModalsHost implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    public function confirmAction(): Action
    {
        return Action::make('confirm')->requiresConfirmation();
    }

    public function failWhenConfirming(): void
    {
        if ($this->getMountedActions() !== []) {
            throw new RuntimeException('the real render error');
        }
    }
}
