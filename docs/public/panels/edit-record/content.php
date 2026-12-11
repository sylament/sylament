<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class NotedPostResource extends Resource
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
            'index' => ListNotedPosts::route('/'),
            'edit' => EditNotedPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListNotedPosts extends ListRecords
{
    protected static string $resource = NotedPostResource::class;
}

#[AsLiveComponent]
final class EditNotedPost extends EditRecord
{
    protected static string $resource = NotedPostResource::class;

    public function content(Schema $schema): Schema
    {
        /** @var Post $post */
        $post = $this->getRecord();

        return $schema
            ->components([
                Section::make('Publication')
                    ->components([
                        Text::make(sprintf(
                            'Published on %s.',
                            $post->getPublishedAt()->format('F j, Y'),
                        )),
                    ]),
                $this->getRelationManagersContentComponent(),
            ]);
    }
}

return NotedPostResource::class;
