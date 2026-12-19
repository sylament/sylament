<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use BackedEnum;
use Sylament\Panels\Pages\Page;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page only `ROLE_ADMIN` may open, its gate asking the checker its own constructor receives.
 */
#[AsLiveComponent]
final class StaffRoomPage extends Page
{
    protected static ?string $navigationLabel = 'Staff room';

    protected static string|BackedEnum|null $navigationIcon = 'support:star';

    protected static ?int $navigationSort = 2;

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    public function canAccess(): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_ADMIN');
    }
}
