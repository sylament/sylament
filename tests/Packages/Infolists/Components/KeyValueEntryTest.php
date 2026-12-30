<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Sylament\Infolists\Components\KeyValueEntry;
use Sylament\Schemas\Schema;
use Sylament\Support\Enums\TextSize;
use Sylament\Tests\Fixtures\Forms\PlainSuit;
use Sylament\Tests\Fixtures\Forms\SelfTranslatedStatus;
use Sylament\Tests\Fixtures\Forms\TranslatedStatus;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\TranslatableMessage;
use Twig\Error\RuntimeError;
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
        'an empty Traversable' => [new ArrayObject()],
        'an empty stdClass' => [new stdClass()],
    ]);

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
        'a nested array' => [['a' => 'é/1', 'b' => [true, null]], '{"a":"é/1","b":[true,null]}'],
        'a Doctrine collection' => [new ArrayCollection(['a' => 1]), '{"a":1}'],
        'an array of what JSON cannot hold' => [[NAN, PlainSuit::Spades], 'array'],
        'a string that is no UTF-8 inside an array' => [["a\xB1"], "[\"a\u{FFFD}\"]"],
    ]);

    it("prints a date in the default date-time format of its schema, in the application's time zone", function () use ($rows): void {
        $render = $this->renderViewComponent(Schema::make()
            ->defaultDateTimeDisplayFormat('d.m.Y H:i')
            ->record(['meta' => ['at' => new DateTimeImmutable('2024-01-05 13:04:05 +02:00')]])
            ->components([KeyValueEntry::make('meta')]));

        expect($rows($render))->toBe([['at', '05.01.2024 11:04']]);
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

    it('refuses a state that holds no pairs, naming itself, the type and the fix', function (mixed $state, string $type): void {
        expect(fn(): mixed => $this->renderEntry(KeyValueEntry::make('meta')->state($state)))
            ->toThrow(RuntimeError::class, "The state of entry [meta] must be an array, a Traversable or a stdClass of pairs; {$type} given. Give it the pairs with state().");
    })->with([
        'a string' => ['{"wood":"oak"}', 'string'],
        'zero' => [0, 'int'],
        'an object' => [new DateTimeImmutable(), 'DateTimeImmutable'],
    ]);
});

describe('the table', function (): void {
    it('takes the extra attributes of the entry, and its empty tooltip only while there is no pair', function (): void {
        $entry = static fn(): KeyValueEntry => KeyValueEntry::make('meta')
            ->extraAttributes(['data-kind' => 'meta'])
            ->emptyTooltip(new Markup('<em>Nothing</em> yet', 'UTF-8'));

        expect($this->renderEntry($entry(), ['meta' => []])->filter('table[data-kind="meta"]')->attr('title'))->toBe('Nothing yet')
            ->and($this->renderEntry($entry(), ['meta' => ['wood' => 'oak']])->filter('table[data-kind="meta"]')->attr('title'))->toBeNull();
    });
});
