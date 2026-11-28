<?php

declare(strict_types=1);

use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Tables\ProductTable;

it("creates tables' tester through the tester class the trait names", function (): void {
    expect($this->createLiveComponent(ProductTable::class))->toBeInstanceOf(Testable::class);
});
