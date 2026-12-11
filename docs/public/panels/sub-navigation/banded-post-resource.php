<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Pages\ManageRelatedRecords;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class BandedPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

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
            'index' => ListBandedPosts::route('/'),
            'edit' => EditBandedPost::route('/{record}/edit'),
            'tags' => ManageBandedPostTags::route('/{record}/tags'),
        ];
    }

    public function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            EditBandedPost::class,
            ManageBandedPostTags::class,
        ]);
    }
}

#[AsLiveComponent]
final class ListBandedPosts extends ListRecords
{
    protected static string $resource = BandedPostResource::class;
}

#[AsLiveComponent]
final class EditBandedPost extends EditRecord
{
    protected static string $resource = BandedPostResource::class;

    protected static ?string $navigationLabel = 'Details';
}

#[AsLiveComponent]
final class ManageBandedPostTags extends ManageRelatedRecords
{
    protected static string $resource = BandedPostResource::class;

    protected static string $relationship = 'tags';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return BandedPostResource::class;
