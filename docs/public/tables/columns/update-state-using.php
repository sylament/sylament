<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Exceptions\RecordWriteException;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class RenamePostTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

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
                TextInputColumn::make('title')
                    ->updateStateUsing(function (
                        Post $record,
                        string $state,
                    ): void {
                        $posts = $this->entityManager
                            ->getRepository(Post::class);

                        if ($posts->count(['title' => $state]) > 0) {
                            throw new RecordWriteException(
                                'The title is taken.',
                                invalidMessage: 'Another post has this title.',
                            );
                        }

                        $record->setTitle($state);
                        $this->entityManager->flush();
                    }),
            ]);
    }
}

return RenamePostTable::class;
