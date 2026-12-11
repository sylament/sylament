<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Authors;

use App\Entity\Author;
use Doctrine\ORM\QueryBuilder;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\Pages\EditRecord;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

final class ManagerPropsAuthorResource extends Resource
{
    protected static ?string $recordClass = Author::class;

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name'),
            ]);
    }

    public function getRelations(): array
    {
        return [
            'posts' => ManagerPropsPostsRelationManager::make([
                'minViews' => 2000,
            ]),
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListManagerPropsAuthors::route('/'),
            'edit' => EditManagerPropsAuthor::route('/{record}/edit'),
        ];
    }
}

#[AsLiveComponent]
final class ListManagerPropsAuthors extends ListRecords
{
    protected static string $resource = ManagerPropsAuthorResource::class;
}

#[AsLiveComponent]
final class EditManagerPropsAuthor extends EditRecord
{
    protected static string $resource = ManagerPropsAuthorResource::class;
}

#[AsLiveComponent]
final class ManagerPropsPostsRelationManager extends RelationManager
{
    protected static string $relationship = 'posts';

    #[LiveProp]
    public int $minViews = 0;

    public static function getDefaultProperties(): array
    {
        return [
            'minViews' => 1500,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.views >= :minViews')
                    ->setParameter('minViews', $this->minViews),
            )
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('views'),
            ]);
    }
}

return ManagerPropsAuthorResource::class;
