<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\CreateRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class LabeledPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordLabel = 'article';

    protected static ?string $pluralRecordLabel = 'articles';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                DateTimePicker::make('publishedAt'),
            ]);
    }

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
            'index' => ListLabeledPosts::route('/'),
            'create' => CreateLabeledPost::route('/create'),
        ];
    }
}

#[AsLiveComponent]
final class ListLabeledPosts extends ListRecords
{
    protected static string $resource = LabeledPostResource::class;

    public function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

#[AsLiveComponent]
final class CreateLabeledPost extends CreateRecord
{
    protected static string $resource = LabeledPostResource::class;
}

return LabeledPostResource::class;
