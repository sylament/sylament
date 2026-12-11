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

final class HeadlinedPostResource extends Resource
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
            'index' => ListHeadlinedPosts::route('/'),
            'create' => CreateHeadlinedPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListHeadlinedPosts extends ListRecords
{
    protected static string $resource = HeadlinedPostResource::class;
}

#[AsLiveComponent]
final class CreateHeadlinedPost extends CreateRecord
{
    protected static string $resource = HeadlinedPostResource::class;

    protected static ?string $title = 'Write a post';
}

return HeadlinedPostResource::class;
