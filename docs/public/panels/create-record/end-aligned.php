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
use Sylament\Support\Enums\Alignment;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class EndAlignedPostResource extends Resource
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
            'index' => ListEndAlignedPosts::route('/'),
            'create' => CreateEndAlignedPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListEndAlignedPosts extends ListRecords
{
    protected static string $resource = EndAlignedPostResource::class;
}

#[AsLiveComponent]
final class CreateEndAlignedPost extends CreateRecord
{
    protected static string $resource = EndAlignedPostResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;
}

return EndAlignedPostResource::class;
