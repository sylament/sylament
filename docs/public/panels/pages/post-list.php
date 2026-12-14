<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Panels\Pages\Page;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
class PostList extends Page implements InteractsWithTable
{
    use HasTable;

    protected string $template = 'sylament/pages/post-list.html.twig';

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
            ]);
    }
}

return PostList::class;
