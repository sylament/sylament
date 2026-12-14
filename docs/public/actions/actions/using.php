<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\DeleteAction;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PostArchiveTable implements
    InteractsWithActions,
    InteractsWithSchemas,
    InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function schemas(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                $this->entityManager
                    ->createQueryBuilder()
                    ->select('record')
                    ->from(Post::class, 'record'),
            )
            ->columns([
                TextColumn::make('title'),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('Archive')
                    ->modalHeading('Archive the post?')
                    ->successNotificationTitle('Post archived')
                    ->using(function (Post $record): bool {
                        $record->setStatus('archived');
                        $this->entityManager->flush();

                        return true;
                    }),
            ]);
    }
}

return PostArchiveTable::class;
