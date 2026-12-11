<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class SavedBodyPostResource extends Resource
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
            'index' => ListSavedBodyPosts::route('/'),
            'edit' => EditSavedBodyPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListSavedBodyPosts extends ListRecords
{
    protected static string $resource = SavedBodyPostResource::class;
}

#[AsLiveComponent]
final class EditSavedBodyPost extends EditRecord
{
    protected static string $resource = SavedBodyPostResource::class;

    protected function getSavedNotification(): Notification
    {
        return Notification::make()
            ->success()
            ->title('Post updated')
            ->body('Readers see the new title at once.');
    }
}

return SavedBodyPostResource::class;
