<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use App\Sylament\Resources\Posts\Pages\CreatePost;
use App\Sylament\Resources\Posts\Pages\EditPost;
use App\Sylament\Resources\Posts\Pages\ListPosts;
use BackedEnum;
use Sylament\Actions\BulkActionGroup;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

final class PostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicons:rectangle-stack';

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->required(),
            TextInput::make('status')
                ->required(),
            DateTimePicker::make('publishedAt')
                ->required(),
            TextInput::make('views')
                ->numeric()
                ->required(),
            Toggle::make('featured')
                ->required(),
            TextInput::make('position')
                ->numeric()
                ->required(),
            Select::make('author')
                ->relationship('author', 'name'),
            Select::make('seo')
                ->relationship('seo', 'title'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('publishedAt')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('views')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('featured')
                    ->boolean(),
                TextColumn::make('position')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('author.name')
                    ->searchable(),
                TextColumn::make('seo.title')
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public function getRelations(): array
    {
        return [
            //
        ];
    }

    public function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}

return PostResource::class;
