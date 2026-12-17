<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Prints the signed-in user's identifier, or `nobody`, and whether it is granted `ROLE_ADMIN`; its
 * `ping` action only sends a live request.
 */
#[AsLiveComponent(name: 'Actions:SignedInHost', template: '@Fixtures/actions/SignedInHost.html.twig')]
class SignedInHost
{
    use DefaultActionTrait;

    #[LiveAction]
    public function ping(): void {}
}
