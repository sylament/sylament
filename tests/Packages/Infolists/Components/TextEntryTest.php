<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Sylament\Actions\Action;
use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\TextEntry;
use Sylament\Schemas\State\Get;
use Sylament\Support\Enums\TextSize;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Forms\TranslatedStatus;
use Sylament\Tests\Fixtures\Infolists\CabinetPage;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

describe('what it shows', function (): void {
    it("shows the record's value under its label", function (): void {
        $render = $this->renderEntry(TextEntry::make('title'), ['title' => 'Dune']);

        expect($render)->toContainElement(Selectors::LABEL, 'Title')
            ->toContainElement(Selectors::TEXT_ITEM, 'Dune');
    });

    it('shows its placeholder for a value that is blank, a list of blank values included, and no item', function (string $path, mixed $value): void {
        $render = $this->renderEntry(TextEntry::make($path)->placeholder('No author'), ['author' => $value]);

        expect($render)->toContainElement(Selectors::PLACEHOLDER, 'No author')
            ->and($render->filter(Selectors::TEXT_ITEM))->toHaveCount(0);
    })->with([
        'null' => ['author', null],
        'an empty string' => ['author', ''],
        'an empty list' => ['author', []],
        'a list of blank values' => ['author', ['', null]],
        'a path across a missing record' => ['author.name', null],
        'a path across an empty list' => ['author.name', new ArrayCollection()],
    ]);

    it('shows a value that is zero or false, not the placeholder', function (): void {
        expect($this->renderEntry(TextEntry::make('count')->placeholder('None'), ['count' => [0]]))
            ->toContainElement(Selectors::TEXT_ITEM, '0');
    });

    it('lists its values joined, as badges, on lines of their own or as bullets', function (): void {
        $items = fn(TextEntry $entry): array => $this->renderEntry($entry, ['tags' => ['oak', 'ash']])
            ->filter(Selectors::TEXT_ITEM)->each(static fn(Crawler $item): string => $item->text());

        expect($items(TextEntry::make('tags')))->toBe(['oak, ash'])
            ->and($items(TextEntry::make('tags')->badge()))->toBe(['oak', 'ash'])
            ->and($items(TextEntry::make('tags')->listWithLineBreaks()))->toBe(['oak', 'ash'])
            ->and($this->renderEntry(TextEntry::make('tags')->bulleted(), ['tags' => ['oak', 'ash']])->filter(Selectors::BULLETED . ' li'))->toHaveCount(2)
            ->and($this->renderEntry(TextEntry::make('tags')->badge(), ['tags' => ['oak']]))->toContainElement(SupportSelectors::BADGE . SupportSelectors::color('primary'), 'oak');
    });

    it('cuts a limited list and says how many are left, or lets the user expand it where it breaks onto lines', function (): void {
        $record = ['tags' => ['oak', 'ash', 'elm']];
        $cut = $this->renderEntry(TextEntry::make('tags')->limitList(2), $record);
        $expandable = $this->renderEntry(TextEntry::make('tags')->limitList(2)->listWithLineBreaks()->expandableLimitedList(), $record);

        expect($cut)->toContainElement(Selectors::TEXT_ITEM, 'oak, ash')
            ->toContainElement(Selectors::LIMIT_MESSAGE, 'and 1 more')
            ->and($expandable->filter(Selectors::TEXT_ITEM))->toHaveCount(3)
            ->and($expandable->filter(Selectors::TEXT_ITEM . '[hidden]'))->toHaveCount(1)
            ->and($expandable->filter(Selectors::LIMIT_MESSAGE . ' [role="button"]')->each(static fn(Crawler $toggle): string => $toggle->text()))->toBe(['Show 1 more', 'Show 1 less']);
    });

    it('formats a date, money and how long ago', function (): void {
        $record = ['published' => '2024-01-05 13:04:05', 'price' => 12.5];

        expect($this->renderEntry(TextEntry::make('published')->date(), $record))->toContainElement(Selectors::TEXT_ITEM, 'Jan 5, 2024')
            ->and($this->renderEntry(TextEntry::make('price')->money('eur'), $record))->toContainElement(Selectors::TEXT_ITEM, '€12.50')
            ->and($this->renderEntry(TextEntry::make('published')->since(), $record)->filter(Selectors::TEXT_ITEM)->text())->toEndWith('ago')
            ->and($this->renderEntry(TextEntry::make('price')->money('eur'), $record)->filter(Selectors::NUMERIC))->toHaveCount(1);
    });

    it('prints a date, an enum and an array without a formatting call', function (mixed $value, string $shown): void {
        expect($this->renderEntry(TextEntry::make('value'), ['value' => $value]))->toContainElement(Selectors::TEXT_ITEM, $shown);
    })->with([
        'a date' => [new DateTimeImmutable('2024-01-05 13:04:05'), 'Jan 5, 2024 13:04:05'],
        'an enum with a label' => [TranslatedStatus::Draft, 'Draft (translated)'],
        'a plain enum' => [TextSize::Large, 'lg'],
        'a list of arrays' => [[['a' => 1]], '{"a":1}'],
    ]);
});

describe('markup', function (): void {
    it('sanitizes what html(), markdown() and prose() print, and draws the prose look for the last two', function (Closure $format, string $value, bool $isProse): void {
        $item = $this->renderEntry($format(TextEntry::make('body')), ['body' => $value])->filter(Selectors::TEXT_ITEM);

        expect($item->filter('b, strong')->text())->toBe('Hi')
            ->and($item->filter('[onclick], script'))->toHaveCount(0)
            ->and($item->filter(Selectors::PROSE))->toHaveCount($isProse ? 1 : 0);
    })->with([
        'html()' => [static fn(TextEntry $entry): TextEntry => $entry->html(), '<b onclick="x()">Hi</b><script>x()</script>', false],
        'markdown()' => [static fn(TextEntry $entry): TextEntry => $entry->markdown(), '**Hi**<script>x()</script>', true],
        'prose() alone' => [static fn(TextEntry $entry): TextEntry => $entry->prose(), '<b onclick="x()">Hi</b><script>x()</script>', true],
    ]);

    it('keeps the markup of a joined html() list', function (): void {
        $item = $this->renderEntry(TextEntry::make('tags')->html(), ['tags' => ['<b onclick="x()">oak</b>', 'ash']])->filter(Selectors::TEXT_ITEM);

        expect($item->text())->toBe('oak, ash')
            ->and($item->filter('b')->text())->toBe('oak')
            ->and($item->filter('[onclick]'))->toHaveCount(0)
            ->and($item->filter(Selectors::PROSE))->toHaveCount(0);
    });

    it('draws a joined list as prose when any of its values is prose or markdown, each asked with its own record', function (string $method): void {
        $record = new Cabinet();
        $record->addDrawer(new CabinetDrawer('Top'));
        $record->addDrawer(new CabinetDrawer('Bottom'));
        $entry = static fn(string $only): TextEntry => TextEntry::make('drawers.label')
            ->{$method}(static fn(string $state, CabinetDrawer $relatedRecord): bool => $relatedRecord->label === $only);

        expect($this->renderEntry($entry('Bottom'), $record)->filter(Selectors::TEXT_ITEM . Selectors::PROSE))->toHaveCount(1)
            ->and($this->renderEntry($entry('Middle'), $record)->filter(Selectors::PROSE))->toHaveCount(0);
    })->with(['prose', 'markdown']);
});

describe('its colors', function (): void {
    it('paints a value and its icon by policies of its own', function (): void {
        $item = $this->renderEntry(TextEntry::make('title')->color('success')->icon('heroicons:check')->iconColor('danger'), ['title' => 'Dune']);

        expect($item)->toContainElement(Selectors::TEXT_ITEM . SupportSelectors::color('success'), 'checkDune')
            ->and($item->filter(Selectors::TEXT_ITEM . ' ' . SupportSelectors::ICON . SupportSelectors::color('danger')))->toHaveCount(1);
    });
});

describe('its affix actions', function (): void {
    it('draws small icon buttons before and after its value, and none for a hidden one', function (): void {
        $render = $this->renderEntry(TextEntry::make('title')
            ->prefixAction(Action::make('before')->icon('heroicons:check'))
            ->suffixActions([Action::make('after')->icon('heroicons:check'), Action::make('never')->icon('heroicons:check')->visible(false)]), ['__key' => '1', 'title' => 'Dune']);
        $hidden = $this->renderEntry(TextEntry::make('title')
            ->prefixAction(Action::make('before')->icon('heroicons:check')->visible(static fn(string $state): bool => $state !== 'Dune')), ['__key' => '1', 'title' => 'Dune']);

        expect($render->filter(Selectors::PREFIX_AFFIX . ' ' . SupportSelectors::SMALL_ICON_BUTTON))->toHaveCount(1)
            ->and($render->filter(Selectors::SUFFIX_AFFIX . ' ' . SupportSelectors::SMALL_ICON_BUTTON))->toHaveCount(1)
            ->and($render)->toContainElement(Selectors::AFFIXED_CONTENT, 'Dune')
            ->and($hidden->filter(Selectors::AFFIX))->toHaveCount(0)
            ->and($hidden->filter(Selectors::AFFIXED_CONTENT))->toHaveCount(0);
    });
});

describe('copying and links', function (): void {
    it('makes a copyable value a copy control', function (): void {
        expect($this->renderEntry(TextEntry::make('title')->copyable(), ['title' => 'Dune']))
            ->toContainElement(SupportSelectors::COPYABLE . SupportSelectors::clipboardValue('text', 'Dune'), 'Dune');
    });

    it('links each value of a list where its url answers per value, and wraps them in no link or button', function (): void {
        $render = $this->renderEntry(TextEntry::make('tags')->copyable()->url(static fn(string $state): string => "/tags/{$state}"), ['tags' => ['oak', 'ash']]);

        expect($render->filter(Selectors::TEXT_ITEM . ' a')->extract(['href']))->toBe(['/tags/oak', '/tags/ash'])
            ->and($render->filter('div' . Selectors::content()))->toHaveCount(1)
            ->and($render->filter('a' . Selectors::content() . ', button' . Selectors::content()))->toHaveCount(0);
    });

    it('is one link or button around its values where the url or the action is for the whole entry, with no link inside', function (Closure $give, string $tag): void {
        $render = $this->renderEntry($give(TextEntry::make('tags')->copyable()->listWithLineBreaks()->limitList(1)->expandableLimitedList()), ['__key' => '1', 'tags' => ['oak', 'ash']]);

        expect($render->filter($tag . Selectors::content() . ' ' . Selectors::TEXT_ITEM))->toHaveCount(2)
            ->and($render->filter($tag . Selectors::content() . ' ' . SupportSelectors::COPYABLE))->toHaveCount(2)
            ->and($render->filter($tag . Selectors::content() . ' [role="button"]'))->not->toHaveCount(0)
            ->and($render->filter(Selectors::content() . ' a, ' . Selectors::content() . ' button'))->toHaveCount(0);
    })->with([
        'url()' => [static fn(TextEntry $entry): TextEntry => $entry->url('/tags'), 'a'],
        'action()' => [static fn(TextEntry $entry): TextEntry => $entry->action(Action::make('open')), 'button'],
    ]);
});

describe('on a live page', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['code' => '4711']);
        $this->cabinet->addDrawer(new CabinetDrawer('Top'));
        $this->cabinet->addDrawer(new CabinetDrawer('Bottom'));
        $this->cabinet->addDrawer(new CabinetDrawer('Attic'));
        $this->seed($this->cabinet);
    });

    it('sends the browser its value in the markup alone', function (): void {
        CabinetPage::layOut(static fn(): array => [TextEntry::make('details.code')->copyable()->suffixAction(Action::make('inspect'))]);
        $crawler = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id])->refresh()->render()->crawler();

        expect($crawler)->toContainElement(Selectors::TEXT_ITEM, '4711')
            ->and(json_encode($this::liveProps($crawler), JSON_THROW_ON_ERROR))->not->toContain('4711');
    });

    it('opens the modal of a suffix action on the record', function (): void {
        CabinetPage::layOut(static fn(): array => [
            TextEntry::make('details.code')->suffixAction(
                Action::make('recode')->requiresConfirmation()->modalHeading(static fn(Cabinet $record, string $state): string => "Recode cabinet {$record->id}, now {$state}?"),
            ),
        ]);
        $tester = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id])
            ->mountAction(TestAction::make('recode')->schemaComponent('details.code', schema: 'card'));

        expect($tester->render()->crawler())->toContainElement(SupportSelectors::MODAL_HEADING, "Recode cabinet {$this->cabinet->id}, now 4711?");
    });

    it('reads a state that queries once for all its values, badges, limit and colors', function (): void {
        CabinetPage::layOut(static fn(): array => [
            TextEntry::make('drawers')
                ->state(static fn(Cabinet $record): mixed => $record->drawers->matching(Criteria::create(true))->map(static fn(CabinetDrawer $drawer): string => $drawer->label))
                ->badge()
                ->limitList(2)
                ->color(static fn(string $state): string => $state === 'Top' ? 'success' : 'danger'),
        ]);
        $tester = $this->createLiveComponent(CabinetPage::class, ['cabinetId' => $this->cabinet->id])->refresh();
        $statements = array_filter($this->statementsRun(), static fn(string $statement): bool => str_contains($statement, 'CabinetDrawer'));

        expect($tester->render()->crawler()->filter(Selectors::TEXT_ITEM)->each(static fn(Crawler $item): string => $item->text()))->toBe(['Top', 'Bottom'])
            ->and($statements)->toHaveCount(1);
    });
});

describe('in a repeater item over what the browser writes', function (): void {
    it('sanitizes the markup and draws no script link', function (): void {
        $cabinet = new Cabinet(['links' => [['body' => 'Stored']]]);
        $this->seed($cabinet);
        CabinetLayoutForm::layOut(static fn(): array => [
            Repeater::make('details.links')->components([
                TextInput::make('body'),
                TextEntry::make('preview')->state(static fn(Get $get): ?string => $get('body'))->html(),
                TextEntry::make('address')->state(static fn(Get $get): ?string => $get('body'))->url(static fn(string $state): string => $state),
            ]),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $cabinet->id])->refresh();
        $item = array_key_first($tester->component()->data['details']['links']);

        $markup = $tester->set("data.details.links.{$item}.body", '<i onclick=x()>Typed</i>')->render()->crawler();
        $script = $tester->set("data.details.links.{$item}.body", 'javascript:alert(1)')->render()->crawler();

        expect($markup->filter(Selectors::TEXT_ITEM . ' i')->text())->toBe('Typed')
            ->and($markup->filter('[onclick]'))->toHaveCount(0)
            ->and($script->filter(Selectors::TEXT_ITEM)->first()->text())->toBe('javascript:alert(1)')
            ->and($script->filter('a[href^="javascript"]'))->toHaveCount(0);
    });
});
