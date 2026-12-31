<?php

declare(strict_types=1);

use Sylament\Infolists\Components\IconEntry;
use Sylament\Infolists\Twig\InfolistsIconAlias;
use Sylament\Support\Icons\IconManager;

it('swaps the icon of its own for the one an application registers under the alias', function (string $alias, bool $state): void {
    $this::getContainer()->get(IconManager::class)->register([$alias => 'support:heart']);

    expect($this->renderEntry(IconEntry::make('flagged')->boolean(), ['flagged' => $state])->filter('svg')->text())->toBe('Heart');
})->with([
    "a boolean icon entry's true icon" => [InfolistsIconAlias::COMPONENTS_ICON_ENTRY_TRUE, true],
    "a boolean icon entry's false icon" => [InfolistsIconAlias::COMPONENTS_ICON_ENTRY_FALSE, false],
]);
