<?php

declare(strict_types=1);

namespace App\Directory;

/**
 * An in-memory stand-in for the client of an LDAP or HR system, holding four people keyed by
 * their directory id.
 */
final class StaffDirectory
{
    private const array PEOPLE = [
        'ada-lovelace' => 'Ada Lovelace',
        'alan-turing' => 'Alan Turing',
        'grace-hopper' => 'Grace Hopper',
        'katherine-johnson' => 'Katherine Johnson',
    ];

    /**
     * @return array<string, string> every person's name, keyed by their directory id
     */
    public function all(): array
    {
        return self::PEOPLE;
    }

    /**
     * @return array<string, string> each matching person's name, keyed by their directory id
     */
    public function search(string $search): array
    {
        return array_filter(
            self::PEOPLE,
            static fn(string $name): bool => mb_stripos($name, $search) !== false,
        );
    }

    public function findName(int|string|null $key): ?string
    {
        return $key === null ? null : self::PEOPLE[$key] ?? null;
    }

    /**
     * @param array<mixed> $keys the directory ids to look up
     *
     * @return array<string, string> the name of each person found, keyed by their directory id
     */
    public function findNames(array $keys): array
    {
        return array_filter(
            self::PEOPLE,
            static fn(string $key): bool => in_array($key, $keys, true),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
