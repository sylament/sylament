<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * A custom page only `ROLE_ADMIN` may open, with a note the client writes, whose `onUpdated` hook it logs.
 */
#[AsLiveComponent]
final class GatedNotesPage extends Page
{
    #[LiveProp(writable: true, onUpdated: 'updatedNote')]
    public string $note = '';

    protected static ?string $slug = 'gated-notes';

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly HookLog $hookLog,
    ) {}

    public function canAccess(): bool
    {
        return $this->authorizationChecker->isGranted('ROLE_ADMIN');
    }

    public function updatedNote(): void
    {
        $this->hookLog->record('updatedNote');
    }
}
