<?php

declare(strict_types=1);

use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Authorization\ClosedChromeLarderJarTable;
use Sylament\Tests\Fixtures\Tables\GroupableLarderJarTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Symfony\Component\DomCrawler\Crawler;

describe('the groups', function (): void {
    it('offers each group it declares in the selector, after "-", in the order declared', function (): void {
        $options = $this->createLiveComponent(GroupableLarderJarTable::class)->render()->crawler()->filter(Selectors::GROUP_BY_SELECT)->first()->filter('option');

        expect($options->each(static fn(Crawler $option): ?string => $option->attr('value')))->toBe(['', 'seal', 'sealedOn', 'supplier.name', 'larder.name', 'label'])
            ->and($options->filter('[selected]')->attr('value'))->toBe('');
    });

    it('seeds a default group the user can select, shown selected, and lets the user pick "-" to ungroup', function (): void {
        $this->seed(new LarderJar('Apple', seal: JarSeal::Wax), new LarderJar('Fig', seal: JarSeal::Screw));

        $tester = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => ['defaultSeal']]);
        $grouped = $tester->render()->crawler();

        expect($grouped->filter(Selectors::GROUP_HEADER_ROW))->toHaveCount(2)
            ->and($grouped->filter(Selectors::GROUP_BY_SELECT . ' option[selected]')->each(static fn(Crawler $option): ?string => $option->attr('value')))->toBe(['seal', 'seal']);

        $ungrouped = $tester->call('groupTable', ['group' => ''])->render()->crawler();

        expect($ungrouped->filter(Selectors::GROUP_HEADER_ROW))->toHaveCount(0)
            ->and($ungrouped->filter(Selectors::ROW))->toHaveCount(2)
            ->and($ungrouped->filter(Selectors::GROUP_BY_SELECT . ' option[selected]')->each(static fn(Crawler $option): ?string => $option->attr('value')))->toBe(['', '']);
    });

    it('groups by a default the user cannot select, ascending and never offered, until the user picks a group it offers', function (string $variant, string $heading): void {
        $this->seed($apple = new LarderJar('Apple', position: 2), $fig = new LarderJar('Fig', position: 1));

        $tester = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => [$variant]]);
        $crawler = $tester->render()->crawler();

        expect($crawler->filter(Selectors::GROUP_HEADING)->each(static fn(Crawler $heading): string => $heading->text()))->toBe(["{$heading}: 1", "{$heading}: 2"])
            ->and($crawler->filter(Selectors::GROUP_BY_SELECT)->first()->filter('option')->each(static fn(Crawler $option): ?string => $option->attr('value')))->toBe(['', 'seal', 'sealedOn', 'supplier.name', 'larder.name', 'label']);

        $tester->assertCanSeeTableRecords([$fig, $apple], inOrder: true)->call('groupTable', ['group' => 'label']);

        expect($tester->render()->crawler()->filter(Selectors::GROUP_HEADING)->each(static fn(Crawler $heading): string => $heading->text()))->toBe(['Label: Apple', 'Label: Fig']);
    })->with([
        'by an id it does not offer' => ['defaultPosition', 'Position'],
        'by a group it declares' => ['defaultInstance', 'Shelf position'],
    ]);
});

describe('the default group as an instance', function (): void {
    it('refuses an instance of a group groups() offers, unless it is the offered instance', function (): void {
        $this->seed(new LarderJar('Plum', seal: JarSeal::Wax), new LarderJar('Fig', seal: JarSeal::Screw));

        $shared = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => ['defaultShared']])->render()->crawler();

        expect($shared->filter(Selectors::GROUP_HEADING)->each(static fn(Crawler $heading): string => $heading->text()))->toBe(['Seal: screw', 'Seal: wax']);

        Table::configureUsing(static fn(Table $table): Table => $table->defaultGroup(Group::make('seal')->label('Sealed by')));

        expect(fn() => $this->createLiveComponent(GroupableLarderJarTable::class)->render())
            ->toThrow(LogicException::class, "The default group [seal] is also offered by groups(), whose group the table uses: pass defaultGroup('seal') and configure the group in groups().");
    });
});

describe('groupsOnly()', function (): void {
    it('renders one summary row per group and no record row, the whole table on one page', function (): void {
        $this->seed(
            new LarderJar('Apple', seal: JarSeal::Wax),
            new LarderJar('Cherry', seal: JarSeal::Wax),
            new LarderJar('Damson', seal: JarSeal::Screw),
            new LarderJar('Fig', seal: JarSeal::Screw),
            new LarderJar('Grape'),
        );

        $crawler = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => ['groupsOnly', 'summarized', 'paged', 'defaultSeal']])->render()->crawler();

        expect($crawler->filter(Selectors::GROUP_SUMMARY_ROW)->each(static fn(Crawler $row): string => mb_strstr((string) $row->attr('id'), '.')))->toEqualCanonicalizing(['.table.group-summary.screw', '.table.group-summary.wax', '.table.group-summary.'])
            ->and($crawler->filter(Selectors::ROW))->toHaveCount(0)
            ->and($crawler->filter(Selectors::GROUP_HEADER_ROW))->toHaveCount(0)
            ->and($crawler->filter(SupportSelectors::PAGINATION))->toHaveCount(0);
    });

    it('keeps its record rows while nothing is grouped but loses its pagination, and renders no row for a group nothing summarizes', function (): void {
        $this->seed(new LarderJar('Apple', seal: JarSeal::Wax), new LarderJar('Cherry', seal: JarSeal::Wax), new LarderJar('Fig', seal: JarSeal::Screw));

        $ungrouped = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => ['groupsOnly', 'summarized', 'paged']])->render()->crawler();
        $unsummarized = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => ['groupsOnly', 'defaultSeal']])->render()->crawler();

        expect($ungrouped->filter(Selectors::ROW))->toHaveCount(3)
            ->and($ungrouped->filter(SupportSelectors::PAGINATION))->toHaveCount(0)
            ->and($unsummarized->filter(Selectors::TABLE))->toHaveCount(1)
            ->and($unsummarized->filter(Selectors::BODY_ROW))->toHaveCount(0);
    });
});

describe('the grouping settings', function (): void {
    it('hides the settings, the direction field or the inline copy of them as the table says', function (array $variants, int $copies, int $directions, bool $dropdownOnDesktop): void {
        $crawler = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => $variants])->render()->crawler();

        expect($crawler->filter(Selectors::GROUP_BY_SELECT))->toHaveCount($copies)
            ->and($crawler->filter(Selectors::GROUP_DIRECTION_SELECT))->toHaveCount($directions)
            ->and($crawler->filter(Selectors::GROUP_TRIGGER))->toHaveCount($copies === 0 ? 0 : 1)
            ->and($crawler->filter('.sy-ta-grouping-settings.sy-ta-grouping-settings-dropdown-on-desktop'))->toHaveCount($dropdownOnDesktop ? 1 : 0);
    })->with([
        'all shown' => [[], 2, 2, false],
        'the settings hidden' => [['settingsHidden'], 0, 0, false],
        'the direction hidden' => [['directionHidden'], 2, 0, false],
        'in the dropdown on desktop' => [['dropdownOnDesktop'], 1, 1, true],
    ]);

    it('opens the settings from an icon button named "Group" showing the grouping icon, which the table can modify', function (array $variants, string $label): void {
        $settings = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => $variants])->render()->crawler()->filter('.sy-ta-grouping-settings ' . SupportSelectors::DROPDOWN_CONTROLLER);

        expect($settings->filter(SupportSelectors::dropdownTarget('trigger'))->filter("button[aria-label=\"{$label}\"]")->text())->toBe('rectangle-stack-20-solid')
            ->and($settings->filter(SupportSelectors::dropdownTarget('panel'))->filter(Selectors::GROUP_BY_SELECT))->toHaveCount(1);
    })->with([
        'as shipped' => [[], 'Group'],
        'modified' => [['relabeledTrigger'], 'Regroup'],
    ]);

    it('shows its trigger to a host whose default hook denies every action', function (): void {
        $crawler = $this->createLiveComponent(ClosedChromeLarderJarTable::class)->actingAs(new User('ada@example.com'))->refresh()->render()->crawler();

        expect([
            'trigger' => $crawler->filter(Selectors::GROUP_TRIGGER . ':not([disabled])')->count(),
            'the host asked' => $crawler->filter(ActionsSelectors::trigger('audit'))->count(),
        ])->toBe(['trigger' => 1, 'the host asked' => 0]);
    });

    it('selects the group and the direction the user chose in both copies, hiding the direction while the user has chosen no group, under a default they cannot select too', function (array $props, string $group, string $direction): void {
        $crawler = $this->createLiveComponent(GroupableLarderJarTable::class, $props)->render()->crawler();
        $selected = static fn(string $select): array => $crawler->filter("{$select} option[selected]")->each(static fn(Crawler $option): ?string => $option->attr('value'));

        expect($selected(Selectors::GROUP_BY_SELECT))->toBe([$group, $group])
            ->and($selected(Selectors::GROUP_DIRECTION_SELECT))->toBe([$direction, $direction])
            ->and($crawler->filter('label' . Selectors::tableTarget('groupDirectionField')))->toHaveCount(2)
            ->and($crawler->filter('label' . Selectors::tableTarget('groupDirectionField') . '[hidden]'))->toHaveCount($group === '' ? 2 : 0);
    })->with([
        'descending' => [['tableGrouping' => 'label:desc'], 'label', 'desc'],
        'a bare group' => [['tableGrouping' => 'label'], 'label', 'asc'],
        'no group' => [['tableGrouping' => null], '', 'asc'],
        'a default the user cannot select' => [['variants' => ['defaultPosition']], '', 'asc'],
    ]);

    it('paints the groups of a collapsible grouping collapsed by default, every row but the header row', function (string $grouping, int $groups, bool $collapsed): void {
        $this->seed(new LarderJar('Apple', seal: JarSeal::Wax), new LarderJar('Cherry', seal: JarSeal::Wax), new LarderJar('Fig', seal: JarSeal::Screw));

        $crawler = $this->createLiveComponent(GroupableLarderJarTable::class, ['variants' => ['collapsed'], 'tableGrouping' => $grouping])->render()->crawler();

        expect($crawler->filter(Selectors::GROUP_HEADER_ROW))->toHaveCount($groups)
            ->and($crawler->filter(Selectors::GROUP_HEADER_ROW . ' ' . Selectors::GROUP_HEADER . SupportSelectors::COLLAPSED))->toHaveCount($collapsed ? $groups : 0)
            ->and($crawler->filter(Selectors::GROUP_HEADER_ROW . ' button[aria-expanded="false"]'))->toHaveCount($collapsed ? $groups : 0)
            ->and($crawler->filter(Selectors::ROW . SupportSelectors::COLLAPSED))->toHaveCount($collapsed ? 3 : 0)
            ->and($crawler->filter(Selectors::GROUP_HEADER_ROW . SupportSelectors::COLLAPSED))->toHaveCount(0)
            ->and($crawler->filter(Selectors::tableValue('groups-collapsed-by-default', 'true')))->toHaveCount(1);
    })->with([
        'a collapsible group' => ['seal', 2, true],
        'a group that does not collapse' => ['label', 3, false],
    ]);
});
