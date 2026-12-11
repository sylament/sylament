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

final class DefaultTabPostResource extends Resource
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
            'index' => ListDefaultTabPosts::route('/'),
        ];
    }
}

#[AsLiveComponent]
final class ListDefaultTabPosts extends ListRecords
{
    protected static string $resource = DefaultTabPostResource::class;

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
        ];
    }

    public function getDefaultActiveTab(): string
    {
        return 'published';
    }
}

return DefaultTabPostResource::class;
