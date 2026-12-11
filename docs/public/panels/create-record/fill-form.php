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

final class PrefilledPostResource extends Resource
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
            'index' => ListPrefilledPosts::route('/'),
            'create' => CreatePrefilledPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListPrefilledPosts extends ListRecords
{
    protected static string $resource = PrefilledPostResource::class;
}

#[AsLiveComponent]
final class CreatePrefilledPost extends CreateRecord
{
    protected static string $resource = PrefilledPostResource::class;

    protected function fillForm(): void
    {
        $this->getSchema('form')->fill([
            'title' => 'Untitled post',
        ]);
    }
}

return PrefilledPostResource::class;
