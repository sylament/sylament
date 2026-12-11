<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PostTable implements InteractsWithTable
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
                TextColumn::make('title'),
                TextColumn::make('status'),
            ]);
    }
}

return PostTable::class;
