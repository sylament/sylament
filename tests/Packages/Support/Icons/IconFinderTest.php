<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;
use Symfony\UX\Icons\Command\LockIconsCommand;

it("hands the icon lock, through the finder chain ux:icons:lock reads, every heroicon the shipped PHP names and every configured icon", function (): void {
    $this::bootKernel(['environment' => 'registered_icons']);
    $shipped = [];

    foreach (new Finder()->files()->in(dirname(__DIR__, 4) . '/packages/*/src')->name('*.php') as $file) {
        preg_match_all('/heroicons:[a-z0-9-]+/', $file->getContents(), $matches);
        $shipped = [...$shipped, ...$matches[0]];
    }

    $found = iterator_to_array(new ReflectionProperty(LockIconsCommand::class, 'iconFinder')->getValue($this::getContainer()->get('console.command_loader')->get('ux:icons:lock')->getCommand())->icons(), preserve_keys: false);

    expect(array_values(array_diff(array_unique($shipped), $found)))->toBe([])
        ->and($found)->toContain('heroicons:clipboard-document-list-20-solid', 'heroicons:home', 'support:heart', 'support:star');
});
