<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class BlankPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                DateTimePicker::make('publishedAt'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListBlankPosts::route('/'),
            'create' => CreateBlankPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListBlankPosts extends ListRecords
{
    protected static string $resource = BlankPostResource::class;
}

#[AsLiveComponent]
final class CreateBlankPost extends CreateRecord
{
    protected static string $resource = BlankPostResource::class;
}

return BlankPostResource::class;
