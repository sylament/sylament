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
use Symfony\UX\LiveComponent\Metadata\UrlMapping;

#[AsLiveComponent]
final class BookmarkablePostTable implements InteractsWithTable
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
                TextColumn::make('title')
                    ->sortable()
                    ->searchable(),
            ]);
    }

    protected function getTableUrlMapping(string $prop): ?UrlMapping
    {
        return match ($prop) {
            'page' => new UrlMapping(as: 'page'),
            'sort' => new UrlMapping(as: 'sort'),
            'search' => new UrlMapping(as: 'q'),
            default => null,
        };
    }
}

return BookmarkablePostTable::class;
