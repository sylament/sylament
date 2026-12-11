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

final class SaveOnlyPostResource extends Resource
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
            'index' => ListSaveOnlyPosts::route('/'),
            'edit' => EditSaveOnlyPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListSaveOnlyPosts extends ListRecords
{
    protected static string $resource = SaveOnlyPostResource::class;
}

#[AsLiveComponent]
final class EditSaveOnlyPost extends EditRecord
{
    protected static string $resource = SaveOnlyPostResource::class;

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
        ];
    }
}

return SaveOnlyPostResource::class;
