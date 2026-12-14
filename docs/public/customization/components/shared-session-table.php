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
class SharedSessionPostsTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function getTableSessionKey(
        string $key,
        bool $isTenantScoped = false,
    ): string {
        return 'app.posts_table.' . $key;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                $this->entityManager
                    ->createQueryBuilder()
                    ->select('post')
                    ->from(Post::class, 'post'),
            )
            ->columns([
                TextColumn::make('title')
                    ->sortable(),
            ])
            ->persistSortInSession();
    }
}

return SharedSessionPostsTable::class;
