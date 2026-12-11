<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use DateTimeImmutable;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class DatedPostResource extends Resource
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
            'index' => ListDatedPosts::route('/'),
            'create' => CreateDatedPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListDatedPosts extends ListRecords
{
    protected static string $resource = DatedPostResource::class;
}

#[AsLiveComponent]
final class CreateDatedPost extends CreateRecord
{
    protected static string $resource = DatedPostResource::class;

    protected function makeRecord(array $data): Post
    {
        $post = new Post();
        $post->setPublishedAt(new DateTimeImmutable());

        return $post;
    }
}

return DatedPostResource::class;
