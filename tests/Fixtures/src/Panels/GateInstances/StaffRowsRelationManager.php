<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A garden's rows only `ROLE_ADMIN` may see, its gate asking the checker its own constructor receives.
 */
#[AsLiveComponent]
final class StaffRowsRelationManager extends RelationManager
{
    protected static string $relationship = 'rows';

    protected static ?string $title = 'Staff rows';

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    public function canViewForRecord(object $ownerRecord, string $pageClass): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_ADMIN');
    }
}
