<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBinNote;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Product;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A larder table whose closures take the record behind each value and nothing else: its supplier linked by its key, a
 * badge per jar colored by the jar's seal, and a line per note of its bins, each linked by the note's key.
 */
#[AsLiveComponent(name: 'Tables:RelatedLarderTable', template: '@Fixtures/tables/table.html.twig')]
class RelatedLarderTable implements InteractsWithTable
{
    use DefaultActionTrait;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('larder')->from(Larder::class, 'larder'))
            ->columns([
                TextColumn::make('supplier.name')
                    ->url(fn(Product $relatedRecord): string => "/suppliers/{$relatedRecord->id}"),
                TextColumn::make('jars.label')
                    ->badge()
                    ->color(fn(LarderJar $relatedRecord): string => $relatedRecord->seal === JarSeal::Wax ? 'success' : 'danger'),
                TextColumn::make('bins.notes.text')
                    ->listWithLineBreaks()
                    ->url(fn(LarderBinNote $relatedRecord): string => "/notes/{$relatedRecord->id}"),
            ])
            ->defaultSort('name');
    }
}
