<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Author;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Schemas\State\Relationship;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class AuthorPostsTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    #[LiveProp]
    public int $authorId = 0;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->relationship(fn(): Relationship => new Relationship(
                owner: $this->getAuthor(),
                name: 'posts',
            ))
            ->columns([
                TextColumn::make('title'),
                TextColumn::make('status'),
            ]);
    }

    private function getAuthor(): Author
    {
        return $this->entityManager->find(Author::class, $this->authorId)
            ?? throw new NotFoundHttpException();
    }
}

return AuthorPostsTable::class;
