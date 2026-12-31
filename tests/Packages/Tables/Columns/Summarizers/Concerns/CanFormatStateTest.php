<?php

declare(strict_types=1);

use Sylament\Tables\Columns\Summarizers\Range;
use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\Summarizers\Summarizer;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Forms\DeliveryMode;
use Sylament\Tests\Fixtures\Forms\SelfTranslatedStatus;
use Sylament\Tests\Fixtures\Forms\TranslatedStatus;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Symfony\Component\Translation\t;

describe('money and numbers', function (): void {
    it('prints money in the currency and locale it is given, divided and rounded as told, and a figure that is no number as it is', function (Closure $summarizer, string $printed): void {
        expect($this->renderSummarizer($summarizer()))->toContainElement(Selectors::summarizerFigure('text'), $printed);
    })->with([
        'dollars' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.5)->money('USD', locale: 'en_US'), '$1,234.50'],
        'cents divided into euros' => [fn(): Summarizer => Summarizer::make()->using(static fn(): int => 123450)->money('EUR', divideBy: 100, locale: 'de_DE'), "1.234,50\u{a0}€"],
        'whole dollars' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.56)->money('USD', locale: 'en_US', decimalPlaces: 0), '$1,235'],
        'a figure that is no number' => [fn(): Summarizer => Summarizer::make()->using(static fn(): string => 'n/a')->money('USD', locale: 'en_US'), 'n/a'],
    ]);

    it('prints a number to at most the places it is given, in the locale it is given', function (): void {
        expect($this->renderSummarizer(Summarizer::make()->using(static fn(): float => 1234.56)->numeric(maxDecimalPlaces: 1, locale: 'en_US')))
            ->toContainElement(Selectors::summarizerFigure('text'), '1,234.6');
    });

    it('treats an explicit null separator as passed and only the omitted one as the default', function (Closure $summarizer, string $printed): void {
        expect($this->renderSummarizer($summarizer()))->toContainElement(Selectors::summarizerFigure('text'), $printed);
    })->with([
        'omitted, so the locale separates' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.5)->numeric(2, locale: 'de_DE'), '1.234,50'],
        'null, so number_format() separates' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.5)->numeric(2, null, null, locale: 'de_DE'), '1,234.50'],
        'explicit' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.5)->numeric(2, ',', ' ', locale: 'en_US'), '1 234,50'],
    ]);
    it('keeps the decimals of a figure it separates without decimalPlaces, to maxDecimalPlaces when given, and ignores maxDecimalPlaces beside decimalPlaces', function (Closure $summarizer, string $printed): void {
        expect($this->renderSummarizer($summarizer()))->toContainElement(Selectors::summarizerFigure('text'), $printed);
    })->with([
        'no places given' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.5)->numeric(decimalSeparator: ',', thousandsSeparator: '.'), '1.234,5'],
        'capped by maxDecimalPlaces' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.56)->numeric(decimalSeparator: ',', thousandsSeparator: '.', maxDecimalPlaces: 1), '1.234,6'],
        'maxDecimalPlaces ignored beside decimalPlaces' => [fn(): Summarizer => Summarizer::make()->using(static fn(): float => 1234.56)->numeric(decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.', maxDecimalPlaces: 0), '1.234,56'],
    ]);
});

describe('the text around the figure', function (): void {
    it('escapes a text prefix and suffix, and the figure beside a markup one', function (): void {
        $plain = $this->renderSummarizer(Summarizer::make()->using(static fn(): string => '<3')->prefix('<b>')->suffix(' jars'))->filter(Selectors::summarizerFigure('text'));
        $marked = $this->renderSummarizer(Summarizer::make()->using(static fn(): string => '<3')->prefix(new Markup('<i>about</i> ', 'UTF-8')))->filter(Selectors::summarizerFigure('text'));

        expect($plain->text())->toBe('<b><3 jars')
            ->and($plain->filter('b'))->toHaveCount(0)
            ->and($marked->text())->toBe('about <3')
            ->and($marked->filter('i'))->toHaveCount(1);
    });

    it('cuts a long figure to its limit, ending it as told', function (): void {
        expect($this->renderSummarizer(Summarizer::make()->using(static fn(): string => 'Blackcurrant')->limit(5, end: '…')))->toContainElement(Selectors::summarizerFigure('text'), 'Black…');
    });

    it('prints its placeholder for a figure that comes out blank', function (Closure $figure): void {
        expect($this->renderSummarizer(Summarizer::make()->using($figure)->placeholder('Nothing yet')))->toContainElement(Selectors::summarizerFigure('text'), 'Nothing yet');
    })->with([
        'no figure' => [static fn(): null => null],
        'a blank one' => [static fn(): string => '  '],
    ]);

    it('prints its placeholder, not the affix alone, for a figure over nothing', function (): void {
        $empty = $this->entityManager()->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar')->where('jar.position < 0');

        expect($this->renderSummarizer(Sum::make()->prefix('€')->suffix(' kg')->placeholder('None'), 'position', $empty))->toContainElement(Selectors::summarizerFigure('text'), 'None');
    });

    it('prints an enum by the label it gives itself, its markup kept, and an enum with none by its backing value', function (): void {
        $figure = fn(mixed $state): Crawler => $this->renderSummarizer(Summarizer::make()->using(static fn(): mixed => $state))->filter(Selectors::summarizerFigure('text'));

        expect($figure(DeliveryMode::Standard)->text())->toBe('Standard delivery')
            ->and($figure(DeliveryMode::Express)->text())->toBe('Express delivery')
            ->and($figure(DeliveryMode::Express)->filter('b')->text())->toBe('Express')
            ->and($figure(TranslatedStatus::Draft)->text())->toBe('Draft (translated)')
            ->and($figure(JarSeal::Wax)->text())->toBe('wax');
    });
});

describe('markup', function (): void {
    it('sanitizes an html figure, and converts a markdown one first', function (): void {
        $html = $this->renderSummarizer(Summarizer::make()->using(static fn(): string => '<b>Full</b><script>alert(1)</script>')->html())->filter(Selectors::summarizerFigure('text'));
        $markdown = $this->renderSummarizer(Summarizer::make()->using(static fn(): string => '**Full** shelf')->markdown())->filter(Selectors::summarizerFigure('text'));

        expect($html->filter('b')->text())->toBe('Full')
            ->and($html->filter('script'))->toHaveCount(0)
            ->and($markdown->filter('strong')->text())->toBe('Full')
            ->and($markdown->text())->toBe('Full shelf');
    });
});

it('hands its figure to formatStateUsing() alone, and its other closures no state', function (): void {
    $summarizer = Summarizer::make()->using(static fn(): int => 12)
        ->money('USD', divideBy: static fn(mixed $state): int => $state === null ? 1 : 100, locale: 'en_US')
        ->prefix(static fn(mixed $state): string => get_debug_type($state) . ' ');

    expect($this->renderSummarizer($summarizer))->toContainElement(Selectors::summarizerFigure('text'), 'null $12.00')
        ->and($this->renderSummarizer(Summarizer::make()->using(static fn(): int => 12)->formatStateUsing(static fn(int $state): string => "{$state} jars")))
        ->toContainElement(Selectors::summarizerFigure('text'), '12 jars');
});

it('hands a range its pair whole, through its closure and past its affixes', function (): void {
    $crawler = $this->renderSummarizer(Range::make()->using(static fn(): array => [1, 9])->prefix('#')->formatStateUsing(static fn(array $state): array => array_map(static fn(int $end): string => "{$end} jars", $state)));

    expect($crawler)->toContainElement(Selectors::summarizerFigure('range'), '1 jars - 9 jars');
});

it('refuses a figure it cannot print, naming its class', function (): void {
    expect(fn(): Crawler => $this->renderSummarizer(Sum::make()->using(static fn(): stdClass => new stdClass())))
        ->toThrow(LogicException::class, 'State of summarizer [' . Sum::class . '] must be stringable; stdClass given.');
});

describe('messages', function (): void {
    it('prints a message the state is, an enum that is a message itself, and a placeholder given as a message for a blank figure, in their translation', function (): void {
        $figure = fn(Summarizer $summarizer): Crawler => $this->renderSummarizer($summarizer)->filter(Selectors::summarizerFigure('text'));

        expect($figure(Summarizer::make()->using(static fn(): TranslatableInterface => t('column.state', [], 'fixtures-tables')))->text())->toBe('Pickled (translated)')
            ->and($figure(Summarizer::make()->using(static fn(): SelfTranslatedStatus => SelfTranslatedStatus::Deleted))->text())->toBe('Deleted (translated)')
            ->and($figure(Summarizer::make()->using(static fn(): null => null)->placeholder(t('column.state', [], 'fixtures-tables')))->text())->toBe('Pickled (translated)');
    });
});
