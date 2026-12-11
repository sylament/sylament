<?php

declare(strict_types=1);

namespace App\Feed;

/**
 * An in-memory stand-in for the client of a release feed outside Doctrine, which searches and
 * sorts on its side.
 */
final class ReleaseFeed
{
    private const array RELEASES = [
        ['version' => '1.0.0', 'name' => 'First stable release', 'releasedAt' => '2026-01-15'],
        ['version' => '1.1.0', 'name' => 'Table filters', 'releasedAt' => '2026-02-20'],
        ['version' => '1.2.0', 'name' => 'Dark mode', 'releasedAt' => '2026-03-25'],
    ];

    /**
     * @return list<array{version: string, name: string, releasedAt: string}>
     */
    public function fetch(?string $search, ?string $sortColumn, ?string $sortDirection): array
    {
        $releases = array_values(array_filter(
            self::RELEASES,
            static fn(array $release): bool => $search === null || mb_stripos($release['name'], $search) !== false,
        ));

        if ($sortColumn === 'version' || $sortColumn === 'releasedAt') {
            usort(
                $releases,
                static fn(array $a, array $b): int => ($sortDirection === 'desc' ? -1 : 1) * strnatcmp($a[$sortColumn], $b[$sortColumn]),
            );
        }

        return $releases;
    }

    /**
     * @return list<array{version: string, name: string, releasedAt: string}>
     */
    public function slice(?string $search, int $page, int|string|null $recordsPerPage): array
    {
        $releases = $this->fetch($search, null, null);

        return is_int($recordsPerPage)
            ? array_slice($releases, ($page - 1) * $recordsPerPage, $recordsPerPage)
            : $releases;
    }

    public function count(?string $search): int
    {
        return count($this->fetch($search, null, null));
    }
}
