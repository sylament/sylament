<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\CreateAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class ManagerFormPostResource extends Resource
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

    public function getRelations(): array
    {
        return [
            'tags' => ManagerFormTagsRelationManager::class,
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListManagerFormPosts::route('/'),
            'edit' => EditManagerFormPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListManagerFormPosts extends ListRecords
{
    protected static string $resource = ManagerFormPostResource::class;
}

#[AsLiveComponent]
final class EditManagerFormPost extends EditRecord
{
    protected static string $resource = ManagerFormPostResource::class;
}

#[AsLiveComponent]
final class ManagerFormTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
                TextInput::make('description'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}

return ManagerFormPostResource::class;
