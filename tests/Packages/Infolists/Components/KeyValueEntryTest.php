<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\KeyValueEntry;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Support\Enums\TextSize;
use Sylament\Support\Twig\Template;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Forms\DeliveryMode;
use Sylament\Tests\Fixtures\Forms\PlainSuit;
use Sylament\Tests\Fixtures\Forms\SelfTranslatedStatus;
use Sylament\Tests\Fixtures\Forms\TranslatedStatus;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\TranslatableMessage;
use Twig\Markup;

/**
 * The cells of each row of the table's body.
 */
$rows = static fn(Crawler $render): array => $render->filter('table tbody tr')->each(
    static fn(Crawler $row): array => $row->filter('th, td')->each(static fn(Crawler $cell): string => $cell->text()),
);

describe('what it shows', function () use ($rows): void {
    it('draws each pair as a row of a table, under a header for the keys and one for the values', function () use ($rows): void {
        $render = $this->renderEntry(KeyValueEntry::make('meta'), ['meta' => ['wood' => 'oak', 'drawers' => 2]]);

        expect($rows($render))->toBe([['wood', 'oak'], ['drawers', '2']])
            ->and($render->filter('table thead th[scope="col"]')->each(static fn(Crawler $th): string => $th->text()))->toBe(['Key', 'Value'])
            ->and($render->filter('table tbody th[scope="row"]')->each(static fn(Crawler $th): string => $th->text()))->toBe(['wood', 'drawers'])
            ->and($render)->toContainElement(Selectors::LABEL, 'Meta')
            ->toContainElement(Selectors::content() . ' table');
    });

    it('takes the pairs of a list, of a Traversable and of a JSON object read as a stdClass', function (mixed $state, array $expected) use ($rows): void {
        expect($rows($this->renderEntry(KeyValueEntry::make('meta')->state($state))))->toBe($expected);
    })->with([
        'a list' => [['oak', null, 'ash'], [['0', 'oak'], ['1', ''], ['2', 'ash']]],
        'an ArrayIterator' => [new ArrayIterator(['wood' => 'oak']), [['wood', 'oak']]],
        'an IteratorAggregate' => [new ArrayObject(['wood' => 'oak']), [['wood', 'oak']]],
        'a generator that repeats a key' => [static fn(): Generator => (static function (): Generator {
            yield 'wood' => 'oak';
            yield 'wood' => 'ash';
        })(), [['0', 'oak'], ['1', 'ash']]],
        'a stdClass' => [json_decode('{"wood":"oak","size":{"h":1}}'), [['wood', 'oak'], ['size', '{"h":1}']]],
        'an aggregate keyed by an enum' => [new class implements IteratorAggregate {
            public function getIterator(): Generator
            {
                yield TranslatedStatus::Draft => 'oak';
            }
        }, [['Draft (translated)', 'oak']]],
    ]);

    it('heads its columns with its own labels', function (): void {
        $render = $this->renderEntry(
            KeyValueEntry::make('meta')
                ->keyLabel(static fn(KeyValueEntry $component): string => ucfirst($component->getName()) . ' name')
                ->valueLabel(new TranslatableMessage('self_status.archived', domain: 'fixtures-forms')),
            ['meta' => ['wood' => 'oak']],
        );

        expect($render->filter('table thead th')->each(static fn(Crawler $th): string => $th->text()))->toBe(['Meta name', 'Archived (translated)']);
    });

    it('shows its placeholder in a row across both columns where there is no pair', function (mixed $state) use ($rows): void {
        $render = $this->renderEntry(KeyValueEntry::make('meta')->state($state));
        $replaced = $this->renderEntry(KeyValueEntry::make('meta')->state($state)->placeholder('Nothing recorded'));

        expect($rows($render))->toBe([['No entries']])
            ->and($render->filter('table tbody td[colspan="2"]' . Selectors::PLACEHOLDER))->toHaveCount(1)
            ->and($rows($replaced))->toBe([['Nothing recorded']]);
    })->with([
        'an empty array' => [[]],
        'null' => [null],
        'an empty string' => [''],
        'a blank string' => ['   '],
        'an empty Traversable' => [new ArrayObject()],
        'an empty stdClass' => [new stdClass()],
    ]);

    it('shows its placeholder for a blank default', function () use ($rows): void {
        expect($rows($this->renderEntry(KeyValueEntry::make('meta')->state(null)->default(' '))))->toBe([['No entries']]);
    });

    it('prints each value as what it is', function (mixed $value, string $shown) use ($rows): void {
        expect($rows($this->renderEntry(KeyValueEntry::make('meta'), ['meta' => ['is' => $value]])))->toBe([['is', $shown]]);
    })->with([
        'null' => [null, ''],
        'an empty string' => ['', ''],
        'zero' => [0, '0'],
        'a float' => [1.5, '1.5'],
        'true' => [true, 'true'],
        'false' => [false, 'false'],
        'an enum with a label' => [TranslatedStatus::Draft, 'Draft (translated)'],
        'an enum that is a message' => [SelfTranslatedStatus::Archived, 'Archived (translated)'],
        'a message' => [new TranslatableMessage('self_status.deleted', domain: 'fixtures-forms'), 'Deleted (translated)'],
        'a backed enum without a label' => [TextSize::Large, 'lg'],
        'a pure enum' => [PlainSuit::Hearts, 'Hearts'],
        'a date' => [new DateTimeImmutable('2024-01-05 13:04:05'), 'Jan 5, 2024 13:04:05'],
        'a nested array' => [['a' => 'é/1', 'b' => [true, null, 1.5]], '{"a":"é/1","b":[true,null,1.5]}'],
        'a Doctrine collection' => [new ArrayCollection(['a' => 1]), '{"a":1}'],
        'an iterator' => [new ArrayIterator(['a' => 1]), '{"a":1}'],
        'not a number' => [NAN, 'NAN'],
        'infinity' => [-INF, '-INF'],
        'a string that is no UTF-8 inside an array' => [["a\xB1"], "[\"a\u{FFFD}\"]"],
        'what JSON has no word for, nested' => [[NAN, INF, PlainSuit::Spades], '["NAN","INF","Spades"]'],
        'enums, nested' => [[TranslatedStatus::Draft, TextSize::Large], '["Draft (translated)","lg"]'],
        'a date, nested' => [['at' => new DateTimeImmutable('2024-01-05 13:04:05')], '{"at":"Jan 5, 2024 13:04:05"}'],
        'a message, markup and a string object, nested' => [
            [new TranslatableMessage('self_status.deleted', domain: 'fixtures-forms'), new Markup('<b>oak</b>', 'UTF-8'), new class implements Stringable {
                public function __toString(): string
                {
                    return 'ash';
                }
            }],
            '["Deleted (translated)","<b>oak</b>","ash"]',
        ],
        'a generator that repeats a key' => [[(static function (): Generator {
            yield 'a' => 1;
            yield 'a' => 2;
        })()], '[[1,2]]'],
        'an aggregate keyed by an enum' => [new class implements IteratorAggregate {
            public function getIterator(): Generator
            {
                yield TranslatedStatus::Draft => 'oak';
            }
        }, '{"Draft (translated)":"oak"}'],
        'JSON objects, an empty one included' => [[json_decode('{"h":1}'), new stdClass()], '[{"h":1},{}]'],
        'an object that says what JSON it is' => [new class implements JsonSerializable {
            public string $secret = 'hidden';

            public function jsonSerialize(): array
            {
                return ['shown' => new DateTimeImmutable('2024-01-05 00:00:00')];
            }
        }, '{"shown":"Jan 5, 2024 00:00:00"}'],
        'a string object' => [new class implements Stringable {
            public function __toString(): string
            {
                return 'ash';
            }
        }, 'ash'],
        'an enum whose label is markup' => [DeliveryMode::Express, 'Express delivery'],
        'any other object' => [new CabinetDrawer('Top'), CabinetDrawer::class],
        'any other object, nested' => [[new CabinetDrawer('Top')], '["' . str_replace('\\', '\\\\', CabinetDrawer::class) . '"]'],
    ]);

    it("prints a date in the default date-time format of its schema, in the application's time zone", function () use ($rows): void {
        $timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Prague');

        try {
            $render = $this->renderViewComponent(Schema::make()
                ->defaultDateTimeDisplayFormat('d.m.Y H:i')
                ->record(['meta' => ['at' => new DateTimeImmutable('2024-01-05 13:04:05 +02:00')]])
                ->components([KeyValueEntry::make('meta')]));
        } finally {
            date_default_timezone_set($timezone);
        }

        expect($rows($render))->toBe([['at', '05.01.2024 12:04']]);
    });

    it('escapes what a key, a value and a nested value hold, and prints Markup as markup', function () use ($rows): void {
        $script = '<script>x()</script>';
        $render = $this->renderEntry(KeyValueEntry::make('meta'), ['meta' => [
            $script => $script,
            'nested' => [$script],
            'trusted' => new Markup('<b>oak</b>', 'UTF-8'),
        ]]);

        expect($render->filter('script'))->toHaveCount(0)
            ->and($rows($render))->toBe([[$script, $script], ['nested', "[\"{$script}\"]"], ['trusted', 'oak']])
            ->and($render->filter('table tbody b'))->toHaveCount(1);
    });

    it('draws a state that holds no pairs as one pair under the key 0, so a wrong field shows its value', function (mixed $state, string $shown) use ($rows): void {
        expect($rows($this->renderEntry(KeyValueEntry::make('meta')->state($state))))->toBe([['0', $shown]]);
    })->with([
        'a string' => ['{"wood":"oak"}', '{"wood":"oak"}'],
        'zero' => [0, '0'],
        'false' => [false, 'false'],
        'an object' => [new CabinetDrawer('Top'), CabinetDrawer::class],
    ]);

    it('prints an enum label that is markup as markup', function (): void {
        expect($this->renderEntry(KeyValueEntry::make('meta'), ['meta' => ['by' => DeliveryMode::Express]])->filter('table tbody b'))->toHaveCount(1);
    });

    it('ends a structure that holds itself with the type it stops at', function () use ($rows): void {
        $circle = new stdClass();
        $circle->self = $circle;

        $shown = $rows($this->renderEntry(KeyValueEntry::make('meta'), ['meta' => ['circle' => $circle]]))[0][1];

        expect($shown)->toStartWith('{"self":{"self":')->toContain('"stdClass"');
    });

    it("prints an entity among its pairs as its class, running no statement for its relations", function () use ($rows): void {
        $cabinet = new Cabinet(['code' => '4711']);
        $cabinet->addDrawer(new CabinetDrawer('Top'));
        $this->seed($cabinet);
        $stored = $this->reload($cabinet);
        $before = $this->statementsRun();

        expect($rows($this->renderEntry(KeyValueEntry::make('meta')->state(['cabinet' => $stored]))))->toBe([['cabinet', $stored::class]])
            ->and($this->statementsRun())->toBe($before);
    });

    it('evaluates its value label and renders a template as a label or a placeholder, a Markup one as markup', function (): void {
        $labeled = $this->renderEntry(KeyValueEntry::make('meta')
            ->keyLabel(new Template('@Fixtures/infolists/key-value-label.html.twig', ['word' => 'Wood']))
            ->valueLabel(static fn(): string => 'Amount'), ['meta' => ['oak' => 1]]);
        $empty = $this->renderEntry(KeyValueEntry::make('meta')->placeholder(new Markup('<b>Nothing</b>', 'UTF-8')), ['meta' => []]);

        expect($labeled->filter('table thead th')->each(static fn(Crawler $th): string => $th->text()))->toBe(['Wood', 'Amount'])
            ->and($empty->filter(Selectors::PLACEHOLDER . ' b'))->toHaveCount(1);
    });

    it('sets up its hint as every entry does, and hands its template what every component template receives', function (): void {
        $render = $this->renderEntry(KeyValueEntry::make('meta')
            ->template('@Fixtures/infolists/key-value-record.html.twig'), ['meta' => ['oak' => 1], 'name' => 'Cabinet']);

        expect($render)->toContainElement('strong', 'Cabinet 1')
            ->and($this->renderEntry(KeyValueEntry::make('meta')->hint('Read from the wood')))->toContainElement(Selectors::LABEL_COLUMN, 'Meta Read from the wood');
    });
});

describe('the table', function (): void {
    it('takes the extra attributes of the entry, and its empty tooltip only while there is no pair', function (): void {
        $entry = static fn(): KeyValueEntry => KeyValueEntry::make('meta')
            ->extraAttributes(['data-kind' => 'meta'])
            ->emptyTooltip(new Markup('<em>Nothing</em> yet', 'UTF-8'));

        expect($this->renderEntry($entry()->emptyTooltip('under <1 kg'), ['meta' => []])->filter('table')->attr('title'))->toBe('under <1 kg')
            ->and($this->renderEntry($entry(), ['meta' => []])->filter('table[data-kind="meta"]')->attr('title'))->toBe('Nothing yet')
            ->and($this->renderEntry($entry(), ['meta' => ['wood' => 'oak']])->filter('table[data-kind="meta"]')->attr('title'))->toBeNull();
    });
});

describe('the link', function (): void {
    it('is the whole table for a url() over the state, which reads the whole state, and leaves the action where it answers none', function (): void {
        $entry = static fn(): KeyValueEntry => KeyValueEntry::make('meta')
            ->url(static fn(array $state): ?string => $state === [] ? null : '/pairs/' . count($state))
            ->action(Action::make('open')->action(static fn(): null => null));

        expect($this->renderEntry($entry()->state(['oak' => 1, 'ash' => 2])))->toContainElement('a' . Selectors::content('[href="/pairs/2"]') . ' table')
            ->and($this->renderEntry($entry()->state(null)->default([])))->toContainElement('button' . Selectors::content() . ' table');
    });
});

describe('on a live page', function () use ($rows): void {
    it('draws what a browser writes into its state, whatever its shape, and never fails the request', function (Closure $layout, mixed $written, array $shown) use ($rows): void {
        $cabinet = new Cabinet(['items' => [['a' => 'a0', 'meta' => ['wood' => 'oak']]], 'details' => ['meta' => ['wood' => 'oak']]]);
        $this->seed($cabinet);
        CabinetLayoutForm::layOut($layout);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $cabinet->id]);
        $tester->render();
        $data = $tester->component()->data;
        $path = isset($data['details']['items']) ? 'data.details.items.' . array_key_first($data['details']['items']) . '.meta' : 'data.details.meta';

        $tester->set($path, $written)->refresh();

        expect($rows($tester->render()->crawler()))->toBe($shown);
    })->with([
        'a repeater item' => [static fn(): array => [Repeater::make('details.items')->components([TextInput::make('a'), KeyValueEntry::make('meta')])]],
        'a state() closure over $get' => [static fn(): array => [
            TextInput::make('details.meta'),
            KeyValueEntry::make('pairs')->state(static fn(Get $get): mixed => $get('details.meta')),
        ]],
    ])->with([
        'a string' => ['x', [['0', 'x']]],
        'a number' => [7, [['0', '7']]],
        'false' => [false, [['0', 'false']]],
        'pairs' => [['a' => 'b'], [['a', 'b']]],
    ]);
});
