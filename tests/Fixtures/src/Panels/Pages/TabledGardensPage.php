<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Concerns\HasTabs;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Garden;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A custom page, neither a list nor a related-records page, that points its template at the table variant as a tabs
 * host and a table host listing gardens.
 */
#[AsLiveComponent]
final class TabledGardensPage extends Page implements InteractsWithTable
{
    use HasTable;
    use HasTabs;

    protected string $template = '@SylamentPanels/partials/Page/table.html.twig';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('garden')->from(Garden::class, 'garden'))
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}
