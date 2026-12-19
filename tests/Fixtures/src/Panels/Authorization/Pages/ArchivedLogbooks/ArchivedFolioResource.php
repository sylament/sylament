<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ArchivedLogbooks;

use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Folios whose resource opens to `ROLE_ARCHIVIST` alone through its own `canAccess()`, in place of `viewAny` on the folio
 * class, which the folio voter grants to `ROLE_EDITOR`.
 */
final class ArchivedFolioResource extends TitledResource
{
    protected static ?string $recordClass = Folio::class;

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    public function canAccess(): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_ARCHIVIST');
    }
}
