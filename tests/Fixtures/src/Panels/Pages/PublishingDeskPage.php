<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Entity\Article;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use UnitEnum;

/**
 * A page in the desk group whose header writes a draft the shell's badges count and refreshes the shell for it: one
 * action emits both refresh events from its closure, and the other dispatches the sidebar's from the browser.
 */
#[AsLiveComponent]
final class PublishingDeskPage extends Page
{
    protected static ?string $slug = 'publishing-desk';

    protected static ?string $navigationLabel = 'Publishing desk';

    protected static string|UnitEnum|null $navigationGroup = 'Desk';

    public function __construct(
        private readonly ManagerRegistry $managerRegistry,
    ) {
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('draft')->action(function (): void {
                $manager = $this->managerRegistry->getManagerForClass(Article::class) ?? throw new LogicException('No manager maps articles.');
                $manager->persist(new Article('Draft'));
                $manager->flush();

                $this->emit('refresh-sidebar');
                $this->emit('refresh-topbar');
            }),
            Action::make('recount')->dispatch('refresh-sidebar'),
        ];
    }
}
