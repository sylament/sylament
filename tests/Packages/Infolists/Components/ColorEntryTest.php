<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Sylament\Infolists\Components\ColorEntry;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

const COLOR_ENTRY = '.sy-in-color';

const SWATCH = '.sy-in-color-item';

describe('a swatch', function (): void {
    it('is named by its tooltip where one says something, zero included, else by its color', function (mixed $tooltip, string $name, ?string $title): void {
        $swatch = $this->renderEntry(ColorEntry::make('accent')->tooltip($tooltip), ['accent' => '#ff0000'])->filter(SWATCH);

        expect([$swatch->attr('aria-label'), $swatch->attr('title')])->toBe([$name, $title]);
    })->with([
        'zero' => ['0', '0', '0'],
        'a blank one' => [' ', '#ff0000', null],
        'markup of tags alone' => [new Twig\Markup('<br>', 'UTF-8'), '#ff0000', null],
    ]);

    it('is painted with each color and named by it, in a root that wraps', function (): void {
        $render = $this->renderEntry(ColorEntry::make('colors'), ['colors' => ['#ff0000', 'rgb(0, 0, 255)']]);

        expect($render->filter(COLOR_ENTRY . SupportSelectors::WRAPPED . ' ' . SWATCH . '[role="img"]')->extract(['aria-label', 'style']))->toBe([
            ['#ff0000', 'background-color: #ff0000'],
            ['rgb(0, 0, 255)', 'background-color: rgb(0, 0, 255)'],
        ])
            ->and($this->renderEntry(ColorEntry::make('colors')->wrap(false)->alignCenter()->extraAttributes(['data-kind' => 'brand']), ['colors' => ['#ff0000']])
                ->filter(COLOR_ENTRY . '[data-kind="brand"]' . SupportSelectors::align('center') . ':not(' . SupportSelectors::WRAPPED . ')'))->toHaveCount(1);
    });

    it('paints and announces nothing for a value that is no color', function (): void {
        $swatch = $this->renderEntry(ColorEntry::make('accent'), ['accent' => 'red;position:fixed'])->filter(SWATCH);

        expect($swatch)->toHaveCount(1)
            ->and([$swatch->attr('style'), $swatch->attr('role'), $swatch->attr('aria-label')])->toBe([null, null, null]);
    });

    it('is named by its tooltip, stripped of tags, a value that is no color included', function (string $color, ?string $style): void {
        $swatch = $this->renderEntry(ColorEntry::make('accent')->tooltip(new Markup('<b>Brand</b>', 'UTF-8')), ['accent' => $color])->filter(SWATCH);

        expect([$swatch->attr('role'), $swatch->attr('aria-label'), $swatch->attr('title'), $swatch->attr('style')])->toBe(['img', 'Brand', 'Brand', $style]);
    })->with([
        'a color' => ['#ff0000', 'background-color: #ff0000'],
        'no color' => ['red;position:fixed', null],
    ]);
});

describe('a copyable swatch', function (): void {
    it('is a button named by what it copies, which carries the value to the clipboard', function (string $color, string $name): void {
        $render = $this->renderEntry(ColorEntry::make('accent')->copyable(), ['accent' => $color]);
        $swatch = $render->filter(SWATCH . SupportSelectors::COPYABLE . '[role="button"]' . SupportSelectors::clipboardValue('text', $color)
            . SupportSelectors::clipboardValue('failure-message', 'Could not copy'));

        expect($swatch->attr('aria-label'))->toBe($name)
            ->and($swatch->filter('[data-action~="click->sylament--support--clipboard#copy"]'))->toHaveCount(1)
            ->and($swatch->attr('data-action'))->toContain('keydown.enter->')->toContain('keydown.space->');
    })->with([
        'a color' => ['#ff0000', 'Copy #ff0000'],
        "no color, by the entry's name" => ['red;position:fixed', 'Copy accent'],
    ]);

    it('keeps the name of what it does beside a tooltip', function (): void {
        $swatch = $this->renderEntry(ColorEntry::make('accent')->copyable()->tooltip('Brand'), ['accent' => '#ff0000'])->filter(SWATCH);

        expect([$swatch->attr('aria-label'), $swatch->attr('title')])->toBe(['Copy #ff0000', 'Brand']);
    });
});

describe('each value of a list', function (): void {
    it('takes its tooltip, copied text, message and link from itself and its own record, a blank in the middle dropped', function (): void {
        $record = ['tags' => new ArrayCollection([(object) ['label' => 'oak', 'hex' => '#aa0000'], (object) ['label' => 'gap', 'hex' => null], (object) ['label' => 'ash', 'hex' => '#0000aa']])];
        $swatches = $this->renderEntry(ColorEntry::make('tags.hex')
            ->copyable()
            ->copyableState(static fn(?string $state, object $relatedRecord): string => "{$relatedRecord->label} {$state}")
            ->copyMessage(static fn(object $relatedRecord): string => "Took {$relatedRecord->label}")
            ->copyMessageDuration(static fn(object $relatedRecord): int => mb_strlen($relatedRecord->label) * 100)
            ->tooltip(static fn(?string $state, object $relatedRecord): string => "Shade of {$relatedRecord->label}")
            ->url(static fn(?string $state, object $relatedRecord): string => "/shades/{$relatedRecord->label}", shouldOpenInNewTab: true), $record)
            ->filter(COLOR_ENTRY . ' a[target="_blank"]');

        expect($swatches->extract(['href']))->toBe(['/shades/oak', '/shades/ash']);

        foreach (['oak' => '#aa0000', 'ash' => '#0000aa'] as $label => $hex) {
            $swatch = $swatches->filter("a[href=\"/shades/{$label}\"] " . SWATCH);

            expect($swatch->attr('title'))->toBe("Shade of {$label}")
                ->and($swatch->attr('style'))->toBe("background-color: {$hex}")
                ->and($swatch->filter(SupportSelectors::clipboardValue('text', "{$label} {$hex}")
                    . SupportSelectors::clipboardValue('message', "Took {$label}")
                    . SupportSelectors::clipboardValue('duration', (string) (mb_strlen($label) * 100))))->toHaveCount(1);
        }
    });
});

describe('a linked swatch with nothing to name it', function (): void {
    it("gives its link the entry's label as a name, and leaves every other link named by its swatch", function (mixed $label, string $name): void {
        $links = $this->renderEntry(ColorEntry::make('shades')->label($label)->url(static fn(string $state): string => "/shades/{$state}"), ['shades' => ['oak;', '#ff0000']])
            ->filter(COLOR_ENTRY . ' a');

        expect($links->each(static fn(Crawler $link): ?string => $link->attr('aria-label')))->toBe([$name, null]);
    })->with([
        'its own' => [null, 'Shades'],
        'markup, read as text' => [new Twig\Markup('<b>Wood</b> &amp; stone', 'UTF-8'), 'Wood & stone'],
    ]);
});

describe('a link of one swatch', function (): void {
    it('opens in the same tab unless asked', function (): void {
        $render = $this->renderEntry(ColorEntry::make('accent')->url(static fn(string $state): string => '/colors'), ['accent' => '#ff0000']);

        expect($render->filter(COLOR_ENTRY . ' a')->attr('target'))->toBeNull();
    });
});

describe('over a blank state', function (): void {
    it('shows its placeholder with its empty tooltip and no swatch', function (): void {
        $render = $this->renderEntry(ColorEntry::make('accent')->placeholder('No color')->emptyTooltip('<b>Never</b> picked')->extraAttributes(['data-kind' => 'brand']), ['accent' => null]);

        expect($render)->toContainElement(COLOR_ENTRY . '[data-kind="brand"][title="<b>Never</b> picked"] ' . Selectors::PLACEHOLDER, 'No color')
            ->and($render->filter(SWATCH))->toHaveCount(0)
            ->and($this->renderEntry(ColorEntry::make('accent')->emptyTooltip(new Twig\Markup('<b>Never</b>', 'UTF-8')), ['accent' => null])->filter(COLOR_ENTRY)->attr('title'))->toBe('Never');
    });
});

describe('a url or an action for the whole entry', function (): void {
    it('is one link around its swatches, with no link inside', function (): void {
        $render = $this->renderEntry(ColorEntry::make('accent')->url('/colors'), ['accent' => '#ff0000']);

        expect($render->filter('a' . Selectors::content() . ' ' . SWATCH)->each(static fn(Crawler $swatch): ?string => $swatch->attr('aria-label')))->toBe(['#ff0000'])
            ->and($render->filter(Selectors::content() . ' a'))->toHaveCount(0);
    });
});
