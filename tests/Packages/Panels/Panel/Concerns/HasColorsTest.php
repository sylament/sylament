<?php

declare(strict_types=1);

use Sylament\Support\Colors\Color;
use Sylament\Tests\Fixtures\Panels\Pages\PalettePage;

it("layers a panel's repeated colours() sets, a later one winning per palette, and evaluates a closure set on every request", function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    $slate = PalettePage::look($this->visit('/palette-b/palette-page', client: $client));
    $teal = PalettePage::look($this->visit('/palette-b/palette-page?tint=teal', client: $client));

    expect([$slate['primary'], $slate['brand']])->toBe([Color::Slate[500], true])
        ->and($slate['badge'])->toContain('sy-text-color-500', 'dark:sy-text-color-300')
        ->and([$teal['primary'], $teal['brand']])->toBe([Color::Teal[500], true])
        ->and($teal['badge'])->toContain('sy-text-color-700', 'dark:sy-text-color-300');
});
