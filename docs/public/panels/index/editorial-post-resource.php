<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\AttachAction;
use Sylament\Actions\DetachAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class EditorialPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                Select::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'in_review' => 'In review',
                        'published' => 'Published',
                    ]),
                DateTimePicker::make('publishedAt'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('publishedAt')
                    ->dateTime(),
            ]);
    }

    public function getRelations(): array
    {
        return [
            'tags' => EditorialTagsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListEditorialPosts::route('/'),
            'create' => CreateEditorialPost::route('/create'),
            'edit' => EditEditorialPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListEditorialPosts extends ListRecords
{
    protected static string $resource = EditorialPostResource::class;
}

#[AsLiveComponent]
final class CreateEditorialPost extends CreateRecord
{
    protected static string $resource = EditorialPostResource::class;
}

#[AsLiveComponent]
final class EditEditorialPost extends EditRecord
{
    protected static string $resource = EditorialPostResource::class;
}

#[AsLiveComponent]
final class EditorialTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name'),
            ])
            ->headerActions([
                AttachAction::make(),
            ])
            ->recordActions([
                DetachAction::make(),
            ]);
    }
}

return EditorialPostResource::class;
