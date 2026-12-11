<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Feed\ReleaseFeed;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class ReleaseSearchTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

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
            ]);
    }
}

return ReleaseSearchTable::class;
