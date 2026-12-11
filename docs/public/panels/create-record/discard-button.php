<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class DiscardButtonPostResource extends Resource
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
            'index' => ListDiscardButtonPosts::route('/'),
            'create' => CreateDiscardButtonPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListDiscardButtonPosts extends ListRecords
{
    protected static string $resource = DiscardButtonPostResource::class;
}

#[AsLiveComponent]
final class CreateDiscardButtonPost extends CreateRecord
{
    protected static string $resource = DiscardButtonPostResource::class;

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Discard');
    }
}

return DiscardButtonPostResource::class;
