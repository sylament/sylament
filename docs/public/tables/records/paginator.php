<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Feed\ReleaseFeed;
use Sylament\Support\Pagination\Paginator;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class ReleasePageTable implements InteractsWithTable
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
                int $page,
                int|string|null $recordsPerPage,
            ): Paginator => new Paginator(
                records: $this->releases->slice(
                    $search,
                    $page,
                    $recordsPerPage,
                ),
                totalRecordCount: $this->releases->count($search),
                page: $page,
                recordsPerPage: $recordsPerPage ?? 'all',
            ))
            ->columns([
                TextColumn::make('version'),
                TextColumn::make('name')
                    ->searchable(),
            ]);
    }
}

return ReleasePageTable::class;
