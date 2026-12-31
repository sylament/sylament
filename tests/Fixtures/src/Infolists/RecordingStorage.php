<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use DateTimeInterface;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Sylament\Support\Filesystem\FilesystemRegistry;
use Sylament\Tests\Fixtures\Support\SignedUrlGenerator;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * A local storage that signs the links of its private files and records every path it is asked about.
 */
class RecordingStorage extends Filesystem
{
    /**
     * @var list<string>
     */
    public static array $asked = [];

    /**
     * A registry whose one storage holds each of `$paths` as a private file.
     *
     * @param list<string> $paths
     */
    public static function registry(string $directory, array $paths): FilesystemRegistry
    {
        $storage = new self(new LocalFilesystemAdapter($directory), temporaryUrlGenerator: new SignedUrlGenerator());

        foreach ($paths as $path) {
            $storage->write($path, 'x', ['visibility' => 'private']);
        }

        return new FilesystemRegistry(new ServiceLocator(['vault' => static fn(): self => $storage]), 'vault');
    }

    public function fileExists(string $location): bool
    {
        self::$asked[] = $location;

        return parent::fileExists($location);
    }

    public function visibility(string $path): string
    {
        self::$asked[] = $path;

        return parent::visibility($path);
    }

    /**
     * @param array<string, mixed> $config
     */
    public function temporaryUrl(string $path, DateTimeInterface $expiresAt, array $config = []): string
    {
        self::$asked[] = $path;

        return parent::temporaryUrl($path, $expiresAt, $config);
    }
}
