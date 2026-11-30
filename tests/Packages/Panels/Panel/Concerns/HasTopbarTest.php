<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Selectors;

it('renders no topbar when turned off: the sidebar carries the logo, the collapse button, global search and the user menu, and a floating button opens the drawer', function (): void {
    $page = $this->visit('/panel-topbarless');
    $footer = Selectors::SIDEBAR . ' .sy-pa-sidebar-footer';

    expect($page->filter(Selectors::TOPBAR)->count())->toBe(0)
        ->and($page->filter('.sy-pa-body')->matches('.sy-pa-body-has-topbar'))->toBeFalse()
        ->and($page)->toContainElement(Selectors::SIDEBAR . ' header ' . Selectors::LOGO, 'Acme')
        ->toContainButtons(Selectors::SIDEBAR . ' header button[data-action~="sylament--panels--sidebar#collapse"]', ['Collapse sidebar'])
        ->toContainElement(Selectors::SIDEBAR . ' ' . Selectors::GLOBAL_SEARCH)
        ->toContainButtons($footer . ' [data-sylament--support--dropdown-placement-value="top-start"] ' . Selectors::USER_MENU_TRIGGER, ['Open user menu'])
        ->toContainButtons('.sy-pa-body > :not(.sy-pa-layout) button[aria-controls="' . Selectors::SIDEBAR_ID . '"]', ['Toggle sidebar', 'Expand sidebar']);
});
