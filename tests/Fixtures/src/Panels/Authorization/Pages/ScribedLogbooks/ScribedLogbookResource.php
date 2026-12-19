<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\ScribedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Logbooks, which the logbook voter lets only their owner update, with a list page, a create page and an edit page.
 * No voter answers `viewAny` or `create` on a logbook, so the resource's `canCreate()` override alone refuses `create`,
 * to everyone without `ROLE_SCRIBE`.
 */
final class ScribedLogbookResource extends TitledResource
{
    protected static ?string $recordClass = Logbook::class;

    protected static ?string $slug = 'scribed-logbooks';

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    public function canCreate(): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_SCRIBE');
    }

    public function getPages(): array
    {
        return [
            'index' => ListLogbooks::route('/'),
            'create' => CreateLogbook::route('/create'),
            'edit' => EditLogbook::route('/{record}/edit'),
        ];
    }
}
