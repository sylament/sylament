<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\RepeatableEntry;
use Sylament\Infolists\Components\TextEntry;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDivider;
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

it('counts what the walk meets beneath the list a client wrote, before the action stores it', function (Closure $entry, mixed $sizes): void {
    $layOut = static fn(?int $limit): null => CabinetLayoutForm::layOut(static fn(): array => [
        Repeater::make('details.parts')->components([TextInput::make('name'), $entry($limit)]),
    ]);
    $layOut(null);
    [$client, $tester] = ($this->open)();
    $key = array_key_first($tester->component()->data['details']['parts']);
    $tester->set("data.details.parts.{$key}.sizes", $sizes);
    $layOut(3);

    expect(fn() => $tester->call('save'))->toThrow(HttpException::class, 'holds 4 items')
        ->and($client->getResponse()->getStatusCode())->toBe(413)
        ->and($this->reload($this->cabinet)->details['parts'])->toBe([['name' => 'Hinge']]);
})->with([
    'a list inside an item of a list without a limit' => [
        static fn(?int $limit): RepeatableEntry => RepeatableEntry::make('sizes')->components([RepeatableEntry::make('inner')->maxItemsForProcessing($limit)->components([TextEntry::make('cm')])]),
        [['inner' => array_fill(0, 4, ['cm' => '1'])]],
    ],
    'a list inside a section of an item' => [
        static fn(?int $limit): RepeatableEntry => RepeatableEntry::make('sizes')->components([
            Section::make('Inner')->components([RepeatableEntry::make('inner')->maxItemsForProcessing($limit)->components([TextEntry::make('cm')])]),
        ]),
        [['inner' => array_fill(0, 4, ['cm' => '1'])]],
    ],
    'a string under separator()' => [
        static fn(?int $limit): RepeatableEntry => RepeatableEntry::make('sizes')->separator()->maxItemsForProcessing($limit)->components([TextEntry::make('cm')]),
        'a,b,c,d',
    ],
]);

it('lets visible() of an entry in an item walk the form the entry stands in', function (): void {
    CabinetLayoutForm::layOut(static fn(): array => [
        Repeater::make('details.parts')->components([
            TextInput::make('name'),
            RepeatableEntry::make('sizes')->maxItemsForProcessing(3)
                ->visible(static fn(RepeatableEntry $component): bool => $component->getRootContainer()->getFlatStateComponents() !== [])
                ->components([TextEntry::make('cm')]),
        ]),
    ]);
    [, $tester] = ($this->open)();
    $key = array_key_first($tester->component()->data['details']['parts']);

    $tester->set("data.details.parts.{$key}.sizes", ($this->sizes)(3))->call('save');

    expect($this->reload($this->cabinet)->details['parts'][0]['sizes'])->toHaveCount(3);
});

it('runs no closure around an entry outside a repeater earlier or more often for its limit', function (Closure $around): void {
    $this->seed($cabinet = new Cabinet(['code' => 'x']), new Product('Hasp'));
    $this->cabinet = $cabinet;
    $asked = new ArrayObject();
    $ask = function () use ($asked): array {
        $asked[] = true;

        return $this->entityManager()->getRepository(Product::class)->findAll();
    };
    $runs = function (?int $limit) use ($around, $ask, $asked): array {
        CabinetLayoutForm::layOut(static fn(): array => [
            TextInput::make('details.code'),
            $around($ask, RepeatableEntry::make('details.sizes')->maxItemsForProcessing($limit)->components([TextEntry::make('cm')])),
        ]);
        $asked->exchangeArray([]);
        [, $tester] = ($this->open)();
        $loaded = count($asked);
        $tester->set('data.details.code', '7');
        $changed = count($asked);
        $tester->call('save');

        return [$loaded, $changed, count($asked)];
    };

    expect($runs(50))->toBe($runs(null));
})->with([
    'the state() of a schema around it' => [static fn(Closure $ask, RepeatableEntry $entry): Group => Group::make()->components(
        Schema::make()->state(static fn(): array => ['details' => ['sizes' => $ask() === [] ? [] : [['cm' => '1']]]])->components([$entry]),
    )],
    'the record() of a section around it, which asks the form' => [static fn(Closure $ask, RepeatableEntry $entry): Section => Section::make()->record(
        static fn(Get $get): Cabinet => new Cabinet(['sizes' => [['cm' => $get('/data.details.code') ?? throw new LogicException('Asked before the form was filled.'), 'of' => count($ask())]]]),
    )->components([$entry])],
]);

it('sends a form what it sends without a limit, however its walks count', function (): void {
    $this->seed($cabinet = new Cabinet(['parts' => [['name' => 'Hinge', 'sizes' => [['cm' => '40']]]]]));
    $this->cabinet = $cabinet;
    $sent = function (?int $limit): array {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('details.parts')->components([
                TextInput::make('name'),
                Section::make()->components([
                    RepeatableEntry::make('sizes')->maxItemsForProcessing($limit)->components(static fn(): array => [TextEntry::make('cm')]),
                ]),
            ]),
        ]);
        [, $tester] = ($this->open)();
        $tester->call('save');

        // Each load gives the item a key of its own.
        $key = (string) array_key_first($tester->component()->data['details']['parts']);

        return explode($key, json_encode([$tester->component()->data, $tester->component()->oldState], JSON_THROW_ON_ERROR));
    };

    expect($sent(5))->toBe($sent(null));
});

it('counts a list a client wrote that a limit declared beneath bounds, and no other', function (): void {
    CabinetLayoutForm::layOut(static fn(): array => [
        Repeater::make('details.parts')->components([
            TextInput::make('name'),
            RepeatableEntry::make('sizes')->components([TextEntry::make('cm')->hint(static fn(): string => throw new LogicException('An item was built by a walk.'))->visible(false)]),
        ]),
    ]);
    [, $tester] = ($this->open)();
    $key = array_key_first($tester->component()->data['details']['parts']);

    $tester->set("data.details.parts.{$key}.sizes", ($this->sizes)(4))->call('save');

    expect($this->reload($this->cabinet)->details['parts'][0]['sizes'])->toHaveCount(4);
});

it('walks no item of a list read off a record, whatever its limit', function (): void {
    $cabinet = new Cabinet();
    $cabinet->addDrawer($drawer = new CabinetDrawer('Top'));
    $drawer->addDivider(new CabinetDivider('Left'));
    $this->seed($cabinet);
    $this->cabinet = $cabinet;
    $asked = new ArrayObject();
    $askedDuringASave = function (?int $limit) use ($asked): int {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('drawers')->relationship()->components([
                TextInput::make('label'),
                RepeatableEntry::make('dividers')->maxItemsForProcessing($limit)->components([
                    TextEntry::make('label')->hint(static function () use ($asked): string {
                        $asked[] = true;

                        return 'Divider';
                    }),
                ]),
            ]),
        ]);
        [, $tester] = ($this->open)();
        $asked->exchangeArray([]);
        $tester->call('save');

        return count($asked);
    };

    expect($askedDuringASave(5))->toBe($askedDuringASave(null));
});
