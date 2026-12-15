<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Answers on the localized live route, so its render shows the locale the request
 * carried, and redirects to `/` from its `leave` action.
 */
#[AsLiveComponent(name: 'Actions:LocalizedHost', template: '@Fixtures/actions/LocalizedHost.html.twig', route: 'sylament_tests_actions_localized_live')]
class LocalizedHost
{
    use DefaultActionTrait;

    #[LiveAction]
    public function leave(): RedirectResponse
    {
        return new RedirectResponse('/');
    }
}
