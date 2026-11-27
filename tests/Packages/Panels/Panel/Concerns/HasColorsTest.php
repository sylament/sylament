<?php

declare(strict_types=1);

use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;

it("layers a panel's repeated colours() sets, a later one winning per palette, and evaluates a closure set on every request", function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $indigo = PalettePage::look($this->visit('/palette-b/palette-page', client: $client));
    $teal = PalettePage::look($this->visit('/palette-b/palette-page?tint=teal', client: $client));

    expect([$indigo['primary'], $indigo['brand']])->toBe([Color::Indigo[500], true])
        ->and($indigo['badge'])->toContain('sy-text-color-600', 'dark:sy-text-color-200')
        ->and([$teal['primary'], $teal['brand']])->toBe([Color::Teal[500], true])
        ->and($teal['badge'])->toContain('sy-text-color-700', 'dark:sy-text-color-300');
});
