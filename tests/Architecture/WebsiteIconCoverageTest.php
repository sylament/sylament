<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Source\WebsiteIcons;

/**
 * The served site renders components live, so an icon no compiled page drew must still be on disk: ux-icons
 * has no network to fetch it from there.
 */

it('commits every heroicon shipped code names', function (): void {
    $root = WebsiteIcons::root();
    $missing = WebsiteIcons::missing($root, WebsiteIcons::named($root));

    expect($missing)->toBe([], sprintf(
        "Import the missing icons:\nphp apps/website/bin/docs ux:icons:import %s",
        implode(' ', array_map(static fn (string $name): string => 'heroicons:' . $name, $missing)),
    ));
});

it('reports a name that has no committed SVG', function (): void {
    expect(WebsiteIcons::missing(WebsiteIcons::root(), ['x-mark', 'no-such-icon-for-the-scan']))->toBe(['no-such-icon-for-the-scan']);
});
