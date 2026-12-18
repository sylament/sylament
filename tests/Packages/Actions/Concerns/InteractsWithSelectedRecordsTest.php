<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Actions\Action;
use Sylament\Actions\BulkAction;
use Sylament\Actions\Testing\TestAction;
use Sylament\Notifications\Notification;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tests\Fixtures\Actions\BulkBody\BodyReportingProductTable;
use Sylament\Tests\Fixtures\Actions\TablelessBulkHost;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\Authorization\IndividuallyAuthorizingProductTable;
use Sylament\Tests\Fixtures\Tables\ConfiguredSelectionProductTable;
use Sylament\Tests\Fixtures\Tables\SelectionReadingProductTable;

describe('reading the selection', function (): void {
    it('reads the selected records as a query too', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), new Product('Rug'));

        $this->createLiveComponent(SelectionReadingProductTable::class)
            ->selectTableRecords([$lamp, $vase])
            ->callAction(TestAction::make('count')->table()->bulk());

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['count queried 2']);
    });

    it('refuses either reader to an action that does not access the selection', function (string $reader): void {
        expect(fn(): mixed => Action::make('archive')->{$reader}())
            ->toThrow(LogicException::class, 'The action [archive] is attempting to access the selected records from the table, but it is not using [accessSelectedRecords()], so they are not available.');
    })->with([
        'the records' => ['getSelectedRecords'],
        'their query' => ['getSelectedRecordsQuery'],
    ]);

    it('refuses the selection to an action whose host has no table', function (): void {
        expect(fn(): mixed => $this->createLiveComponent(TablelessBulkHost::class)->callAction('archiveSelected'))
            ->toThrow(LogicException::class, 'The action [archiveSelected] accesses selected records but its live component is not a table host — implement ' . InteractsWithTable::class . '.');
    });

    it('refuses the selection to an action with no host', function (): void {
        expect(fn(): mixed => BulkAction::make('archive')->getSelectedRecords())->toThrow(RuntimeException::class, 'Action is not part of LiveComponent');
    });
});

it('counts what its body reports against the selection it read', function (string $action, string $title): void {
    $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

    $this->createLiveComponent(SelectionReadingProductTable::class)
        ->selectTableRecords([$lamp, $vase, $rug])
        ->callAction(TestAction::make($action)->table()->bulk())
        ->assertNotified($title);
})->with([
    'one record failed' => ['failOne', '2 of 3 done'],
    'a successful count' => ['succeedOne', '1 of 3 done'],
    'a complete failure' => ['failAll', '0 of 3 done'],
]);

it('counts the selection when its body reports without reading the records', function (): void {
    $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();
    Action::configureUsing(static function (Action $action): void {
        if ($action->getName() === 'count') {
            $action
                ->after(static function (BulkAction $action): void {
                    $action->reportBulkProcessingSuccessfulRecordsCount(2);
                })
                ->failureNotificationTitle(static fn(int $successCount, int $totalCount): string => "{$successCount} of {$totalCount} done");
        }
    });

    $this->createLiveComponent(SelectionReadingProductTable::class, client: $client)
        ->selectTableRecords([$lamp, $vase, $rug])
        ->callAction(TestAction::make('count')->table()->bulk())
        ->assertNotified('2 of 3 done');
});

it("counts the selection when the query is handed out, so a body that writes through it and then reports counts what it deleted", function (): void {
    $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();
    Action::configureUsing(static function (Action $action): void {
        if ($action->getName() === 'count') {
            $action
                ->after(static function (BulkAction $action, QueryBuilder $recordsQuery): void {
                    $keys = array_column($recordsQuery->select('product.id')->getQuery()->getArrayResult(), 'id');
                    $recordsQuery->getEntityManager()->createQueryBuilder()->delete(Product::class, 'product')->where('product.id IN (:keys)')->setParameter('keys', $keys)->getQuery()->execute();

                    $action->reportBulkProcessingSuccessfulRecordsCount(3);
                })
                ->successNotificationTitle('Deleted')
                ->failureNotificationTitle(static fn(int $successCount, int $totalCount): string => "{$successCount} of {$totalCount} done");
        }
    });

    $this->createLiveComponent(SelectionReadingProductTable::class, client: $client)
        ->selectTableRecords([$lamp, $vase, $rug])
        ->callAction(TestAction::make('count')->table()->bulk())
        ->assertNotified('Deleted');
});

describe('the selection as a query', function (): void {
    it('leaves a row the table refuses out of the query of an action that fetches its records', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), new Product('Rug'));
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $log = [];
        $names = static fn(array $rows): string => implode(',', array_map(static fn(Product $product): string => $product->name, $rows));
        BulkAction::configureUsing(static function (BulkAction $action) use (&$log, $names): void {
            if ($action->getName() === 'archive') {
                $action->before(static function (array $records, QueryBuilder $recordsQuery, QueryBuilder $typed) use (&$log, $names): void {
                    $log = [
                        'records' => $names($records),
                        'recordsQuery' => $names($recordsQuery->getQuery()->getResult()),
                        'typed' => $names($typed->getQuery()->getResult()),
                    ];
                });
            }
        });

        $this->createLiveComponent(ConfiguredSelectionProductTable::class, ['refuses' => true], client: $client)
            ->selectTableRecords([$lamp, $vase])
            ->callAction(TestAction::make('archive')->table()->bulk());

        expect($log)->toBe(['records' => 'Lamp', 'recordsQuery' => 'Lamp', 'typed' => 'Lamp']);
    });

    it('deletes through the query only the rows the table lets the user select', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), new Product('Rug'));
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $deleted = null;
        BulkAction::configureUsing(static function (BulkAction $action) use (&$deleted): void {
            if ($action->getName() === 'archive') {
                $action->before(static function (QueryBuilder $recordsQuery) use (&$deleted): void {
                    $deleted = $recordsQuery->delete()->getQuery()->execute();
                });
            }
        });

        $this->createLiveComponent(ConfiguredSelectionProductTable::class, ['refuses' => true], client: $client)
            ->selectTableRecords([$lamp, $vase])
            ->callAction(TestAction::make('archive')->table()->bulk());

        expect($deleted)->toBe(1)
            ->and($this->entityManager()->createQuery('SELECT p.name FROM ' . Product::class . ' p ORDER BY p.name')->getSingleColumnResult())->toBe(['Rug', 'Vase']);
    });

    it('leaves a refused row out of the query when the client selects everything', function (): void {
        $this->seed(new Product('Lamp'), new Product('Vase'), new Product('Rug'));
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $log = [];
        BulkAction::configureUsing(static function (BulkAction $action) use (&$log): void {
            if ($action->getName() === 'archive') {
                $action->before(static function (QueryBuilder $recordsQuery) use (&$log): void {
                    $log = array_map(static fn(Product $product): string => $product->name, $recordsQuery->getQuery()->getResult());
                    sort($log);
                });
            }
        });

        $this->createLiveComponent(ConfiguredSelectionProductTable::class, ['refuses' => true], client: $client)
            ->set('isTrackingDeselectedTableRecords', true)
            ->callAction(TestAction::make('archive')->table()->bulk());

        expect($log)->toBe(['Lamp', 'Rug']);
    });
});

describe('reporting a failure with a message', function (): void {
    it('lists a keyed processing failure once with its count', function (string $action, string $body): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make($action)->table()->bulk())
            ->assertNotified(Notification::make()->danger()->title('Not all done')->persistent()->body($body));
    })->with([
        'two reports under one key and one under another' => ['keyed', '<p>2 of 3 are out of stock</p><p>One is locked</p>'],
        'a complete failure under a key' => ['completeKeyed', '<p>3 closed, all of them</p>'],
    ]);

    it('counts an unkeyed processing failure in the missing message', function (string $action, string $color, string $body): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $notification = Notification::make()->title('Not all done')->persistent()->body($body);

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make($action)->table()->bulk())
            ->assertNotified($color === 'danger' ? $notification->danger() : $notification->warning());
    })->with([
        'two unkeyed reports, escaped' => ['unkeyed', 'warning', '<p>2 of 3 &lt;failed&gt; &amp; no stated reason</p>'],
        'a successful count that leaves records out' => ['folded', 'warning', '<p>2 of 3 left out</p>'],
        'a complete failure without a key' => ['completeUnkeyed', 'danger', '<p>3 of 3 all failed</p>'],
    ]);

    it('sends no body when no failure has a message to show', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make('silent')->table()->bulk())
            ->assertNotified(Notification::make()->warning()->title('Not all done')->persistent());
    });
});

describe('per-record authorization', function (): void {
    it('groups denials by their DenyResponse key with a count', function (): void {
        $this->seed($oldLamp = new Product('Old Lamp'), $oldVase = new Product('Old Vase'), $lockedRug = new Product('Locked Rug'), $silentMug = new Product('Silent Mug'), $heirloom = new Product('Heirloom'), $mat = new Product('Mat'), $desk = new Product('Desk'));

        $this->createLiveComponent(IndividuallyAuthorizingProductTable::class)
            ->actingAs(new User('ada@example.com'))
            ->selectTableRecords([$oldLamp, $oldVase, $lockedRug, $silentMug, $heirloom, $mat, $desk])
            ->callAction(TestAction::make('grouped')->table()->bulk())
            ->assertNotified(Notification::make()->warning()->title('2 of 7 done')->persistent()->body('<p>2 of 7 are too old</p><p>One is locked</p><p>2 refused without a reason</p>'));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['grouped was handed Desk, Mat']);
    });

    it('refuses per-record authorization over record keys or array rows', function (bool $arrayRows, string $action, string $message): void {
        $this->seed($lamp = new Product('Lamp'));

        expect(fn(): mixed => $this->createLiveComponent(IndividuallyAuthorizingProductTable::class, ['arrayRows' => $arrayRows])
            ->actingAs(new User('ada@example.com'))
            ->selectTableRecords([$arrayRows ? 'lamp' : $lamp])
            ->callAction(TestAction::make($action)->table()->bulk()))
            ->toThrow(LogicException::class, $message)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with([
        'record keys' => [false, 'byKey', 'The action [byKey] authorizes its selected records one by one, which needs the records: drop fetchSelectedRecords(false) or authorizeIndividualRecords().'],
        'array rows' => [true, 'byHost', 'The action [byHost] authorizes its selected records one by one, which needs records, not [array] rows.'],
    ]);

    it('leaves the records query unfiltered', function (): void {
        $this->seed($lamp = new Product('Lamp'), $heirloom = new Product('Heirloom'));

        $this->createLiveComponent(IndividuallyAuthorizingProductTable::class)
            ->actingAs(new User('ada@example.com'))
            ->selectTableRecords([$lamp, $heirloom])
            ->callAction(TestAction::make('queried')->table()->bulk());

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['queried was handed Lamp and its query reads Heirloom, Lamp']);
    });
});
