<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\Pages;

use App\Sylament\Resources\Posts\PostResource;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class ManageUrlPostTags extends ManageRelatedRecords
{
    protected static string $resource = PostResource::class;

    protected static string $relationship = 'tags';

    public function getTableQueryStringIdentifier(): string
    {
        return 'topics';
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return ManageUrlPostTags::class;
