<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\AvatarProviders\UiAvatarsProvider;
use Symfony\Component\HttpKernel\Attribute\AsController;

/**
 * Hands a test the account services the bundle wires, which the compiler would otherwise inline into their one user:
 * a controller is a public service.
 */
#[AsController]
final readonly class CurrentUserProbe
{
    public function __construct(
        public CurrentUser $currentUser,
        public UiAvatarsProvider $avatarProvider,
    ) {}
}
