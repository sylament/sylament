<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListArticles;

/**
 * An article resource whose record band lists its edit page and its gated notes page, and whose review page names
 * another record in its band parameters; the index is the article list's own, since only its URL is read.
 */
final class NotebookResource extends Resource
{
    protected static ?string $recordClass = Article::class;

    protected static ?string $slug = 'notebooks';

    protected static bool $shouldRegisterNavigation = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title'),
        ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'edit' => EditNotebook::route('/{record}/edit'),
            'notes' => NotebookNotesPage::route('/{record}/notes'),
            'review' => ReviewNotebook::route('/{record}/review'),
        ];
    }

    public function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([EditNotebook::class, NotebookNotesPage::class]);
    }
}
