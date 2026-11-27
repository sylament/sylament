<?php

declare(strict_types=1);

it("hands the icon lock every icon a registered panel's icons() names", function (): void {
    expect(iterator_to_array($this::getContainer()->get('sylament_panels.icon_finder')->icons(), preserve_keys: false))
        ->toContain('support:star-md', 'support:star-lg');
});
