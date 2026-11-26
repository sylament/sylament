<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Schemas\RenderHookScopesHost;
use Symfony\Component\DomCrawler\Crawler;

it("renders its hook for its own scopes and its host's, a hook under both once", function (): void {
    $page = $this->createLiveComponent(RenderHookScopesHost::class)->render()->crawler();

    expect($page->filter('p.fixture-scope')->each(static fn (Crawler $item): string => $item->text()))
        ->toBe(['own scope', 'both scopes', 'host scope']);
});
