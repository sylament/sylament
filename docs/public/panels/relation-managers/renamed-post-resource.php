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

final class RenamedPostResource extends Resource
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
            'index' => ListRenamedPosts::route('/'),
            'edit' => EditRenamedPost::route('/{record}/edit'),
            'tags' => ManageRenamedPostTags::route('/{record}/tags'),
        ];
    }
}

#[AsLiveComponent]
final class ListRenamedPosts extends ListRecords
{
    protected static string $resource = RenamedPostResource::class;
}

#[AsLiveComponent]
final class EditRenamedPost extends EditRecord
{
    protected static string $resource = RenamedPostResource::class;
}

#[AsLiveComponent]
final class ManageRenamedPostTags extends ManageRelatedRecords
{
    protected static string $resource = RenamedPostResource::class;

    protected static string $relationship = 'tags';

    protected static ?string $relationshipTitle = 'Topics';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return RenamedPostResource::class;
