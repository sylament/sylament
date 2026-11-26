<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Product;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A product table whose row group labels its trigger with the names its closure is handed:
 * whether `$table` is the table it sits in, and `$mountedActions`, the `open` action it holds
 * once that is mounted.
 */
#[AsLiveComponent(name: 'Tables:InjectedGroupTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class InjectedGroupTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->entityManager->createQueryBuilder()->select('product')->from(Product::class, 'product'))
            ->columns([
                TextColumn::make('name'),
            ])
            ->defaultSort('name')
            ->recordActions([
                ActionGroup::make([
                    Action::make('open')->requiresConfirmation(),
                ])
                    ->button()
                    ->label(fn (?Table $table, array $mountedActions): string => sprintf(
                        'Group of %s, mounted %s',
                        $table === $this->getTable() ? 'its table' : 'another table',
                        implode(',', array_map(static fn (mixed $mounted): string => $mounted instanceof Action ? $mounted->getName() : get_debug_type($mounted), $mountedActions)) ?: 'none',
                    )),
            ]);
    }
}
