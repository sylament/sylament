<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Support\Authorization\DenyResponse;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Renders the actions it is mounted with by name, as `AuthorizationHost` does, and denies every action that asks it
 * for a default answer with a `DenyResponse` keyed `closed`: `open` asks it and shows the denial in its tooltip,
 * `peek` asks it and shows nothing, and `openAnyway` answers `authorize(true)` itself.
 */
#[AsLiveComponent(name: 'Actions:ClosedDeskHost', template: '@Fixtures/actions/AuthorizationHost.html.twig')]
class ClosedDeskHost implements InteractsWithActions
{
    use DefaultActionTrait;
    use HasActions;

    public const string MESSAGE = 'The desk is closed.';

    /**
     * @var list<string>
     */
    #[LiveProp]
    public array $actionNames = [];

    public function openAction(): Action
    {
        return Action::make('open')->authorizationTooltip();
    }

    public function peekAction(): Action
    {
        return Action::make('peek');
    }

    public function openAnywayAction(): Action
    {
        return $this->openAction()->name('openAnyway')->authorize(true);
    }

    public function getDefaultActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        return DenyResponse::make('closed', self::MESSAGE);
    }
}
