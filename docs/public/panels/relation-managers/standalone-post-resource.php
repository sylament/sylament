<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class StandalonePostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListStandalonePosts::route('/'),
            'edit' => EditStandalonePost::route('/{record}/edit'),
            'tags' => ManageStandalonePostTags::route('/{record}/tags'),
        ];
    }
}

#[AsLiveComponent]
final class ListStandalonePosts extends ListRecords
{
    protected static string $resource = StandalonePostResource::class;
}

#[AsLiveComponent]
final class EditStandalonePost extends EditRecord
{
    protected static string $resource = StandalonePostResource::class;
}

#[AsLiveComponent]
final class ManageStandalonePostTags extends ManageRelatedRecords
{
    protected static string $resource = StandalonePostResource::class;

    protected static string $relationship = 'tags';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return StandalonePostResource::class;
