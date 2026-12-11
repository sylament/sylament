<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Directory\StaffDirectory;
use App\Entity\Author;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class AuthorEditorsTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly StaffDirectory $staff,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query(
                $this->entityManager
                    ->createQueryBuilder()
                    ->select('record')
                    ->from(Author::class, 'record'),
            )
            ->columns([
                TextColumn::make('name'),
                SelectColumn::make('editor')
                    ->options(fn(): array => $this->staff->all())
                    ->rememberOptions(),
            ]);
    }
}

return AuthorEditorsTable::class;
