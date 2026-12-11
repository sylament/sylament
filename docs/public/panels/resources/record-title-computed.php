<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class ComputedTitlePostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function getRecordTitle(?object $record): string
    {
        if (! $record instanceof Post) {
            return $this->getRecordLabel();
        }

        return sprintf('%s (%s)', $record->getTitle(), $record->getStatus());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListComputedTitlePosts::route('/'),
            'edit' => EditComputedTitlePost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListComputedTitlePosts extends ListRecords
{
    protected static string $resource = ComputedTitlePostResource::class;
}

#[AsLiveComponent]
final class EditComputedTitlePost extends EditRecord
{
    protected static string $resource = ComputedTitlePostResource::class;
}

return ComputedTitlePostResource::class;
