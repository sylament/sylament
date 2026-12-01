<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Concerns;

use Composer\Autoload\ClassLoader;
use LogicException;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\MakerBundle\Command\MakerCommand;
use Symfony\Bundle\MakerBundle\FileManager;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\MakerInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Finder\Finder;

trait InteractsWithMakers
{
    /**
     * @var array<string, list<string>> the prefixes {@see mapMakerNamespace()} mapped, each with the directories it held before
     */
    private array $mappedMakerPrefixes = [];

    /**
     * @var array<string, string>|null the fixture tree as the first mapping found it, each path with its size and time
     */
    private ?array $fixtureTree = null;

    /**
     * The directory a maker case writes under, which `TestCase::tearDown()` removes with the rest of `storage/`:
     * the project a panel provider, a theme and a template land in, with `src/` where `App\` is mapped.
     */
    protected static function makerProject(): string
    {
        return WorkerDirectory::path() . '/storage/makers';
    }

    /**
     * Maps `App\` (or another prefix) on the registered Composer loader to `<makerProject>/src`, because the root suite
     * maps none and MakerBundle's root is the fixture project, so a maker resolving no PSR-4 path would write into the
     * fixture source tree; {@see unmapMakerNamespaces()} restores the map and fails the case when a file appeared there.
     */
    protected function mapMakerNamespace(string $prefix = 'App\\', ?string $directory = null): string
    {
        $loader = self::composerLoader();
        $directory ??= self::makerProject() . '/src';

        $this->fixtureTree ??= self::fixtureTreeFingerprint();
        $this->mappedMakerPrefixes[$prefix] ??= $loader->getPrefixesPsr4()[$prefix] ?? [];
        $loader->setPsr4($prefix, [$directory]);

        return $directory;
    }

    /**
     * Puts every mapped prefix back and fails when the fixture tree changed since the first mapping: a case that writes
     * must name the directories it writes to, never leave a file in the fixture project.
     */
    protected function unmapMakerNamespaces(): void
    {
        if ($this->fixtureTree === null) {
            return;
        }

        $loader = self::composerLoader();

        foreach ($this->mappedMakerPrefixes as $prefix => $directories) {
            $loader->setPsr4($prefix, $directories);
        }

        $before = $this->fixtureTree;
        $this->mappedMakerPrefixes = [];
        $this->fixtureTree = null;

        if ($before !== self::fixtureTreeFingerprint()) {
            throw new LogicException('A maker wrote into tests/Fixtures: map its target under makerProject() (or hand it a directory under it) so a case never edits the fixture project.');
        }
    }

    /**
     * A tester for a maker, wrapped as MakerBundle runs it, over the file manager and generator the kernel builds
     * (`FileManager` is `@internal`, so only MakerBundle constructs it).
     */
    protected function makerTester(MakerInterface $maker): CommandTester
    {
        $container = static::getContainer();
        $fileManager = $container->get('maker.file_manager');
        $generator = $container->get('maker.generator');

        if ((! $fileManager instanceof FileManager) || (! $generator instanceof Generator)) {
            throw new LogicException('MakerBundle builds no file manager or generator: register it in the fixture kernel.');
        }

        $this->fixtureTree ??= self::fixtureTreeFingerprint();

        $command = new MakerCommand($maker, $fileManager, $generator);
        $command->setName($maker::getCommandName());

        return new CommandTester($command);
    }

    /**
     * A tester for a maker as the application registers it, found by its command name.
     */
    protected function registeredMakerTester(string $name): CommandTester
    {
        $this->fixtureTree ??= self::fixtureTreeFingerprint();

        $application = new Application(static::$kernel ?? throw new LogicException('Boot the kernel first.'));
        $application->setAutoExit(false);

        return new CommandTester($application->find($name));
    }

    private static function composerLoader(): ClassLoader
    {
        return array_first(ClassLoader::getRegisteredLoaders()) ?? throw new LogicException('Composer registers no class loader.');
    }

    /**
     * @return array<string, string>
     */
    private static function fixtureTreeFingerprint(): array
    {
        $fixtures = dirname(__DIR__, 2) . '/Fixtures';
        $tree = [];

        foreach (Finder::create()->files()->in([$fixtures . '/src', $fixtures . '/templates', $fixtures . '/config'])->ignoreDotFiles(false) as $file) {
            $tree[$file->getPathname()] = $file->getSize() . ':' . $file->getMTime();
        }

        ksort($tree);

        return $tree;
    }
}
