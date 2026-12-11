<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class NarrowedFormPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                TextInput::make('status'),
                TextInput::make('views'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListNarrowedFormPosts::route('/'),
            'edit' => EditNarrowedFormPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListNarrowedFormPosts extends ListRecords
{
    protected static string $resource = NarrowedFormPostResource::class;
}

#[AsLiveComponent]
final class EditNarrowedFormPost extends EditRecord
{
    protected static string $resource = NarrowedFormPostResource::class;

    public function form(Schema $schema): Schema
    {
        return parent::form($schema)
            ->components([
                TextInput::make('title'),
                TextInput::make('status'),
            ]);
    }
}

return NarrowedFormPostResource::class;
