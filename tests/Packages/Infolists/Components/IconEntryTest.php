<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Infolists\Colors\Components\IconEntryComponent\IconComponent;
use Sylament\Infolists\Components\IconEntry;
use Sylament\Infolists\Components\RepeatableEntry;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Schema;
use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Tests\Fixtures\Entity\ColumnKindSample;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Infolists\UnlabeledShade;
use Sylament\Tests\Fixtures\SecondaryEntity\Dome;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

const ICON_ENTRY = '.sy-in-icon';

describe('a boolean', function (): void {
    it('is a check or a cross with Yes or No, without boolean(), where its record maps the field as one', function (Closure $record, string $name, string $shown): void {
        $render = $this->renderEntry(IconEntry::make($name), $record());

        expect($render->filter(ICON_ENTRY)->text())->toBe($shown);
    })->with([
        'true' => [static fn(): object => new ColumnKindSample(flagged: true), 'flagged', 'check-circleYes'],
        'false' => [static fn(): object => new ColumnKindSample(flagged: false), 'flagged', 'x-circleNo'],
        "true of another manager's record" => [static fn(): object => new Dome(open: true), 'open', 'check-circleYes'],
        "false of another manager's record" => [static fn(): object => new Dome(open: false), 'open', 'x-circleNo'],
    ]);

    it('is no boolean over a field mapped as something else, which names its icon by its value', function (): void {
        $render = $this->renderEntry(IconEntry::make('body')->icon('heroicons:check'), new ColumnKindSample(body: 'Dune'));

        expect($render->filter(ICON_ENTRY)->text())->toBe('checkDune');
    });

    it("is asked of the field of the entry's name, whatever path it reads", function (): void {
        $render = $this->renderEntry(IconEntry::make('flagged')->statePath('body'), new ColumnKindSample(body: 'Dune'));

        expect($render->filter(ICON_ENTRY)->text())->toBe('check-circleYes');
    });

    it('is none without a manager registry', function (): void {
        $entry = IconEntry::make('flagged');
        $entry->setManagerRegistry(null);

        expect($this->renderEntry($entry, new ColumnKindSample(flagged: true))->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON))->toHaveCount(0);
    });

    it('asks the registry once for the records of a class it is drawn for', function (): void {
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects($this->once())->method('getManagerForClass')->willReturn($this->entityManager());
        $entry = IconEntry::make('flagged');
        $entry->setManagerRegistry($registry);

        foreach ([true, false, true] as $flagged) {
            expect($this->renderEntry($entry, new ColumnKindSample(flagged: $flagged))->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON))->toHaveCount(1);
        }
    });

    it('takes no boolean of the record around a value it does not read off that record', function (Closure $schema): void {
        $render = $this->renderViewComponent($schema()->record(new ColumnKindSample(flagged: true)));

        expect($render->filter(ICON_ENTRY)->text())->toBe('checkdraft');
    })->with([
        'an item that is an array' => [static fn(): Schema => Schema::make()->components([
            RepeatableEntry::make('versions')->state([['flagged' => 'draft']])->components([IconEntry::make('flagged')->icon('heroicons:check')]),
        ])],
        'a layout over an array' => [static fn(): Schema => Schema::make()->components([
            Group::make(static fn(): Schema => Schema::make()->state(['flagged' => 'draft'])->components([IconEntry::make('flagged')->icon('heroicons:check')])),
        ])],
        'a state() of its own' => [static fn(): Schema => Schema::make()->components([IconEntry::make('flagged')->icon('heroicons:check')->state('draft')])],
    ]);

    it('paints the check as success and the cross as danger', function (): void {
        $icon = fn(bool $flagged): Crawler => $this->renderEntry(IconEntry::make('flagged'), new ColumnKindSample(flagged: $flagged))
            ->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON);

        expect($icon(true)->filter(SupportSelectors::color('success')))->toHaveCount(1)
            ->and($icon(false)->filter(SupportSelectors::color('danger')))->toHaveCount(1);
    });

    it('draws nothing for a bool no manager maps until boolean() asks', function (object|array $record): void {
        expect($this->renderEntry(IconEntry::make('flagged'), $record)->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON))->toHaveCount(0)
            ->and($this->renderEntry(IconEntry::make('flagged')->boolean(), $record)->filter(ICON_ENTRY)->text())->toBe('check-circleYes');
    })->with([
        'an array' => [['flagged' => true]],
        'a plain object' => [(object) ['flagged' => true]],
        'an anonymous class' => [new class {
            public bool $flagged = true;
        }],
    ]);

    it('answers each record it is drawn for by the mapping of its own class', function (): void {
        $entry = IconEntry::make('flagged');
        $icons = fn(object $record): int => $this->renderEntry($entry, $record)->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON)->count();

        expect([$icons((object) ['flagged' => true]), $icons(new ColumnKindSample(flagged: true)), $icons((object) ['flagged' => true])])->toBe([0, 1, 0]);
    });
});

describe('each value of a list', function (): void {
    it('takes its icon, color, size, tooltip and link from itself and its own record, a blank in the middle dropped', function (): void {
        $record = ['tags' => new ArrayCollection([(object) ['label' => 'oak', 'on' => true], (object) ['label' => 'gap', 'on' => null], (object) ['label' => 'ash', 'on' => false]])];
        $entry = IconEntry::make('tags.on')
            ->icon(static fn(?bool $state): ?string => $state === null ? null : ($state ? 'heroicons:check' : 'heroicons:x-mark'))
            ->color(static fn(object $relatedRecord): string => $relatedRecord->label === 'oak' ? 'success' : 'danger')
            ->size(static fn(object $relatedRecord): string => $relatedRecord->label === 'oak' ? 'xs' : 'xl')
            ->tooltip(static fn(?bool $state, object $relatedRecord): string => "{$relatedRecord->label} " . var_export($state, true))
            ->url(static fn(?bool $state, object $relatedRecord): string => "/{$relatedRecord->label}/" . var_export($state, true), shouldOpenInNewTab: true)
            ->listWithLineBreaks();
        $links = $this->renderEntry($entry, $record)->filter(ICON_ENTRY . ' a[target="_blank"]');

        expect($links->extract(['href']))->toBe(['/oak/true', '/ash/false'])
            ->and($links->each(static fn(Crawler $link): string => $link->text()))->toBe(['checkoak true', 'x-markash false']);

        foreach ([['oak true', 'success'], ['ash false', 'danger']] as $index => [$title, $color]) {
            expect($links->eq($index)->filter(SupportSelectors::ICON . SupportSelectors::color($color)))->toHaveCount(1)
                ->and($links->eq($index)->attr('title'))->toBe($title);
        }

        expect($links->eq(0)->filter(SupportSelectors::ICON . '.sy-size-xs'))->toHaveCount(1)
            ->and($links->eq(1)->filter(SupportSelectors::ICON . '.sy-size-xl'))->toHaveCount(1);
    });

    it('names each icon by its value, and stands on lines of its own where asked, wrapping by default', function (): void {
        $entry = static fn(): IconEntry => IconEntry::make('tags')->icon('heroicons:check');
        $render = $this->renderEntry($entry(), ['tags' => ['oak', 'ash']]);

        expect($render->filter(ICON_ENTRY)->text())->toBe('checkoakcheckash')
            ->and($render->filter(ICON_ENTRY . ' svg[aria-hidden="true"]'))->toHaveCount(2)
            ->and($render->filter(ICON_ENTRY . SupportSelectors::WRAPPED))->toHaveCount(1)
            ->and($this->renderEntry($entry()->extraAttributes(["data-kind" => "tag"]), ["tags" => ["oak"]])->filter(ICON_ENTRY . '[data-kind="tag"]'))->toHaveCount(1)
            ->and($render->filter('.sy-in-icon-has-line-breaks'))->toHaveCount(0)
            ->and($this->renderEntry($entry()->listWithLineBreaks()->wrap(false)->alignEnd(), ['tags' => ['oak']])
                ->filter(ICON_ENTRY . '.sy-in-icon-has-line-breaks' . SupportSelectors::align('end') . ':not(' . SupportSelectors::WRAPPED . ')'))->toHaveCount(1);
    });
});

describe('its look', function (): void {
    it('is large, and painted by the icon policy of the entry', function (): void {
        $icon = $this->renderEntry(IconEntry::make('tag')->icon('heroicons:check')->color('warning'), ['tag' => 'oak'])->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON);
        $classes = $this::getContainer()->get(ColorManager::class)->getComponentClasses(IconComponent::class, 'warning');

        expect($icon->filter('.sy-size-lg'))->toHaveCount(1)
            ->and(array_diff($classes, explode(' ', (string) $icon->attr('class'))))->toBe([]);
    });

    it('takes the shades of a palette given inline', function (): void {
        $render = $this->renderEntry(IconEntry::make('tag')->icon('heroicons:check')->color(Color::hex('#ff00aa')), ['tag' => 'oak']);

        expect($render->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON . '[style*="--sy-text"]'))->toHaveCount(1);
    });

    it('keeps the text that names an icon off the screen and as the text it is', function (): void {
        $text = $this->renderEntry(IconEntry::make('tag')->icon('heroicons:check'), ['tag' => 'oak &amp; ash'])->filter(ICON_ENTRY . ' ' . SupportSelectors::SCREEN_READER_ONLY);

        expect($text->text())->toBe('oak &amp; ash');
    });

    it('opens a link in the same tab unless asked', function (): void {
        $render = $this->renderEntry(IconEntry::make('tag')->icon('heroicons:check')->url(static fn(string $state): string => "/tags/{$state}"), ['tag' => 'oak']);

        expect($render->filter(ICON_ENTRY . ' a')->attr('target'))->toBeNull();
    });
});

describe('an enum whose label is null', function (): void {
    it('names its icon by the backing value, a blank label and a tooltip left as they are', function (): void {
        $names = fn(IconEntry $entry, UnlabeledShade $shade): array => $this->renderEntry($entry->icon('heroicons:check'), ['shade' => $shade])
            ->filter(ICON_ENTRY . ' ' . SupportSelectors::SCREEN_READER_ONLY)->each(static fn(Crawler $text): string => $text->text());

        expect($names(IconEntry::make('shade'), UnlabeledShade::Ochre))->toBe(['ochre'])
            ->and($names(IconEntry::make('shade'), UnlabeledShade::Umber))->toBe([])
            ->and($names(IconEntry::make('shade')->tooltip('Earth'), UnlabeledShade::Ochre))->toBe(['Earth']);
    });
});

describe('a tooltip', function (): void {
    it('stands on an element a browser shows it on, never on the icon, and only where there is one', function (mixed $tooltip, ?string $title): void {
        $render = $this->renderEntry(IconEntry::make('tag')->icon('heroicons:check')->tooltip($tooltip), ['tag' => 'oak'])->filter(ICON_ENTRY);

        expect($render->filter('svg[title]'))->toHaveCount(0)
            ->and($render->filter('[title]')->extract(['_name', 'title']))->toBe($title === null ? [] : [['span', $title]])
            ->and($render->filter('[title] > ' . SupportSelectors::ICON))->toHaveCount($title === null ? 0 : 1)
            ->and($render->filter('span:not(' . SupportSelectors::SCREEN_READER_ONLY . ')'))->toHaveCount($title === null ? 0 : 1);
    })->with([
        'a string' => ['Ash', 'Ash'],
        'markup, stripped of tags' => [new Markup('<b>Ash</b>', 'UTF-8'), 'Ash'],
        'zero' => ['0', '0'],
        'a blank one' => [' ', null],
        'markup of tags alone' => [new Markup('<br>', 'UTF-8'), null],
    ]);
});

describe('over a blank state', function (): void {
    it('shows its placeholder with its empty tooltip and no icon', function (): void {
        $render = $this->renderEntry(IconEntry::make('flagged')->placeholder('Unknown')->emptyTooltip('<b>Never</b> said')->extraAttributes(['data-kind' => 'flag']), ['flagged' => null]);

        expect($render)->toContainElement(ICON_ENTRY . '[data-kind="flag"][title="<b>Never</b> said"] ' . Selectors::PLACEHOLDER, 'Unknown')
            ->and($render->filter(ICON_ENTRY . ' ' . SupportSelectors::ICON))->toHaveCount(0)
            ->and($this->renderEntry(IconEntry::make('flagged')->emptyTooltip(new Markup('<b>Never</b>', 'UTF-8')), ['flagged' => null])->filter(ICON_ENTRY)->attr('title'))->toBe('Never');
    });
});

describe('a url or an action for the whole entry', function (): void {
    it('is one link around its icons, with no link inside', function (): void {
        $render = $this->renderEntry(IconEntry::make('flagged')->boolean()->url('/flags'), ['flagged' => true]);

        expect($render->filter('a' . Selectors::content() . ' ' . ICON_ENTRY)->text())->toBe('check-circleYes')
            ->and($render->filter(Selectors::content() . ' a'))->toHaveCount(0);
    });
});
