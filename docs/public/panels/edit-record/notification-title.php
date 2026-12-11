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

final class UpdatedNoticePostResource extends Resource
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
            'index' => ListUpdatedNoticePosts::route('/'),
            'edit' => EditUpdatedNoticePost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListUpdatedNoticePosts extends ListRecords
{
    protected static string $resource = UpdatedNoticePostResource::class;
}

#[AsLiveComponent]
final class EditUpdatedNoticePost extends EditRecord
{
    protected static string $resource = UpdatedNoticePostResource::class;

    protected function getSavedNotificationTitle(): string
    {
        return 'Post updated';
    }
}

return UpdatedNoticePostResource::class;
