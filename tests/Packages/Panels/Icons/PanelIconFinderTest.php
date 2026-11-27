<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\PaletteAPanelProvider;
use Symfony\UX\Icons\Command\LockIconsCommand;

it("hands the icon lock, through the finder chain ux:icons:lock reads, every icon a registered panel's icons() names, an enum case by its value and never inline markup", function (): void {
    $found = iterator_to_array(new ReflectionProperty(LockIconsCommand::class, 'iconFinder')->getValue($this::getContainer()->get('console.command_loader')->get('ux:icons:lock')->getCommand())->icons(), preserve_keys: false);

    expect($found)->toContain('support:star-md', 'support:star-lg', 'support:heart')
        ->not->toContain(PaletteAPanelProvider::INLINE_ICON);
});
