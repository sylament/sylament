<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables\Authorization;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sylament\Actions\Action;
use Sylament\Actions\BulkAction;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A product table whose bulk actions authorize their records one by one: `delete` asks the voters `delete` about each
 * product ({@see DeleteVoter}); `grouped` denies a product named "Old …" under one key, one named "Locked …" under
 * another, one named "Silent …" under a third whose message answers nothing, and the "Heirloom" with a plain `false`;
 * `byHost` takes the host's resolver, which refuses the "Heirloom", while `unresolved` has none to take; `byKey` reads
 * keys alone; `undecided` answers a number; and `queried` reads the selection as a query beside its records. Each but
 * `delete` records in the `HookLog` the products it was handed. With `arrayRows` set, the table lists one array row,
 * keyed `lamp`, in place of the products.
 */
#[AsLiveComponent(name: 'Tables:IndividuallyAuthorizingProductTable', template: '@Fixtures/tables/table-with-modals.html.twig')]
class IndividuallyAuthorizingProductTable implements InteractsWithActions, InteractsWithTable
{
    use DefaultActionTrait;
    use HasActions;
    use HasTable;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HookLog $hookLog,
    ) {}

    #[LiveProp]
    public bool $arrayRows = false;

    public function table(Table $table): Table
    {
        $table = $this->arrayRows
            ? $table->records(static fn(): array => [['__key' => 'lamp', 'name' => 'Lamp']])
            : $table->query($this->entityManager->createQueryBuilder()->select('product')->from(Product::class, 'product'))->defaultSort('name');

        return $table
            ->columns([
                TextColumn::make('name'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                $this->handed('grouped')
                    ->authorizeIndividualRecords(static fn(Product $record): bool|DenyResponse => match (true) {
                        str_starts_with($record->name, 'Old ') => DenyResponse::make('old', static fn(int $count, int $total): string => "{$count} of {$total} are too old"),
                        str_starts_with($record->name, 'Locked ') => DenyResponse::make('locked', 'One is locked'),
                        str_starts_with($record->name, 'Silent ') => DenyResponse::make('silent', static fn(): ?string => null),
                        $record->name === 'Heirloom' => false,
                        default => true,
                    })
                    ->missingBulkAuthorizationFailureNotificationMessage(static fn(int $count): string => "{$count} refused without a reason")
                    ->failureNotificationTitle(static fn(int $successCount, int $totalCount): string => "{$successCount} of {$totalCount} done"),
                $this->handed('byHost')->authorizeIndividualRecords(),
                $this->handed('unresolved')->authorizeIndividualRecords(),
                $this->handed('byKey')->fetchSelectedRecords(false)->authorizeIndividualRecords('delete'),
                $this->handed('undecided')->authorizeIndividualRecords(static fn(): int => 1),
                BulkAction::make('queried')
                    ->authorizeIndividualRecords('delete')
                    ->action(function (array $records, QueryBuilder $recordsQuery): void {
                        $this->hookLog->record(sprintf('queried was handed %s and its query reads %s', self::names($records), self::names($recordsQuery->getQuery()->getResult())));
                    }),
            ]);
    }

    public function getDefaultActionIndividualRecordAuthorizationResponseResolver(Action $action): ?Closure
    {
        return ($action->getName() === 'byHost')
            ? static fn(Product $product): bool => $product->name !== 'Heirloom'
            : null;
    }

    private function handed(string $name): BulkAction
    {
        return BulkAction::make($name)->action(function (array $records) use ($name): void {
            $this->hookLog->record("{$name} was handed " . self::names($records));
        });
    }

    private static function names(mixed $records): string
    {
        $names = array_map(
            static fn(mixed $record): string => $record instanceof Product ? $record->name : get_debug_type($record),
            is_array($records) ? $records : [],
        );

        sort($names);

        return implode(', ', $names);
    }
}
