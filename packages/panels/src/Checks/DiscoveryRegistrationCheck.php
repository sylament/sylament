<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Resources\Resource;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

/**
 * @internal
 */
readonly class DiscoveryRegistrationCheck implements Check
{
    public function __construct(
        private DiscoverableComponents $discoverableComponents,
    ) {
    }

    public function check(CheckContext $context): iterable
    {
        foreach ($context->getPanels() as $id => $panel) {
            foreach ([
                ['resource', $panel->getResourceDirectories(), $panel->getResourceNamespaces()],
                ['page', $panel->getPageDirectories(), $panel->getPageNamespaces()],
            ] as [$kind, $directories, $namespaces]) {
                foreach (array_values($directories) as $index => $directory) {
                    $namespace = mb_trim(array_values($namespaces)[$index] ?? '', '\\');
                    $discovered = ($kind === 'resource') ? $this->discoverableComponents->getResources($namespace) : $this->discoverableComponents->getPages($namespace);

                    foreach ($this->findClasses($directory, $namespace) as $file => $class) {
                        if ((! $this->isDiscoverable($kind, $class)) || in_array($class, $discovered, true)) {
                            continue;
                        }

                        yield new Finding(
                            Severity::Warning,
                            sprintf('%s declares %s, a %s in a directory panel "%s" discovers, but no service registers it, so the panel leaves it out.', $context->relativePath($file), $class, $kind, $id),
                            "Register it as a service: the application's services configuration loads src/ unless an exclude covers this file; a bundle registers it in its loadExtension().",
                        );
                    }
                }
            }
        }
    }

    /**
     * @return array<string, string> each PHP file => the class its path names under the namespace
     */
    private function findClasses(string $directory, string $namespace): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $classes = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ((! $file instanceof SplFileInfo) || ($file->getExtension() !== 'php')) {
                continue;
            }

            $relative = mb_substr($file->getPathname(), mb_strlen(mb_rtrim($directory, '/')) + 1, -mb_strlen('.php'));
            $classes[$file->getPathname()] = $namespace . '\\' . str_replace('/', '\\', $relative);
        }

        ksort($classes);

        return $classes;
    }

    private function isDiscoverable(string $kind, string $class): bool
    {
        if (! class_exists($class)) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        if ($reflection->isAbstract() || ($reflection->getAttributes(AsDecorator::class) !== [])) {
            return false;
        }

        if ($kind === 'resource') {
            return is_subclass_of($class, Resource::class) && $class::isDiscovered();
        }

        return is_subclass_of($class, Page::class) && (! is_subclass_of($class, SimplePage::class)) && $class::isDiscovered();
    }
}
