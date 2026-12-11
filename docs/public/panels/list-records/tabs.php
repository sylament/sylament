<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Doctrine\ORM\QueryBuilder;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class TabbedPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('status'),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListTabbedPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListTabbedPosts extends ListRecords
{
    protected static string $resource = TabbedPostResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(),
            'published' => Tab::make()
                ->modifyQueryUsing(
                    fn(QueryBuilder $query): QueryBuilder => $query
                        ->andWhere('record.status = :status')
                        ->setParameter('status', 'published'),
                ),
            'in_review' => Tab::make()
                ->modifyQueryUsing(
                    fn(QueryBuilder $query): QueryBuilder => $query
                        ->andWhere('record.status = :status')
                        ->setParameter('status', 'in_review'),
                ),
        ];
    }
}

return TabbedPostResource::class;
