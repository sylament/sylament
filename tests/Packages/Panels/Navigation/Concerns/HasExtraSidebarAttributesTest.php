<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Tests\Fixtures\Panels\Selectors;

it("prints the attributes it is given on the group's sidebar entry beside the shell's own, a merged set joining the earlier one and a plain call replacing both", function (): void {
    $entry = fn (NavigationGroup $group): array => $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => $group->items([NavigationItem::make('Outline')->url('/outline')]),
    ])->crawler()->filter(Selectors::NAVIGATION_GROUP)->each(fn ($group): array => [$group->attr('class'), $group->attr('data-shelf'), $group->attr('title')])[0];

    [$merged, $replaced] = [
        $entry(NavigationGroup::make('Drafts')->extraSidebarAttributes(['class' => 'shelf', 'data-shelf' => 'north'])->extraSidebarAttributes(fn (): array => ['title' => 'Shelved'], merge: true)),
        $entry(NavigationGroup::make('Drafts')->extraSidebarAttributes(['data-shelf' => 'north'])->extraSidebarAttributes(['title' => 'Shelved'])),
    ];

    expect($merged[0])->toContain('sy-pa-sidebar-group')->toContain('shelf')
        ->and([$merged[1], $merged[2]])->toBe(['north', 'Shelved'])
        ->and([$replaced[1], $replaced[2]])->toBe([null, 'Shelved']);
});
