<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Schemas\HookLog;

it("boots the panel of a route of the panel's own before its controller runs, as a page's", function (): void {
    $report = $this->visit('http://b.routing.test/routing-domains/reports/2026');

    expect($report)->toContainElement('.panel', 'routing-domains')
        ->and($report)->toContainElement('.report', '2026')
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe(['boot routing-domains']);
});
