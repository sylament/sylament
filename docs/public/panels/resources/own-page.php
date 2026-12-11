<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class CustomPagePostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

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
            'index' => ListCustomPagePosts::route('/'),
            'edit' => EditCustomPagePost::route('/{record}/edit'),
            'statistics' => PostStatistics::route('/{record}/statistics'),
        ];
    }
}

#[AsLiveComponent]
final class ListCustomPagePosts extends ListRecords
{
    protected static string $resource = CustomPagePostResource::class;
}

#[AsLiveComponent]
final class EditCustomPagePost extends EditRecord
{
    protected static string $resource = CustomPagePostResource::class;
}

#[AsLiveComponent]
final class PostStatistics extends Page
{
    use InteractsWithRecord;

    protected static string $resource = CustomPagePostResource::class;

    /**
     * @param array<string, string> $parentRecords
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }

    public function getTitle(): string
    {
        return 'Statistics for ' . $this->getRecordTitle();
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->url($this->getResourceUrl('edit')),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $post = $this->getRecord();
        assert($post instanceof Post);

        return $schema
            ->components([
                Text::make(number_format($post->getViews()) . ' views'),
            ]);
    }
}

return CustomPagePostResource::class;
