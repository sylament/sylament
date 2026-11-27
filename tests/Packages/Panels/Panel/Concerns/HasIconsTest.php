<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;

it("merges a panel's repeated icons() calls by alias, the later winning", function (): void {
    expect(PalettePage::look($this->visit('/palette-b/palette-page'))['icon'])->toBe('Star, large');
});
