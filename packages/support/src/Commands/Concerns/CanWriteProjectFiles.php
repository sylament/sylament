<?php

declare(strict_types=1);

namespace Sylament\Support\Commands\Concerns;

use LogicException;
use RuntimeException;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The writers `sylament:install` and the panels' half of it share: a project file written only when missing or forced,
 * and an `importmap.php` require reported as one error.
 *
 * @internal
 */
trait CanWriteProjectFiles
{
    abstract protected function getProjectDirectory(): string;

    abstract protected function getImportMapManager(): ImportMapManager;

    protected function writeFile(SymfonyStyle $io, string $relativePath, string $contents, bool $force): void
    {
        $path = $this->path($relativePath);

        $exists = file_exists($path);

        if ((! $force) && $exists) {
            $io->writeln("Skipped {$relativePath}: it already exists.");

            return;
        }

        if ((! is_dir(dirname($path))) && (! mkdir(dirname($path), recursive: true)) && (! is_dir(dirname($path)))) {
            throw new RuntimeException(sprintf('Could not create the directory of %s.', $relativePath));
        }

        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException(sprintf('Could not write %s.', $relativePath));
        }

        $io->writeln($exists ? "Overwrote {$relativePath}." : "Created {$relativePath}.");
    }

    /**
     * `ImportMapManager::require()`, reporting a library that could not be resolved or downloaded as one error.
     *
     * @param list<PackageRequireOptions> $requires
     *
     * @return bool false when the require failed, which it reports
     */
    protected function requirePackages(SymfonyStyle $io, array $requires, string $subject): bool
    {
        try {
            $this->getImportMapManager()->require($requires);
        } catch (RuntimeException|LogicException $exception) {
            $io->error([
                "{$subject}: {$exception->getMessage()}",
                'Every file written before this step stays, and a failed download leaves importmap.php naming a package assets/vendor lacks: fix the cause, then run sylament:install again.',
            ]);

            return false;
        }

        return true;
    }

    protected function read(string $path): string
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Could not read %s.', $path));
        }

        return $contents;
    }

    protected function path(string $relativePath): string
    {
        return $this->getProjectDirectory() . '/' . $relativePath;
    }
}
