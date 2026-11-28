<?php

declare(strict_types=1);

use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Tables\ProductTable;

it("creates tables' tester through the tester class the trait names", function (): void {
    $this->seed($lamp = new Product('Lamp'));

    expect($this->createTableShowing(ProductTable::class, [$lamp]))->toBeInstanceOf(Testable::class);
});
