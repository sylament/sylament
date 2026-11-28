<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListPanelNamingArticles;

/**
 * An article resource whose table heads itself `Listed in <the id of the panel it answers for>`; the greeting plugin
 * registers it.
 */
final class PanelNamingArticleResource extends Resource
{
    protected static ?string $recordClass = Article::class;

    public function table(Table $table): Table
    {
        return $table
            ->heading("Listed in {$this->getPanel()->getId()}")
            ->columns([TextColumn::make('title')]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListPanelNamingArticles::route('/'),
        ];
    }
}
