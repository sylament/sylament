<?php

declare(strict_types=1);

namespace Sylament\Support\Commands\Concerns;

use Composer\Autoload\ClassLoader;
use RuntimeException;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;

use function Symfony\Component\String\u;

/**
 * What a maker needs to write class and template files itself: `Generator::dumpFile()` queues a file with no
 * collision check, and `generateClass()` resolves its paths through MakerBundle's internals, so a maker renders
 * its own `.stub` skeletons and checks every target before it writes any.
 *
 * @internal
 */
trait CanManipulateFiles
{
    protected function configureForceOption(Command $command): void
    {
        $command->addOption(name: 'force', shortcut: 'F', mode: InputOption::VALUE_NONE, description: 'Overwrite the contents of the files if they already exist');
    }

    /**
     * @param array<string, string> $replacements each `{{ placeholder }}` => its text
     */
    protected function renderStub(string $stubPath, array $replacements): string
    {
        $contents = file_get_contents($stubPath);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Could not read the stub %s.', $stubPath));
        }

        return strtr($contents, $replacements);
    }

    /**
     * @param list<string> $classes
     *
     * @throws RuntimeCommandException when two classes would be imported under one short name
     */
    protected function renderUses(array $classes): string
    {
        $classes = array_unique($classes);
        sort($classes, SORT_STRING | SORT_FLAG_CASE);
        $shortNames = [];

        foreach ($classes as $class) {
            $shortName = u($class)->afterLast('\\')->toString();

            if (isset($shortNames[$shortName])) {
                throw new RuntimeCommandException(sprintf('%s and %s would both be imported as %s: rename one of them, since the generated file cannot import both.', $shortNames[$shortName], $class, $shortName));
            }

            $shortNames[$shortName] = $class;
        }

        return implode("\n", array_map(static fn (string $class): string => "use {$class};", $classes));
    }

    /**
     * The file Composer's PSR-4 map loads the class from, under the longest prefix that covers it, as MakerBundle
     * places a class it generates.
     *
     * @throws RuntimeCommandException when no PSR-4 prefix covers the class
     */
    protected function getClassPath(string $class): string
    {
        $prefix = null;
        $directory = null;

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $candidate => $directories) {
                if (($directories !== []) && str_starts_with($class, $candidate) && (($prefix === null) || (mb_strlen($candidate) > mb_strlen($prefix)))) {
                    $prefix = $candidate;
                    $directory = $directories[0];
                }
            }
        }

        if (($prefix === null) || ($directory === null)) {
            throw new RuntimeCommandException(sprintf('No PSR-4 prefix of composer.json covers %s, so the command cannot tell where its file goes.', $class));
        }

        return $this->normalizePath(mb_rtrim($directory, '/') . '/' . str_replace('\\', '/', mb_substr($class, mb_strlen($prefix))) . '.php');
    }

    /**
     * The directory Composer's PSR-4 map loads a namespace's classes from.
     *
     * @throws RuntimeCommandException when no PSR-4 prefix covers the namespace
     */
    protected function getNamespaceDirectory(string $namespace): string
    {
        return dirname($this->getClassPath(mb_rtrim($namespace, '\\') . '\\Class'));
    }

    /**
     * The template a class names, below `templates/`: the class's namespace below the root namespace, each segment
     * kebab-cased, so `App\Sylament\Pages\Settings` renders `sylament/pages/settings.html.twig`.
     */
    protected function getTemplateName(string $class, string $rootNamespace): string
    {
        $rootNamespace = mb_rtrim($rootNamespace, '\\') . '\\';

        if (! str_starts_with($class, $rootNamespace)) {
            throw new RuntimeCommandException(sprintf('%s is outside the %s namespace, so no template path can be derived from it.', $class, mb_rtrim($rootNamespace, '\\')));
        }

        return implode('/', array_map(static fn (string $segment): string => u($segment)->kebab()->toString(), explode('\\', mb_substr($class, mb_strlen($rootNamespace))))) . '.html.twig';
    }

    /**
     * The path with each `.` and `..` segment collapsed as text, never through `realpath()`, which would follow a
     * symlink a path repository leaves in `vendor/` out of it: Composer's loaders answer `<vendor>/composer/../../packages`.
     */
    protected function normalizePath(string $path): string
    {
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if (($segment === '') || ($segment === '.')) {
                continue;
            }

            if (($segment === '..') && ($segments !== []) && (end($segments) !== '..')) {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return (str_starts_with($path, '/') ? '/' : '') . implode('/', $segments);
    }

    /**
     * The path of a file from a directory, both absolute: `../` for each directory it leaves, then the rest.
     */
    protected function getRelativePath(string $path, string $from): string
    {
        $path = explode('/', mb_trim($this->normalizePath($path), '/'));
        $from = explode('/', mb_trim($this->normalizePath($from), '/'));

        while (($path !== []) && ($from !== []) && ($path[0] === $from[0])) {
            array_shift($path);
            array_shift($from);
        }

        return implode('/', [...array_fill(0, count($from), '..'), ...$path]);
    }

    /**
     * @param list<string> $paths each absolute
     *
     * @throws RuntimeCommandException when a file exists and `$isForced` is off
     */
    protected function checkForCollision(Generator $generator, array $paths, bool $isForced): void
    {
        $existing = array_values(array_filter($paths, file_exists(...)));

        if ($isForced || ($existing === [])) {
            return;
        }

        throw new RuntimeCommandException(sprintf(
            '%s already exist%s: run the command again with --force to overwrite %s.',
            implode(', ', array_map(fn (string $path): string => $this->relativizePath($generator, $path), $existing)),
            (count($existing) === 1) ? 's' : '',
            (count($existing) === 1) ? 'it' : 'them',
        ));
    }

    /**
     * Writes every file or none: the collision check runs before the first `dumpFile()`.
     *
     * @param array<string, string> $files each absolute path => its contents
     */
    protected function writeFiles(Generator $generator, array $files, bool $isForced): void
    {
        $this->checkForCollision($generator, array_keys($files), $isForced);

        foreach ($files as $path => $contents) {
            $generator->dumpFile($path, $contents);
        }

        $generator->writeChanges();
    }

    /**
     * The path below the project directory the generator roots, or the path itself outside it.
     */
    protected function relativizePath(Generator $generator, string $path): string
    {
        $root = mb_rtrim($generator->getRootDirectory(), '/') . '/';

        return str_starts_with($path, $root) ? mb_substr($path, mb_strlen($root)) : $path;
    }
}
