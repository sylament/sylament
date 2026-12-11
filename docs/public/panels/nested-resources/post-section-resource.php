<?php

declare(strict_types=1);

namespace App\Sylament\Resources\PostSections;

use App\Entity\PostSection;
use App\Sylament\Resources\Posts\PostResource;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class PostSectionResource extends Resource
{
    protected static ?string $recordClass = PostSection::class;

    protected static ?string $parentResource = PostResource::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('heading'),
                Textarea::make('body'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'create' => CreatePostSection::route('/create'),
            'edit' => EditPostSection::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class CreatePostSection extends CreateRecord
{
    protected static string $resource = PostSectionResource::class;
}

#[AsLiveComponent]
final class EditPostSection extends EditRecord
{
    protected static string $resource = PostSectionResource::class;
}

return PostSectionResource::class;
