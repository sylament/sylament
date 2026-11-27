<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Support\Twig\Template;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

use function Sylament\Support\template;

/**
 * A table of larder jars rendered through a content template listing the records, under a content footer counting
 * them and the columns beside a context value of its own.
 */
#[AsLiveComponent(name: 'Tables:ContentLarderJarTable', template: '@Fixtures/tables/table.html.twig')]
class ContentLarderJarTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'))
            ->columns([
                TextColumn::make('label'),
                TextColumn::make('seal'),
            ])
            ->defaultSort('label')
            ->content(template('@Fixtures/tables/content-cards.html.twig'))
            ->contentFooter(static fn (): Template => template('@Fixtures/tables/content-footer.html.twig', ['shelf' => 'the top shelf']));
    }
}
