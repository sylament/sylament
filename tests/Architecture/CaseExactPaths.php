<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use InvalidArgumentException;
use RuntimeException;

/**
 * Whether a path exists as it is spelled: macOS's filesystem ignores case and CI's Linux does not, so file_exists(),
 * is_file() and realpath() accept on a Mac a mis-cased link or path that fails on CI. An instance remembers every
 * directory listing it reads, so it lives for one scan, while the files it checks stay put.
 */
final class CaseExactPaths
{
    /**
     * @var array<string, list<string>> each listed directory's entries
     */
    private array $entries = [];

    /**
     * Compares each segment of the absolute path with its parent directory's listing, which holds "." and "..", so
     * the path resolves as the filesystem resolves it.
     */
    public function exists(string $path): bool
    {
        if (!str_starts_with($path, '/')) {
            throw new InvalidArgumentException("{$path} is not an absolute path");
        }

        if (!file_exists($path)) {
            return false;
        }

        $parent = '/';

        foreach (explode('/', $path) as $segment) {
            if ('' === $segment) {
                continue;
            }

            if (!in_array($segment, $this->entries($parent), true)) {
                return false;
            }

            $parent = mb_rtrim($parent, '/') . '/' . $segment;
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function entries(string $directory): array
    {
        if (!isset($this->entries[$directory])) {
            $entries = scandir($directory);

            if (false === $entries) {
                throw new RuntimeException("{$directory} cannot be listed");
            }

            $this->entries[$directory] = $entries;
        }

        return $this->entries[$directory];
    }
}
