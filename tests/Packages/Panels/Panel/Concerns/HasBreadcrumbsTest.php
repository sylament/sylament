<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it("renders a page's breadcrumbs unless its panel turns them off", function (): void {
    expect($this->visit('/pages/settings-page')->filter(SupportSelectors::BREADCRUMB)->each(static fn ($crumb): string => $crumb->text()))->toBe(['Pages', 'Settings'])
        ->and($this->visit('/panel-rail/settings-page')->filter(SupportSelectors::BREADCRUMBS)->count())->toBe(0);
});
