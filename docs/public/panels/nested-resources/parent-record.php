<?php

declare(strict_types=1);

namespace App\Sylament\Resources\PostSections;

use App\Entity\Post;
use App\Entity\PostSection;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class StatusPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListStatusPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListStatusPosts extends ListRecords
{
    protected static string $resource = StatusPostResource::class;
}

final class StatusPostSectionResource extends Resource
{
    protected static ?string $recordClass = PostSection::class;

    protected static ?string $parentResource = StatusPostResource::class;

    protected static ?string $recordTitleAttribute = 'heading';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('heading'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'edit' => EditStatusPostSection::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class EditStatusPostSection extends EditRecord
{
    protected static string $resource = StatusPostSectionResource::class;

    public function getSubheading(): ?string
    {
        $post = $this->getParentRecord();

        return $post instanceof Post
            ? sprintf(
                '%s is %s.',
                $this->getParentRecordTitle(),
                $post->getStatus(),
            )
            : null;
    }
}

return StatusPostSectionResource::class;
