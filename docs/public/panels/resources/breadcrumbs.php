<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class CrumbLabelPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $breadcrumb = 'Blog posts';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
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
            'index' => ListCrumbLabelPosts::route('/'),
            'edit' => EditCrumbLabelPost::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListCrumbLabelPosts extends ListRecords
{
    protected static string $resource = CrumbLabelPostResource::class;
}

#[AsLiveComponent]
final class EditCrumbLabelPost extends EditRecord
{
    protected static string $resource = CrumbLabelPostResource::class;

    protected static ?string $breadcrumb = 'Revise';
}

return CrumbLabelPostResource::class;
