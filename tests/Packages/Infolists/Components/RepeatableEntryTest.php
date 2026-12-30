<?php

declare(strict_types=1);

use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Sylament\Actions\Action;
use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\RepeatableEntry;
use Sylament\Infolists\Components\RepeatableEntry\TableColumn;
use Sylament\Infolists\Components\TextEntry;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Sylament\Support\Enums\Alignment;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDivider;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Entity\CuttingOrigin;
use Sylament\Tests\Fixtures\Entity\Invoice;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Entity\TramAppliance;
use Sylament\Tests\Fixtures\Entity\TramDepot;
use Sylament\Tests\Fixtures\Entity\TramToaster;
use Sylament\Tests\Fixtures\Infolists\CabinetPage;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Sylament\Tests\Fixtures\SecondaryEntity\Telescope;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

describe('what it shows', function (): void {
    it('repeats its schema for each record of a list, each showing its own values and those of what it is related to', function (): void {
        $larder = new Larder('Cellar');
        $larder->addJar(new LarderJar('Plums', supplier: new Product('Orchard')));
        $larder->addJar(new LarderJar('Beans', supplier: new Product('Field')));
        $render = $this->renderEntry(RepeatableEntry::make('jars')->components([TextEntry::make('label'), TextEntry::make('supplier.name')]), $larder);

        expect($render)->toContainElement(Selectors::LABEL, 'Jars')
            ->and($render->filter(Selectors::REPEATABLE_ITEM)->each(static fn(Crawler $item): array => $item->filter(Selectors::TEXT_ITEM)->extract(['_text'])))
            ->toBe([['Plums', 'Orchard'], ['Beans', 'Field']]);
    });

    it('repeats it for each item of any list', function (Closure $state, string $path = 'label'): void {
        expect($this->renderEntry(RepeatableEntry::make('drawers')->state($state)->components([TextEntry::make($path)]))->filter(Selectors::REPEATABLE_ITEM . ' ' . Selectors::TEXT_ITEM)->extract(['_text']))
            ->toBe(['Top', 'Bottom']);
    })->with([
        'arrays' => [static fn(): array => [['label' => 'Top'], ['label' => 'Bottom']]],
        'objects nothing maps' => [static fn(): array => [(object) ['label' => 'Top'], (object) ['label' => 'Bottom']]],
        'entities that are not stored' => [static fn(): array => [new CabinetDrawer('Top'), new CabinetDrawer('Bottom')]],
        'embeddables, which have no identity' => [static fn(): array => [new CuttingOrigin('Top'), new CuttingOrigin('Bottom')], 'nursery'],
        'the public properties of an object' => [static fn(): object => (object) ['first' => ['label' => 'Top'], 'second' => ['label' => 'Bottom']]],
        'a generator' => [static fn(): Generator => yield from [['label' => 'Top'], ['label' => 'Bottom']]],
        'a Traversable whose keys repeat' => [static fn(): IteratorAggregate => new class implements IteratorAggregate {
            public function getIterator(): Generator
            {
                yield from [['label' => 'Top']];
                yield from [['label' => 'Bottom']];
            }
        }],
    ]);

    it('shows nothing of an item that holds no values, and never what the record holds at its path', function (): void {
        $render = $this->renderEntry(
            RepeatableEntry::make('drawers')->state(['oak', null, static fn(): array => ['label' => 'Run'], ['label' => 'Bottom']])->components([TextEntry::make('label')->placeholder('None')]),
            ['drawers' => array_fill(0, 4, ['label' => 'Stored'])],
        );

        expect($render->filter(Selectors::REPEATABLE_ITEM . ' .sy-in-text')->each(static fn(Crawler $text): string => $text->text()))->toBe(['None', 'None', 'None', 'Bottom']);
    });

    it('draws an item once, whatever its key, and never as one of its own slots', function (): void {
        $keys = ['below_content', 'above_label', 'default', 'a.b', 'a b', '', 'record-1', 'item-1', 'repeat-2-record-1', 7];
        $render = $this->renderEntry(
            RepeatableEntry::make('drawers')->belowContent('Slot')->components([TextEntry::make('label')]),
            ['drawers' => array_combine($keys, array_map(static fn(int|string $key): array => ['label' => "Under {$key}"], $keys))],
        );

        expect($render->filter(Selectors::TEXT_ITEM)->extract(['_text']))->toBe(array_map(static fn(int|string $key): string => "Under {$key}", $keys));
    });

    it('keys the records of an association by their number, and those of any other list by the class at the root of their hierarchy too', function (): void {
        $this->seed($depot = new TramDepot('East'), $toaster = new TramToaster('Two slots'), $kettle = new TramAppliance('Kettle'));
        $kettle->depot = $depot;
        $depot->toasters->add($toaster);
        $depot->toasters->add($kettle);
        $keys = fn(RepeatableEntry $entry, object $record): array => $this->renderEntry($entry->components([TextEntry::make('name')]), $record)->filter(Selectors::REPEATABLE_ITEM)->extract(['id']);
        $named = ['.Sylament~Tests~Fixtures~Entity~TramAppliance~record-1', '.Sylament~Tests~Fixtures~Entity~TramAppliance~record-2'];

        expect($keys(RepeatableEntry::make('toasters'), $depot))->toBe(['toasters.record-1', 'toasters.record-2'])
            ->and($keys(RepeatableEntry::make('depot.toasters'), $kettle))->toBe(['depot.toasters.record-1', 'depot.toasters.record-2'])
            ->and($keys(RepeatableEntry::make('toasters')->state($depot->toasters), $depot))->toBe(["toasters{$named[0]}", "toasters{$named[1]}"])
            ->and($keys(RepeatableEntry::make('depot.toasters'), (object) ['depot' => $depot]))->toBe(["depot.toasters{$named[0]}", "depot.toasters{$named[1]}"]);
    });

    it('shows its placeholder and tooltip in place of an empty list, and no list or table', function (mixed $state, ?array $columns): void {
        $render = $this->renderEntry(
            RepeatableEntry::make('drawers')->placeholder('No drawers')->emptyTooltip('It has none')->table($columns)->components([TextEntry::make('label')]),
            ['drawers' => $state],
        );

        expect($render->filter('[title="It has none"]'))->toContainElement(Selectors::PLACEHOLDER, 'No drawers')
            ->and($render->filter('ul, table'))->toHaveCount(0);
    })->with([
        'no value' => [null],
        'an empty array' => [[]],
        'an empty collection' => [new Cabinet()->drawers],
    ])->with([
        'a list' => [null],
        'a table' => [fn(): array => [TableColumn::make('Label')]],
    ]);

    it('lays its items out in a grid, as cards unless told otherwise, and carries its attributes, an empty list and a table too', function (): void {
        $entry = static fn(): RepeatableEntry => RepeatableEntry::make('drawers')->grid(3)->extraAttributes(['data-list' => 'drawers'])->components([TextEntry::make('label')]);
        $record = ['drawers' => [['label' => 'Top']]];

        expect($this->renderEntry($entry(), $record)->filter('ul[data-list="drawers"]' . Selectors::REPEATABLE . '.sy-contained')->attr('style'))->toContain('--cols-lg: repeat(3,')
            ->and($this->renderEntry($entry()->contained(false), $record)->filter('ul.sy-contained'))->toHaveCount(0)
            ->and($this->renderEntry($entry()->table([TableColumn::make('Name')]), $record)->filter('[data-list="drawers"]' . Selectors::TABLE_REPEATABLE . ':not(.sy-contained)'))->toHaveCount(1)
            ->and($this->renderEntry($entry(), ['drawers' => []])->filter('[data-list="drawers"]' . Selectors::REPEATABLE))->toHaveCount(1);
    });

    it('keeps the labels of its items above their values where its own stands beside the list', function (): void {
        $render = $this->renderEntry(RepeatableEntry::make('drawers')->inlineLabel()->components([TextEntry::make('label')]), ['drawers' => [['label' => 'Top']]]);

        expect($render->filter(Selectors::INLINE_LABEL))->toHaveCount(1)
            ->and($render->filter(Selectors::REPEATABLE_ITEM . ' ' . Selectors::INLINE_LABEL))->toHaveCount(0);
    });

    it('builds its items once for a render, and reads its list once each time it is asked for them outside of one', function (): void {
        $runs = ['list' => 0, 'schema' => 0];
        $schema = Schema::make()->components([
            $entry = RepeatableEntry::make('drawers')
                ->state(static function () use (&$runs): array {
                    $runs['list']++;

                    return [(object) ['label' => "Read {$runs['list']}"]];
                })
                ->components(static function () use (&$runs): array {
                    $runs['schema']++;

                    return [TextEntry::make('label')];
                }),
        ]);

        expect($this->renderViewComponent($schema))->toContainElement(Selectors::TEXT_ITEM, 'Read 1')
            ->and($runs)->toBe(['list' => 1, 'schema' => 1]);

        $entry->getItems();

        expect($runs)->toBe(['list' => 2, 'schema' => 2]);
    });

    it('is not read for a component that asks for another beneath its path', function (): void {
        $reads = 0;
        $render = $this->renderViewComponent(Schema::make()->components([
            TextEntry::make('drawers.count')->state('One'),
            RepeatableEntry::make('drawers')
                ->state(static function () use (&$reads): array {
                    $reads++;

                    return [['label' => 'Top']];
                })
                ->components([TextEntry::make('label')]),
            TextEntry::make('summary')->state(static fn(Get $get): string => "{$get('drawers.count')} drawer"),
        ]));

        expect($render)->toContainElement(Selectors::TEXT_ITEM, 'One drawer')
            ->and($reads)->toBe(1);
    });

    it('refuses a value that is no list, naming itself', function (): void {
        expect(fn(): Crawler => $this->renderEntry(RepeatableEntry::make('drawers')->components([TextEntry::make('label')]), ['drawers' => 'oak']))
            ->toThrow(Exception::class, 'The [drawers] repeatable entry repeats its schema for each item of a list, and its state is a string.');
    });
});

describe('table()', function (): void {
    it('heads its columns and pairs them with the components of each item by position, dropping those past the last column', function (): void {
        $render = $this->renderEntry(
            RepeatableEntry::make('drawers')
                ->table([
                    TableColumn::make('Name')->width(120)->alignment(Alignment::End),
                    TableColumn::make('Lock')->hiddenHeaderLabel(),
                    TableColumn::make('Shelf')->wrapHeader(),
                ])
                ->components([
                    TextEntry::make('label'),
                    TextEntry::make('lock')->visible(static fn(CabinetDrawer $record): bool => $record->label === 'Bottom')->state('Locked'),
                    TextEntry::make('shelf')->state(static fn(CabinetDrawer $record): string => "Under {$record->label}"),
                    TextEntry::make('note')->state('Past the last column'),
                ]),
            ['drawers' => [new CabinetDrawer('Top'), new CabinetDrawer('Bottom')]],
        );
        $header = $render->filter(Selectors::TABLE_REPEATABLE_HEADER_CELL);

        expect($header->extract(['_text', 'style', 'class']))->toBe([['Name', 'width: 120px', 'sy-align-end'], ['Lock', '', ''], ['Shelf', '', 'sy-wrapped']])
            ->and($header->filter(SupportSelectors::SCREEN_READER_ONLY)->extract(['_text']))->toBe(['Lock'])
            ->and($render->filter(Selectors::TABLE_REPEATABLE_ROW)->each(static fn(Crawler $row): array => $row->filter('td')->each(static fn(Crawler $cell): string => $cell->filter(Selectors::TEXT_ITEM)->text(''))))
            ->toBe([['Top', '', 'Under Top'], ['Bottom', 'Locked', 'Under Bottom']])
            ->and($render->filter(Selectors::TABLE_REPEATABLE_ROW)->extract(['id']))->toBe(['drawers.0', 'drawers.1'])
            ->and($render->filter(Selectors::TABLE_REPEATABLE_ROW . ' td.sy-hidden'))->toHaveCount(1);
    });

    it('refuses an item that holds an action in place of a component, under a column or past the last', function (Closure $components): void {
        expect(fn(): Crawler => $this->renderEntry(
            RepeatableEntry::make('drawers')->table([TableColumn::make('Name')])->components($components()),
            ['drawers' => [['label' => 'Top']]],
        ))->toThrow(Exception::class, 'A column of the [drawers] repeatable entry shows a component of the item, and [' . Action::class . '] is none.');
    })->with([
        'under a column' => [static fn(): array => [Action::make('open')]],
        'past the last column' => [static fn(): array => [TextEntry::make('label'), Action::make('open')]],
    ]);

    it('prints the tags of a label that is no markup, and none of a tooltip that is', function (): void {
        $entry = static fn(): RepeatableEntry => RepeatableEntry::make('drawers')->emptyTooltip(new Markup('<b>None</b> yet', 'UTF-8'))->components([TextEntry::make('label')]);

        expect($this->renderEntry($entry()->table([TableColumn::make('<i>Name</i>')]), ['drawers' => [['label' => 'Top']]]))->toContainElement(Selectors::TABLE_REPEATABLE_HEADER_CELL, '<i>Name</i>')
            ->and($this->renderEntry($entry(), ['drawers' => []])->filter(Selectors::REPEATABLE)->attr('title'))->toBe('None yet');
    });
});

describe('what it refuses', function (): void {
    it('is drawn inside no link or button of its own, an empty one included, unless the call is taken back', function (Closure $give, string $call): void {
        $entry = static fn(): RepeatableEntry => RepeatableEntry::make('drawers')->components([TextEntry::make('label')]);

        expect(fn(): Crawler => $this->renderEntry($give($entry()), ['drawers' => []]))
            ->toThrow(Exception::class, "The [drawers] repeatable entry has a {$call}")
            ->and($this->renderEntry($give($entry())->url(null)->action(null), ['drawers' => [['label' => 'Top']]]))->toContainElement(Selectors::TEXT_ITEM, 'Top');
    })->with([
        'url()' => [static fn(RepeatableEntry $entry): RepeatableEntry => $entry->url('/drawers'), 'url()'],
        'url() over the state' => [static fn(RepeatableEntry $entry): RepeatableEntry => $entry->url(static fn(mixed $state): string => '/drawers'), 'url()'],
        'action()' => [static fn(RepeatableEntry $entry): RepeatableEntry => $entry->action(Action::make('open')), 'action()'],
    ]);

    it('holds no field in an item, at any depth, however it is chosen', function (Closure $item): void {
        expect(fn(): Crawler => $this->renderEntry(
            RepeatableEntry::make('drawers')->components($item()),
            ['drawers' => [['label' => 'Top']]],
        ))->toThrow(Exception::class, 'The [drawers] repeatable entry only shows its items, and one of them holds the field ' . TextInput::class . ' [note]');
    })->with([
        'beside an entry' => [static fn(): array => [TextEntry::make('label'), TextInput::make('note')]],
        'hidden' => [static fn(): array => [TextInput::make('note')->hidden()]],
        'in a layout' => [static fn(): array => [Section::make('More')->components([Group::make([TextInput::make('note')])])]],
        'hidden in a layout' => [static fn(): array => [Section::make('More')->components([Group::make([TextInput::make('note')->hidden()])])]],
        'in a layout whose closure chooses it' => [static fn(): array => [Section::make('More')->components(static fn(): array => [TextInput::make('note')])]],
        'in a slot' => [static fn(): array => [TextEntry::make('label')->belowContent(TextInput::make('note'))]],
        'in a slot whose closure chooses it' => [static fn(): array => [TextEntry::make('label')->belowContent(static fn(): array => [TextInput::make('note')])]],
    ]);

    it('holds no field its schema declares while the list is empty either, and finds one a closure chooses with the first item', function (): void {
        $render = fn(Closure $item, array $drawers = []): Crawler => $this->renderEntry(RepeatableEntry::make('drawers')->placeholder('No drawers')->components($item()), ['drawers' => $drawers]);
        $refusal = 'The [drawers] repeatable entry only shows its items, and one of them holds the field ' . TextInput::class . ' [note]';
        $chosen = static fn(): array => [Section::make('More')->components(static fn(): array => [TextInput::make('note')])];

        expect(fn(): Crawler => $render(static fn(): array => [TextInput::make('note')->hidden()]))->toThrow(Exception::class, $refusal)
            ->and(fn(): Crawler => $render(static fn(): array => [Section::make('More')->components([Group::make([TextInput::make('note')])])]))->toThrow(Exception::class, $refusal)
            ->and(fn(): Crawler => $render(static fn(): array => [Section::make('More')->footer([TextEntry::make('label')->belowContent(TextInput::make('note'))])]))->toThrow(Exception::class, $refusal)
            ->and($render($chosen))->toContainElement(Selectors::PLACEHOLDER, 'No drawers')
            ->and(fn(): Crawler => $render($chosen, [['label' => 'Top']]))->toThrow(Exception::class, $refusal);
    });

    it('names the entry whose item holds the field, inside another, an empty list around it included', function (array $drawers): void {
        expect(fn(): Crawler => $this->renderEntry(
            RepeatableEntry::make('drawers')->components([RepeatableEntry::make('dividers')->components([TextInput::make('note')])]),
            ['drawers' => $drawers],
        ))->toThrow(Exception::class, 'The [dividers] repeatable entry only shows its items');
    })->with([
        'an item with a divider' => [[['dividers' => [['label' => 'Left']]]]],
        'an item without one' => [[['dividers' => []]]],
        'no item' => [[]],
    ]);
});

describe('on a live page', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['code' => '4711']);

        foreach (['Top', 'Middle', 'Bottom'] as $label) {
            $this->cabinet->addDrawer($drawer = new CabinetDrawer($label));
            $drawer->addDivider(new CabinetDivider("{$label} left"));
            $drawer->addDivider(new CabinetDivider("{$label} right"));
        }

        $this->seed($this->cabinet);
        $this->page = function (Closure $layout): mixed {
            CabinetPage::layOut($layout);

            return $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id]);
        };
    });

    it("runs an item's action on the record it was mounted on once an earlier one is gone, and nothing once that record is", function (Closure $records, string $secondKey): void {
        [$class, $records] = $records();
        $this->seed(...$records);
        $ran = new ArrayObject();
        $layout = fn(): array => [
            RepeatableEntry::make('items')
                ->state(fn(): array => $this->entityManagerFor($class)->getRepository($class)->findAll())
                ->components([
                    TextEntry::make('note')->state('Item')->suffixAction(
                        Action::make('mark')->requiresConfirmation()->action(static function (object $record) use ($ran): void {
                            $ran[] = $record;
                        }),
                    ),
                ]),
        ];
        $remove = function (object $record): void {
            $entityManager = $this->entityManagerFor($record::class);
            $entityManager->remove($this->reload($record));
            $entityManager->flush();
        };
        $second = TestAction::make('mark')->schemaComponent("items.{$secondKey}.note", schema: 'card');

        $tester = ($this->page)($layout)->mountAction($second);
        $remove($records[0]);
        $tester->callMountedAction();

        expect($ran)->toHaveCount(1)
            ->and($ran[0])->toBeInstanceOf($class)
            ->and($this->entityManagerFor($class)->getClassMetadata($class)->getIdentifierValues($ran[0]))->toEqual($this->entityManagerFor($class)->getClassMetadata($class)->getIdentifierValues($records[1]));

        $tester = ($this->page)($layout)->mountAction($second);
        $remove($records[1]);
        $tester->call('callMountedAction');

        expect($ran)->toHaveCount(1);
    })->with([
        'a generated key' => [fn(): array => [Product::class, [new Product('First'), new Product('Second'), new Product('Third')]], 'Sylament~Tests~Fixtures~Entity~Product~record-2'],
        'a key of two scalars' => [fn(): array => [OrderLine::class, [new OrderLine(7, 1), new OrderLine(7, 2), new OrderLine(8, 2)]], 'Sylament~Tests~Fixtures~Entity~OrderLine~record-7~2'],
        'a key of an association and a scalar' => [fn(): array => [InvoiceLine::class, [new InvoiceLine(new Invoice(7), 1), new InvoiceLine(new Invoice(8), 1), new InvoiceLine(new Invoice(9), 1)]], 'Sylament~Tests~Fixtures~Entity~InvoiceLine~record-8~1'],
        'a key holding a dot' => [fn(): array => [LarderBin::class, [new LarderBin('dry.beans'), new LarderBin('dry.goods'), new LarderBin('dry.rice')]], 'Sylament~Tests~Fixtures~Entity~LarderBin~record=dry=2Egoods'],
        'a key no state path takes' => [fn(): array => [LarderBin::class, [new LarderBin('dry beans'), new LarderBin('dry goods'), new LarderBin('dry rice')]], 'item-' . hash('sha256', LarderBin::class . "\0dry goods")],
        'a record of a second manager' => [fn(): array => [Telescope::class, [new Telescope('First'), new Telescope('Second'), new Telescope('Third')]], 'Sylament~Tests~Fixtures~SecondaryEntity~Telescope~record-2'],
    ]);

    it('names the class of each record of a mixed list, so two of one number stay apart', function (): void {
        $this->seed(new Product('Shelf'));
        $ran = new ArrayObject();
        $tester = ($this->page)(fn(): array => [
            RepeatableEntry::make('items')
                ->state(fn(Cabinet $record): array => [...$record->drawers, ...$this->entityManager()->getRepository(Product::class)->findAll()])
                ->components([
                    TextEntry::make('name')->state('Item')->suffixAction(Action::make('mark')->action(static function (object $record) use ($ran): void {
                        $ran[] = $record::class;
                    })),
                ]),
        ]);

        $tester->callAction(TestAction::make('mark')->schemaComponent('items.Sylament~Tests~Fixtures~Entity~CabinetDrawer~record-1.name', schema: 'card'))
            ->callAction(TestAction::make('mark')->schemaComponent('items.Sylament~Tests~Fixtures~Entity~Product~record-1.name', schema: 'card'));

        expect($ran->getArrayCopy())->toBe([CabinetDrawer::class, Product::class]);
    });

    it('deletes no record of the class a list falls back to once the last of the other class is gone', function (Closure $fallBack, bool $isOpened): void {
        $this->seed(new Product('Lamp'));
        $cabinet = $this->reload($this->cabinet);
        $cabinet->removeDrawer($cabinet->drawers[2]);
        $cabinet->removeDrawer($cabinet->drawers[1]);
        $this->entityManager()->flush();
        $products = fn(): array => $this->entityManager()->getRepository(Product::class)->findAll();
        $tester = ($this->page)(fn(): array => [
            $fallBack(RepeatableEntry::make('drawers'), $products)->components([
                TextEntry::make('name')->state(static fn(object $record): string => $record::class)->suffixAction(Action::make('discard')->requiresConfirmation($isOpened)->action(function (object $record): void {
                    $this->entityManager()->remove($record);
                    $this->entityManager()->flush();
                })),
            ]),
        ]);
        $button = $tester->render()->crawler()->filter(ActionsSelectors::trigger('discard'));
        $click = ['name' => 'discard', 'context' => json_decode((string) $button->attr('data-live-context-param'), true, flags: JSON_THROW_ON_ERROR)];

        if ($isOpened) {
            expect($tester->call('mountAction', $click)->render()->crawler()->filter(SupportSelectors::OPEN_MODAL))->toHaveCount(1);
        }

        $this->entityManager()->remove($this->reload($this->cabinet->drawers[0]));
        $this->entityManager()->flush();
        $isOpened ? $tester->call('callMountedAction') : $tester->call('mountAction', $click);

        expect($tester->render()->crawler()->filter(Selectors::TEXT_ITEM)->extract(['_text']))->toBe([Product::class])
            ->and($products())->toHaveCount(1);
    })->with([
        'state()' => [static fn(RepeatableEntry $entry, Closure $products): RepeatableEntry => $entry->state(static fn(Cabinet $record): iterable => $record->drawers->isEmpty() ? $products() : $record->drawers)],
        'default()' => [static fn(RepeatableEntry $entry, Closure $products): RepeatableEntry => $entry->default(static fn(): array => $products())],
    ])->with(['in an open modal' => [true], 'by a click' => [false]]);

    it('runs nothing for a default item that is gone where its key is spelled as that of a record stored since', function (): void {
        // The page's record and the stored one share their number, so nothing but the item's key tells them apart.
        $this->seed(new Cabinet(), new Cabinet(), $this->cabinet = new Cabinet());
        $ran = new ArrayObject();
        $tester = ($this->page)(static fn(): array => [
            RepeatableEntry::make('drawers')->default(['record-4' => ['label' => 'Default']])->components([
                TextEntry::make('label')->suffixAction(Action::make('mark')->action(static function (TextEntry $component) use ($ran): void {
                    $ran[] = $component->getState();
                })),
            ]),
        ]);
        $context = json_decode((string) $tester->render()->crawler()->filter(ActionsSelectors::trigger('mark'))->attr('data-live-context-param'), true, flags: JSON_THROW_ON_ERROR);
        $cabinet = $this->reload($this->cabinet);
        $cabinet->addDrawer($drawer = new CabinetDrawer('Stored'));
        $this->entityManager()->flush();
        $tester->call('mountAction', ['name' => 'mark', 'context' => $context]);

        expect([$this->cabinet->id, $drawer->id])->toBe([4, 4])
            ->and($tester->render()->crawler())->toContainElement(Selectors::TEXT_ITEM, 'Stored')
            ->and($ran)->toHaveCount(0);
    });

    it('runs nothing for an item that is gone where the key it had in its list is spelled as the one of another', function (Closure $before, Closure $after): void {
        $ran = new ArrayObject();
        $isGone = false;
        $tester = ($this->page)(static function () use ($before, $after, $ran, &$isGone): array {
            return [
                RepeatableEntry::make('items')
                    ->state(static fn(Cabinet $record): array => $isGone ? $after($record->drawers[0]) : $before())
                    ->components([
                        TextEntry::make('label')->suffixAction(Action::make('mark')->action(static function (TextEntry $component) use ($ran): void {
                            $ran[] = $component->getState();
                        })),
                    ]),
            ];
        });
        $context = json_decode((string) $tester->render()->crawler()->filter('button[data-live-name-param="mark"]')->attr('data-live-context-param'), true, flags: JSON_THROW_ON_ERROR);
        $tester->call('mountAction', ['name' => 'mark', 'context' => $context]);

        expect($ran->getArrayCopy())->toBe(['Gone']);

        $isGone = true;
        $tester->call('mountAction', ['name' => 'mark', 'context' => $context]);

        expect($ran->getArrayCopy())->toBe(['Gone']);
    })->with([
        'a record' => [static fn(): array => ['Sylament~Tests~Fixtures~Entity~CabinetDrawer~record-1' => ['label' => 'Gone']], static fn(CabinetDrawer $top): array => [$top]],
        'a record given twice' => [static fn(): array => ['repeat-2-Sylament~Tests~Fixtures~Entity~CabinetDrawer~record-1' => ['label' => 'Gone']], static fn(CabinetDrawer $top): array => [$top, $top]],
        'a key no state path takes' => [static fn(): array => ['item-' . hash('sha256', 'a.b') => ['label' => 'Gone']], static fn(): array => ['a.b' => ['label' => 'Another']]],
        'a key a state path is stripped of' => [static fn(): array => ['a"' => ['label' => 'Gone']], static fn(): array => ['a' => ['label' => 'Another']]],
    ]);

    it('draws a record given twice as two items, the action of each heading its modal with its own', function (): void {
        $tester = ($this->page)(static fn(): array => [
            RepeatableEntry::make('drawers')->components([
                RepeatableEntry::make('pair')
                    ->state(static fn(CabinetDrawer $record): array => [$record->dividers[0], $record->dividers[1], $record->dividers[0]])
                    ->components([
                        TextEntry::make('label')->suffixAction(Action::make('inspect')->modalHeading(static fn(CabinetDivider $record, TextEntry $component): string => "{$record->label} at {$component->getKey()}")->schema([TextEntry::make('label')])),
                    ]),
            ]),
        ]);

        expect($tester->render()->crawler()->filter(Selectors::TEXT_ITEM)->extract(['_text']))->toBe([
            'Top left', 'Top right', 'Top left',
            'Middle left', 'Middle right', 'Middle left',
            'Bottom left', 'Bottom right', 'Bottom left',
        ]);

        $divider = 'Sylament~Tests~Fixtures~Entity~CabinetDivider~record';

        foreach (["{$divider}-3" => 'Middle left', "{$divider}-4" => 'Middle right', "repeat-2-{$divider}-3" => 'Middle left'] as $key => $label) {
            $modal = $tester->mountAction(TestAction::make('inspect')->schemaComponent("drawers.record-2.pair.{$key}.label", schema: 'card'))->render()->crawler();

            expect($modal)->toContainElement(SupportSelectors::MODAL_HEADING, "{$label} at card.drawers.record-2.pair.{$key}.label")
                ->toContainElement(SupportSelectors::OPEN_MODAL . ' ' . Selectors::TEXT_ITEM, $label);

            $tester->unmountAction();
        }
    });

    it('runs the action of an item inside an item on its own record beside the one it was opened under', function (): void {
        $ran = new ArrayObject();
        $tester = ($this->page)(static fn(): array => [
            RepeatableEntry::make('drawers')->components([
                RepeatableEntry::make('dividers')->components([
                    TextEntry::make('label')->suffixAction(Action::make('mark')->requiresConfirmation()->action(static function (CabinetDivider $record, TextEntry $component) use ($ran): void {
                        $outer = $component->getContainer()->getParentComponent()?->getRecord();
                        $ran[] = [$record->label, $outer instanceof CabinetDrawer ? $outer->label : null];
                    })),
                ]),
            ]),
        ])->mountAction(TestAction::make('mark')->schemaComponent('drawers.record-2.dividers.record-4.label', schema: 'card'));

        foreach ([$this->cabinet->drawers[0], $this->cabinet->drawers[1]->dividers[0]] as $earlier) {
            $this->entityManager()->remove($this->reload($earlier));
        }

        $this->entityManager()->flush();
        $tester->callMountedAction();

        expect($ran->getArrayCopy())->toBe([['Middle right', 'Middle']]);
    });

    it('drops an item its action deletes from the same response, each other one keeping the id it is morphed by', function (): void {
        $tester = ($this->page)(fn(): array => [
            RepeatableEntry::make('drawers')->components([
                TextEntry::make('label')->suffixAction(Action::make('discard')->action(function (CabinetDrawer $record): void {
                    $record->cabinet?->removeDrawer($record);
                    $this->entityManager()->flush();
                })),
            ]),
        ]);
        $ids = fn(): array => $tester->render()->crawler()->filter(Selectors::REPEATABLE_ITEM)->extract(['id']);
        [$top, $middle, $bottom] = $ids();

        $tester->callAction(TestAction::make('discard')->schemaComponent('drawers.record-2.label', schema: 'card'));

        expect($tester->render()->crawler()->filter(Selectors::TEXT_ITEM)->extract(['_text']))->toBe(['Top', 'Bottom'])
            ->and($ids())->toBe([$top, $bottom])
            ->and(array_unique([$top, $middle, $bottom]))->toHaveCount(3)
            ->and($top)->toEndWith('.card.drawers.record-1');
    });

    it('shows what an action changed in items that are no records, in the response of the action', function (Closure $toItem): void {
        $tester = ($this->page)(static fn(): array => [
            RepeatableEntry::make('items')
                ->state(static fn(Cabinet $record): array => [$toItem($record->details['code'])])
                ->components([
                    TextEntry::make('code')->suffixAction(Action::make('recode')->action(static function (Cabinet $record): void {
                        $record->details = ['code' => '0815'];
                    })->record(static fn(TextEntry $component): mixed => $component->getRootContainer()->getRecord())),
                ]),
        ]);

        expect($tester->render()->crawler())->toContainElement(Selectors::TEXT_ITEM, '4711')
            ->and($tester->callAction(TestAction::make('recode')->schemaComponent('items.0.code', schema: 'card'))->render()->crawler())->toContainElement(Selectors::TEXT_ITEM, '0815');
    })->with([
        'arrays' => [static fn(string $code): array => ['code' => $code]],
        'objects' => [static fn(string $code): object => (object) ['code' => $code]],
    ]);

    it('runs the statement of a list that queries once on a page load and on a live request, and once more to find an action of an item', function (): void {
        $tester = ($this->page)(static fn(): array => [
            RepeatableEntry::make('drawers')
                ->state(static fn(Cabinet $record): Collection => $record->drawers->matching(Criteria::create(true)->where(Criteria::expr()->neq('label', 'Hidden'))))
                ->components([TextEntry::make('label')->suffixAction(Action::make('mark')->action(static fn(): null => null))]),
            Wizard::make([Step::make('More')->components(['A wizard asks for the keys of what stands before it.'])]),
        ]);
        $queries = fn(): array => array_filter($this->statementsRun(), static fn(string $sql): bool => str_contains($sql, 'FROM CabinetDrawer'));

        expect($tester->render()->crawler()->filter(Selectors::TEXT_ITEM))->toHaveCount(3)
            ->and($queries())->toHaveCount(1)
            ->and($tester->refresh()->render()->crawler()->filter(Selectors::TEXT_ITEM))->toHaveCount(3)
            ->and($queries())->toHaveCount(1);

        $tester->callAction(TestAction::make('mark')->schemaComponent('drawers.Sylament~Tests~Fixtures~Entity~CabinetDrawer~record-1.label', schema: 'card'));

        expect($queries())->toHaveCount(2);
    });

    it('runs one statement for its list and one for each related record its items show that is not loaded', function (): void {
        $larder = new Larder('Cellar');
        $suppliers = array_map(static fn(int $number): Product => new Product("Supplier {$number}"), range(1, 10));

        foreach ($suppliers as $supplier) {
            $larder->addJar(new LarderJar("Of {$supplier->name}", supplier: $supplier));
        }

        $this->seed(...$suppliers, ...[$larder]);
        $tester = ($this->page)(fn(): array => [
            RepeatableEntry::make('jars')
                ->state(fn(): ?Collection => $this->entityManager()->find(Larder::class, $larder->id)?->jars)
                ->components([TextEntry::make('label'), TextEntry::make('supplier.name')]),
        ]);
        $statements = fn(string $table): int => count(array_filter($this->statementsRun(), static fn(string $sql): bool => str_contains($sql, "FROM {$table} ")));

        foreach (['load', 'live request'] as $request) {
            $items = ($request === 'load' ? $tester : $tester->refresh())->render()->crawler()->filter(Selectors::TEXT_ITEM);

            expect($items)->toHaveCount(20)
                ->and([$statements('LarderJar'), $statements('Product')])->toBe([1, 10]);
        }
    });

    it('runs no statement in a section that is hidden, and sends the browser nothing of its items', function (): void {
        $list = static fn(): RepeatableEntry => RepeatableEntry::make('drawers')->components([TextEntry::make('label')]);
        $isHidden = true;
        $tester = ($this->page)(static function () use ($list, &$isHidden): array {
            return [Section::make('Drawers')->hidden($isHidden)->components([$list()])];
        });
        $queries = fn(): array => array_filter($this->statementsRun(), static fn(string $sql): bool => str_contains($sql, 'FROM CabinetDrawer'));

        $tester->render();

        expect($queries())->toBe([]);

        $tester->refresh();

        expect($queries())->toBe([]);

        $isHidden = false;
        $crawler = $tester->refresh()->render()->crawler();

        expect($crawler->filter(Selectors::TEXT_ITEM)->extract(['_text']))->toBe(['Top', 'Middle', 'Bottom'])
            ->and(json_encode($this::liveProps($crawler), JSON_THROW_ON_ERROR))->not->toContain('Middle');
    });
});

describe('in a form', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['code' => '4711', 'parts' => [['name' => 'Hinge', 'sizes' => [['size' => 'Small']]], ['name' => 'Knob']], 'untouched' => 'kept']);
        $this->cabinet->addDrawer($top = new CabinetDrawer('Top', ['code' => 'T1']));
        $this->cabinet->addDrawer(new CabinetDrawer('Bottom', ['code' => 'B1']));
        $top->addDivider(new CabinetDivider('Left'));
        $this->seed($this->cabinet);
        $tables = ['Cabinet', 'CabinetDrawer', 'CabinetDivider'];
        $this->rows = fn(): array => array_map(fn(string $table): array => $this->entityManager()->getConnection()->fetchAllAssociative("SELECT * FROM {$table} ORDER BY id"), array_combine($tables, $tables));
        $this->restore = function (array $rows) use ($tables): void {
            foreach (array_reverse($tables) as $table) {
                $this->entityManager()->getConnection()->executeStatement("DELETE FROM {$table}");
            }

            foreach ($tables as $table) {
                array_map(fn(array $row): int|string => $this->entityManager()->getConnection()->insert($table, $row), $rows[$table]);
            }

            $this->entityManager()->clear();
        };
    });

    it('sends and saves exactly what the form without it does', function (Closure $entry, bool $isEdited): void {
        $outcome = function (bool $withEntry) use ($entry, $isEdited): array {
            CabinetLayoutForm::layOut(static fn(): array => [
                ...($withEntry ? [$entry()] : []),
                TextInput::make('details.code'),
                Group::make(static fn(Get $get): array => $get('details.code') === '4711' ? [TextInput::make('details.shelf')] : []),
                Repeater::make('drawers')->relationship()->components([
                    TextInput::make('label'),
                    ...($withEntry ? [RepeatableEntry::make('dividers')->components([TextEntry::make('label')])] : []),
                ]),
            ]);
            $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();
            $props = [$tester->component()->data, $tester->component()->oldState];

            if ($isEdited) {
                $tester->set('data.details.code', '4711 b')->set('data.drawers.record-1.label', 'Upper');
            }

            $tester->call('save');

            return [$props, $tester->component()->data, $tester->component()->oldState, ($this->rows)()];
        };

        $stored = ($this->rows)();
        $without = $outcome(false);
        ($this->restore)($stored);

        expect($outcome(true))->toBe($without);
    })->with([
        'over the relation a repeater edits' => [static fn(): RepeatableEntry => RepeatableEntry::make('drawers')->components([TextEntry::make('label'), RepeatableEntry::make('dividers')->components([TextEntry::make('label')])])],
        'over a list of a JSON column' => [static fn(): RepeatableEntry => RepeatableEntry::make('details.parts')->components([TextEntry::make('name')])],
        'in a section of its own' => [static fn(): Section => Section::make('Parts')->statePath('details')->components([RepeatableEntry::make('parts')->components([TextEntry::make('name')])])],
    ])->with(['untouched' => [false], 'edited' => [true]]);

    it('reads its list once for a page load, a change and a save, wherever it stands in the form', function (): void {
        $reads = new ArrayObject();
        $list = static fn(string $place): RepeatableEntry => RepeatableEntry::make('dividers')
            ->state(static function () use ($reads, $place): array {
                $reads[] = $place;

                return [['label' => 'Left']];
            })
            ->components([TextEntry::make('label')]);
        CabinetLayoutForm::layOut(static fn(): array => [
            $list('the form'),
            TextInput::make('details.code')->live()->afterStateUpdated(static fn(Set $set): mixed => $set('details.shelf', 'C3')),
            Group::make(static fn(Get $get): array => [TextInput::make('details.shelf'), Group::make([$list('a chosen group')])]),
            Group::make([$list('a path')])->statePath('details'),
            Group::make([TextInput::make('size'), $list('a nullable branch')])->statePath('details.latch')->nullWhenBlank(),
            Section::make('Lock')->relationship('lock')->components([TextInput::make('kind'), $list('a relationship')]),
            Repeater::make('drawers')->relationship()->components([TextInput::make('label'), $list('a repeater item')]),
        ]);
        $readsOnce = ['the form' => 1, 'a chosen group' => 1, 'a path' => 1, 'a nullable branch' => 1, 'a relationship' => 1, 'a repeater item' => 2];
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id]);

        foreach (['render', 'change', 'save'] as $request) {
            $reads->exchangeArray([]);
            match ($request) {
                'render' => $tester->render(),
                'change' => $tester->set('data.details.code', '0815'),
                'save' => $tester->call('save'),
            };

            expect(array_count_values($reads->getArrayCopy()))->toBe($readsOnce, "The reads of the {$request} request.");
        }

        expect($this->reload($this->cabinet)->details['shelf'])->toBe('C3');
    });

    it('shows the live value of the repeater item it stands in, follows what a field sets, and saves nothing', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('details.parts')->components([
                TextInput::make('name')->live()->afterStateUpdated(static fn(Set $set, string $state): mixed => $set('sizes', [['size' => "{$state} small"], ['size' => "{$state} large"]])),
                RepeatableEntry::make('sizes')->components([
                    TextEntry::make('size')->hint(static fn(TextEntry $component): string => $component->isConstantStateFromRawState() ? 'As typed' : 'As given'),
                ]),
            ]),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();
        $item = array_key_first($tester->component()->data['details']['parts']);

        $shown = fn(): array => $tester->render()->crawler()->filter(Selectors::REPEATABLE_ITEM)->each(static fn(Crawler $size): string => $size->text());

        expect($shown())->toBe(['Size As typed Small']);

        $tester->set("data.details.parts.{$item}.sizes", [['size' => 'Medium'], ['size' => 'Wide']]);

        expect($shown())->toBe(['Size As typed Medium', 'Size As typed Wide']);

        $tester->set("data.details.parts.{$item}.sizes", 'Not a list');

        expect($shown())->toBe([]);

        $tester->set("data.details.parts.{$item}.name", 'Latch');

        expect($shown())->toBe(['Size As given Latch small', 'Size As given Latch large']);

        $tester->call('save');

        expect(array_column($this->reload($this->cabinet)->details['parts'], 'name'))->toBe(['Latch', 'Knob'])
            ->and(json_encode($this->reload($this->cabinet)->details, JSON_THROW_ON_ERROR))->not->toContain('Latch small');
    });

    it('keeps no form from saving over a field in an item, which it neither fills nor saves', function (): void {
        $schema = $this->validatingRecordMappingHost()
            ->mapping(
                TextInput::make('details.code'),
                RepeatableEntry::make('drawers')->components([TextInput::make('label')->required(), TextInput::make('note')->required()]),
                Group::make([RepeatableEntry::make('parts')->state([['name' => 'Hinge']])->components([TextInput::make('name')->required()])])->statePath('lock'),
            )
            ->record($this->cabinet)
            ->fill($this->cabinet);

        expect($schema->getRawState())->toBe(['details' => ['code' => '4711']])
            ->and($schema->getData())->toBe($this->cabinet)
            ->and($this->cabinet->drawers[0]->label)->toBe('Top');
    });

    it('leaves a field in a slot of its own as any entry does, drawn and unsaved', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            RepeatableEntry::make('details.parts')->components([TextEntry::make('name')])->belowContent(TextInput::make('note')),
            TextInput::make('details.code'),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id]);
        $stored = $this->reload($this->cabinet)->details;

        expect($tester->render()->crawler()->filter('input'))->toHaveCount(2);

        $tester->set('data.details.parts.note', 'Typed')->call('save');

        expect($this->reload($this->cabinet)->details)->toEqual($stored);
    });

    it('answers what an item shows to a closure that chooses a field by it as the form is filled', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            RepeatableEntry::make('drawers')->components([TextEntry::make('label')]),
            Group::make(static fn(Get $get): array => $get('drawers.record-1.label') === 'Top' ? [TextInput::make('details.code')] : []),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect($tester->component()->data)->toBe(['details' => ['code' => '4711']]);
    });
});
