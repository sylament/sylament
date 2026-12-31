<?php

declare(strict_types=1);

use Sylament\Infolists\Commands\MakeEntryCommand;
use Sylament\Infolists\Components\Entry;
use Sylament\Infolists\Components\RepeatableEntry\TableColumn;
use Sylament\Infolists\Components\ViewEntry;
use Sylament\Infolists\SylamentInfolistsBundle;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

it('maps @SylamentInfolists to the package templates with no twig path configured, so an entry finds its wrapper', function (): void {
    $paths = $this::getContainer()->get('twig.loader.native_filesystem')->getPaths('SylamentInfolists');

    expect(array_map(realpath(...), $paths))->toBe([dirname(__DIR__, 3) . '/packages/infolists/templates'])
        ->and($this->renderEntry(ViewEntry::make('id')->state('7')->template('@Fixtures/infolists/plain.html.twig'), new Cabinet()))
        ->toContainElement(Selectors::CONTENT, '7');
});

it('registers every entry and what it is configured with, so make() builds each through the container', function (): void {
    $root = dirname(__DIR__, 3) . '/packages/infolists/src';
    $classes = [];

    foreach ([...glob("{$root}/Components/*.php") ?: [], ...glob("{$root}/Components/RepeatableEntry/*.php") ?: []] as $path) {
        $classes[] = 'Sylament\Infolists\\' . str_replace('/', '\\', mb_substr($path, mb_strlen($root) + 1, -4));
    }

    expect($classes)->toContain(Entry::class, ViewEntry::class, TableColumn::class)
        ->and(array_values(array_filter($classes, fn(string $class): bool => !$this::getContainer()->has($class))))->toBe([]);
});

it('registers make:sylament-entry only in a kernel that runs MakerBundle, under a dotted id with its class', function (array $bundles, array $makers): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => $bundles]));

    new SylamentInfolistsBundle()->getContainerExtension()?->load([], $container);

    $registered = [];

    foreach (array_keys($container->findTaggedServiceIds('maker.command')) as $id) {
        $registered[$id] = $container->getDefinition($id)->getClass();
    }

    expect($registered)->toBe($makers);
})->with([
    'MakerBundle installed but not in the kernel' => [['FrameworkBundle' => FrameworkBundle::class], []],
    'MakerBundle in the kernel' => [['FrameworkBundle' => FrameworkBundle::class, 'MakerBundle' => MakerBundle::class], ['sylament_infolists.make_entry_command' => MakeEntryCommand::class]],
]);

it('lists the maker as the command MakerBundle lists it, with --force', function (): void {
    $definition = new Application($this::$kernel)->find('make:sylament-entry')->getDefinition();

    expect($definition->hasOption('force'))->toBeTrue();
});
