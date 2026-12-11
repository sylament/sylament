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

final class RevisingPostResource extends Resource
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
            'index' => ListRevisingPosts::route('/'),
            'edit' => EditRevisingPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListRevisingPosts extends ListRecords
{
    protected static string $resource = RevisingPostResource::class;
}

#[AsLiveComponent]
final class EditRevisingPost extends EditRecord
{
    protected static string $resource = RevisingPostResource::class;

    public function getTitle(): string
    {
        return sprintf('Revising %s', $this->getRecordTitle());
    }
}

return RevisingPostResource::class;
