<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use ReflectionClass;

/**
 * @internal
 */
class BundleRegistrationCheck implements Check
{
    /**
     * The methods through which a bundle adds anything to the application.
     */
    private const array EXTENSION_POINTS = ['build', 'boot', 'configure', 'loadExtension', 'prependExtension', 'getContainerExtension'];

    public function getSubject(): string
    {
        return 'config/bundles.php';
    }

    public function check(CheckContext $context): iterable
    {
        foreach ($context->getPackages() as $package) {
            if (($package->type !== 'symfony-bundle') || ((! $package->isSylament()) && (! $package->isPlugin())) || ($package->isDev && (! $context->isDebug()))) {
                continue;
            }

            $classes = $this->findBundleClasses($package);

            if (($classes === []) || (array_intersect($classes, $context->getBundles()) !== [])) {
                continue;
            }

            $class = $classes[0];
            $fix = sprintf("Add %s::class => ['all' => true] to config/bundles.php.", $class);

            if (! $package->isSylament()) {
                yield new Finding(Severity::Warning, sprintf('%s requires Sylament and is installed, but config/bundles.php registers none of its bundles (%s).', $package->name, $class), $fix . ' Leave it out only if you do so on purpose.');
            } elseif ($this->isPlaceholder($class)) {
                yield new Finding(Severity::Note, sprintf('%s is installed, but config/bundles.php does not register %s; the package adds nothing yet, so nothing is missing today.', $package->name, $class), $fix);
            } else {
                yield new Finding(Severity::Error, sprintf('%s is installed, but config/bundles.php does not register %s, so its services, templates and catalogues are missing.', $package->name, $class), $fix . ' Flex 2.11 does not register a bundle extending SylamentBundle; Flex 2.12 does.');
            }
        }
    }

    /**
     * The bundle classes Flex's `SymfonyBundle::extractClassNames()` derives from each PSR-4 namespace, kept when their file exists.
     *
     * @return list<string>
     */
    private function findBundleClasses(InstalledPackage $package): array
    {
        $classes = [];

        foreach ($package->psr4 as $namespace => $directories) {
            $namespace = mb_trim($namespace, '\\');
            $parts = explode('\\', $namespace);
            $suffix = end($parts);
            $suffix = str_ends_with($suffix, 'Bundle') ? $suffix : $suffix . 'Bundle';
            $candidates = [$suffix];
            $accumulated = '';

            foreach (array_slice($parts, 0, -1) as $part) {
                if ($part === 'Bundle') {
                    continue;
                }

                $candidates[] = $part . $suffix;
                $accumulated .= $part;
                $candidates[] = $accumulated . $suffix;
            }

            foreach (array_unique($candidates) as $candidate) {
                foreach ($directories as $directory) {
                    if (is_file(mb_rtrim("{$package->installPath}/{$directory}", '/') . "/{$candidate}.php")) {
                        $classes[] = "{$namespace}\\{$candidate}";
                    }
                }
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * A bundle that declares none of the methods through which a bundle adds anything, such as Sylament's infolists and widgets.
     */
    private function isPlaceholder(string $class): bool
    {
        if (! class_exists($class)) {
            return false;
        }

        $reflection = new ReflectionClass($class);
        return array_all(self::EXTENSION_POINTS, static fn(string $method): bool => (! $reflection->hasMethod($method)) || ($reflection->getMethod($method)->getDeclaringClass()->getName() !== $class));
    }
}
