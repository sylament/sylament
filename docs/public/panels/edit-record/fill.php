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

final class RefilledPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                TextInput::make('status'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListRefilledPosts::route('/'),
            'edit' => EditRefilledPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListRefilledPosts extends ListRecords
{
    protected static string $resource = RefilledPostResource::class;
}

#[AsLiveComponent]
final class EditRefilledPost extends EditRecord
{
    protected static string $resource = RefilledPostResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($data['status'] === 'published') {
            $data['status'] = 'in_review';
        }

        return $data;
    }
}

return RefilledPostResource::class;
