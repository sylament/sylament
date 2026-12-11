<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use App\Entity\PostSection;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class ListedPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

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
            'index' => ListListedPosts::route('/'),
            'sections' => ManageListedPostSections::route('/{record}/sections'),
        ];
    }
}

#[AsLiveComponent]
final class ListListedPosts extends ListRecords
{
    protected static string $resource = ListedPostResource::class;
}

#[AsLiveComponent]
final class ManageListedPostSections extends ManageRelatedRecords
{
    protected static string $resource = ListedPostResource::class;

    protected static string $relationship = 'sections';

    protected static ?string $relatedResource = ListedPostSectionResource::class;
}

final class ListedPostSectionResource extends Resource
{
    protected static ?string $recordClass = PostSection::class;

    protected static ?string $parentResource = ListedPostResource::class;

    protected static ?string $recordTitleAttribute = 'heading';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('heading'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('heading'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public function getPages(): array
    {
        return [
            'edit' => EditListedPostSection::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class EditListedPostSection extends EditRecord
{
    protected static string $resource = ListedPostSectionResource::class;
}

return ListedPostResource::class;
