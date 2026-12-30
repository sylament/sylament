<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\RepeatableEntry;
use Sylament\Infolists\Components\TextEntry;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Forms\RepeaterHost;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Twig\Error\RuntimeError;

beforeEach(function (): void {
    $this->cabinet = new Cabinet(['parts' => [['name' => 'Hinge']]]);
    $this->seed($this->cabinet);
    // The closure is asked for the fields of each item as its schema is built.
    $this->builds = new ArrayObject([0]);
    $builds = $this->builds;
    $this->layOut = static function (?int $partsLimit, ?int $sizesLimit = null) use ($builds): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('details.parts')->maxItemsForProcessing($partsLimit)->components(static function () use ($builds, $sizesLimit): array {
                $builds[0]++;

                return [
                    TextInput::make('name'),
                    RepeatableEntry::make('sizes')->maxItemsForProcessing($sizesLimit)->components([TextEntry::make('cm')]),
                ];
            }),
        ]);
    };
    $this->parts = static fn(int $count): array => array_fill(0, $count, ['name' => 'Rail']);
    $this->sizes = static fn(int $count): array => array_fill(0, $count, ['cm' => '40']);
    $this->open = fn(): array => [
        $client = $this::getContainer()->get('test.client'),
        $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id], client: $client)->refresh(),
    ];
});

it('lets a repeater process as many items as its limit and no limit any number', function (?int $limit, int $count): void {
    ($this->layOut)($limit);
    [, $tester] = ($this->open)();

    $tester->set('data.details.parts', ($this->parts)($count))->call('save');

    expect($this->reload($this->cabinet)->details['parts'])->toHaveCount($count);
})->with([
    'at the limit' => [3, 3],
    'without a limit' => [null, 8],
]);

it('refuses one item too many a client writes into a repeater, before an item is built', function (): void {
    ($this->layOut)(3);
    [$client, $tester] = ($this->open)();
    $this->builds[0] = 0;

    expect(fn() => $tester->set('data.details.parts', ($this->parts)(4)))
        ->toThrow(HttpException::class, 'The [details.parts] list of ' . Repeater::class . ' holds 4 items, and maxItemsForProcessing() allows 3.')
        ->and($client->getResponse()->getStatusCode())->toBe(413)
        ->and($this->builds[0])->toBe(0)
        ->and($this->reload($this->cabinet)->details['parts'])->toBe([['name' => 'Hinge']]);
});

it('refuses a save of more items than the limit, and stores nothing', function (): void {
    ($this->layOut)(null);
    [$client, $tester] = ($this->open)();
    $tester->set('data.details.parts', ($this->parts)(4));
    ($this->layOut)(3);
    $this->builds[0] = 0;

    expect(fn() => $tester->call('save'))->toThrow(HttpException::class, 'holds 4 items')
        ->and($client->getResponse()->getStatusCode())->toBe(413)
        ->and($this->builds[0])->toBe(0)
        ->and($this->reload($this->cabinet)->details['parts'])->toBe([['name' => 'Hinge']]);
});

it('refuses the add button on a list at the limit', function (): void {
    Repeater::configureUsing(static function (Repeater $repeater): void {
        $repeater->maxItemsForProcessing(1);
    }, during: function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();
        $tester = $this->createLiveComponent(RepeaterHost::class, ['data' => ['lines' => [['name' => 'Ada']]]], client: $client);

        expect(fn() => $tester->callAction(TestAction::make('add')->schemaComponent('lines')))->toThrow(HttpException::class, 'holds 2 items');
    });
});

it('counts the items of a nested repeater for each of its lists', function (): void {
    CabinetLayoutForm::layOut(static fn(): array => [
        Repeater::make('details.parts')->maxItemsForProcessing(2)->components([
            Repeater::make('sizes')->maxItemsForProcessing(2)->components([TextInput::make('cm')]),
        ]),
    ]);
    [, $tester] = ($this->open)();
    $two = ['sizes' => ($this->sizes)(2)];

    $tester->set('data.details.parts', [$two, $two])->call('save');

    expect($this->reload($this->cabinet)->details['parts'])->toHaveCount(2);

    expect(fn() => $tester->set('data.details.parts', [$two, ['sizes' => ($this->sizes)(3)]]))->toThrow(HttpException::class, 'holds 3 items');
});

it('counts the records a relationship repeater holds', function (): void {
    $cabinet = new Cabinet();
    $cabinet->addDrawer(new CabinetDrawer('Top'));
    $cabinet->addDrawer(new CabinetDrawer('Bottom'));
    $this->seed($cabinet);
    $this->cabinet = $cabinet;
    CabinetLayoutForm::layOut(static fn(): array => [Repeater::make('drawers')->relationship()->maxItemsForProcessing(1)->components([TextInput::make('label')])]);

    expect(fn() => ($this->open)())->toThrow(HttpException::class, 'holds 2 items');
});

it('takes a limit set for every repeater back from one with null', function (): void {
    Repeater::configureUsing(static function (Repeater $repeater): void {
        $repeater->maxItemsForProcessing(1);
    }, during: function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('details.parts')->maxItemsForProcessing(null)->components([TextInput::make('name')]),
            Repeater::make('details.spares')->components([TextInput::make('name')]),
        ]);
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id], client: $client)->refresh();

        $tester->set('data.details.parts', ($this->parts)(3));

        expect($tester->render()->crawler()->filter('input' . SchemasSelectors::boundTo('data.details.parts.2.name')))->toHaveCount(1);
        expect(fn() => $tester->set('data.details.spares', ($this->parts)(2)))->toThrow(HttpException::class, 'holds 2 items');
    });
});

it('refuses one item too many a client writes into a repeatable entry inside a repeater item', function (): void {
    CabinetLayoutForm::layOut(static fn(): array => [
        Repeater::make('details.parts')->components([
            TextInput::make('name'),
            RepeatableEntry::make('sizes')->maxItemsForProcessing(3)->components([TextEntry::make('cm')]),
        ]),
    ]);
    [$client, $tester] = ($this->open)();
    $key = array_key_first($tester->component()->data['details']['parts']);

    $tester->set("data.details.parts.{$key}.sizes", ($this->sizes)(3));

    expect($tester->render()->crawler()->filter('.sy-in-repeatable-item'))->toHaveCount(3);

    expect(fn() => $tester->set("data.details.parts.{$key}.sizes", ($this->sizes)(4)))
        ->toThrow(HttpException::class, 'The [sizes] list of ' . RepeatableEntry::class . ' holds 4 items, and maxItemsForProcessing() allows 3.')
        ->and($client->getResponse()->getStatusCode())->toBe(413)
        ->and($this->reload($this->cabinet)->details['parts'])->toBe([['name' => 'Hinge']]);
});

it('refuses a save of more entry items than the limit, and stores nothing', function (): void {
    ($this->layOut)(null);
    [$client, $tester] = ($this->open)();
    $key = array_key_first($tester->component()->data['details']['parts']);
    $tester->set("data.details.parts.{$key}.sizes", ($this->sizes)(4));
    ($this->layOut)(null, 3);

    expect(fn() => $tester->call('save'))->toThrow(HttpException::class, 'holds 4 items')
        ->and($client->getResponse()->getStatusCode())->toBe(413)
        ->and($this->reload($this->cabinet)->details['parts'])->toBe([['name' => 'Hinge']]);
});

it('counts what a collection holds', function (): void {
    $this->cabinet->addDrawer(new CabinetDrawer('Top'));
    $this->cabinet->addDrawer(new CabinetDrawer('Bottom'));
    $schema = Schema::make()->record($this->cabinet)->components([$entry = RepeatableEntry::make('drawers')->maxItemsForProcessing(1)->components([TextEntry::make('label')])]);
    $schema->getComponents();

    expect(fn(): array => $entry->getItems())->toThrow(HttpException::class, 'holds 2 items');
});

it('leaves a computed list to be counted as it is built, so it is read once', function (): void {
    $this->seed(new Product('Hasp'), new Product('Latch'));
    $products = fn(): array => $this->entityManager()->getRepository(Product::class)->findAll();
    CabinetLayoutForm::layOut(static fn(): array => [
        TextInput::make('details.code'),
        RepeatableEntry::make('products')->maxItemsForProcessing(5)->state($products)->components([TextEntry::make('name')]),
    ]);
    [, $tester] = ($this->open)();
    $reads = fn(): int => count(preg_grep('/FROM Product\b/', $this->statementsRun()) ?: []);

    expect($reads())->toBe(1);

    $tester->set('data.details.code', '7');

    expect($reads())->toBe(1);

    $tester->call('save');

    expect($reads())->toBe(1);
});

it('runs no default() of an entry to count what a client wrote', function (): void {
    $asked = new ArrayObject();
    $askedDuringASave = function (?int $limit) use ($asked): int {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('details.parts')->components([
                TextInput::make('name'),
                RepeatableEntry::make('sizes')->maxItemsForProcessing($limit)->default(static function () use ($asked): array {
                    $asked[] = true;

                    return [['cm' => '1']];
                })->components([TextEntry::make('cm')]),
            ]),
        ]);
        [, $tester] = ($this->open)();
        $asked->exchangeArray([]);
        $tester->call('save');

        return count($asked);
    };

    expect($askedDuringASave(5))->toBe($askedDuringASave(null));
});

it('refuses no hidden entry, however long the list a client wrote', function (Closure $entry): void {
    CabinetLayoutForm::layOut(static fn(): array => [
        Repeater::make('details.parts')->components([TextInput::make('name'), $entry()]),
    ]);
    [, $tester] = ($this->open)();
    $key = array_key_first($tester->component()->data['details']['parts']);

    $tester->set("data.details.parts.{$key}.sizes", ($this->sizes)(4))->call('save');

    expect($this->reload($this->cabinet)->details['parts'][0]['name'])->toBe('Hinge')
        ->and($tester->response()->getStatusCode())->toBe(200);
})->with([
    'itself' => [static fn(): RepeatableEntry => RepeatableEntry::make('sizes')->hidden()->maxItemsForProcessing(3)->components([TextEntry::make('cm')])],
    'by the section around it' => [static fn(): Section => Section::make()->hidden()->components([RepeatableEntry::make('sizes')->maxItemsForProcessing(3)->components([TextEntry::make('cm')])])],
]);

it('fails the page that draws a stored list over the limit of an entry', function (): void {
    $cabinet = new Cabinet();
    $cabinet->addDrawer(new CabinetDrawer('Top'));
    $cabinet->addDrawer(new CabinetDrawer('Bottom'));
    $this->seed($cabinet);
    $this->cabinet = $cabinet;
    CabinetLayoutForm::layOut(static fn(): array => [RepeatableEntry::make('drawers')->maxItemsForProcessing(1)->components([TextEntry::make('label')])]);

    expect(fn() => ($this->open)())->toThrow(RuntimeError::class, 'The [drawers] list of ' . RepeatableEntry::class . ' holds 2 items');
});
