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

final class LockedPostResource extends Resource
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
            'index' => ListLockedPosts::route('/'),
            'edit' => EditLockedPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListLockedPosts extends ListRecords
{
    protected static string $resource = LockedPostResource::class;
}

#[AsLiveComponent]
final class EditLockedPost extends EditRecord
{
    protected static string $resource = LockedPostResource::class;

    protected function beforeSave(): void
    {
        /** @var Post $post */
        $post = $this->getRecord();

        if ($post->getStatus() === 'published') {
            Notification::make()
                ->warning()
                ->title('A published post cannot be edited')
                ->send();

            $this->halt();
        }
    }
}

return LockedPostResource::class;
