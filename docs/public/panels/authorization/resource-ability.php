<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Panels\Resources\Pages\ListRecords;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

final class UnpublishActionPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title'),
            ])
            ->recordActions([
                Action::make('unpublish')
                    ->authorize(fn(Post $record): bool => $this->canEdit($record))
                    ->action(fn(Post $record) => $this->unpublish($record)),
            ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListUnpublishActionPosts::route('/'),
        ];
    }

    private function unpublish(Post $post): void
    {
        $post->setStatus('draft');

        $this->entityManager->flush();
    }
}

#[AsLiveComponent]
final class ListUnpublishActionPosts extends ListRecords
{
    protected static string $resource = UnpublishActionPostResource::class;
}

return UnpublishActionPostResource::class;
