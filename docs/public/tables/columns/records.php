<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Feed\ReleaseFeed;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Concerns\HasTabs;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Releases extends Page implements InteractsWithTable
{
    use HasTable;
    use HasTabs;

    protected string $template = '@SylamentPanels/partials/Page/table.html.twig';

    public function __construct(
        private readonly ReleaseFeed $releases,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->records(fn(
                ?string $search,
                ?string $sortColumn,
                ?string $sortDirection,
            ): array => $this->releases->fetch(
                $search,
                $sortColumn,
                $sortDirection,
            ))
            ->columns([
                TextColumn::make('version')
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('releasedAt')
                    ->date()
                    ->sortable(),
            ]);
    }
}

return Releases::class;
