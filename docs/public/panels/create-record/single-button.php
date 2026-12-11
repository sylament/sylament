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

final class SingleButtonPostResource extends Resource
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
            'index' => ListSingleButtonPosts::route('/'),
            'create' => CreateSingleButtonPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListSingleButtonPosts extends ListRecords
{
    protected static string $resource = SingleButtonPostResource::class;
}

#[AsLiveComponent]
final class CreateSingleButtonPost extends CreateRecord
{
    protected static string $resource = SingleButtonPostResource::class;

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),
        ];
    }
}

return SingleButtonPostResource::class;
