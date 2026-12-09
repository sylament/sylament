<?php

declare(strict_types=1);

namespace App\Settings;

/**
 * An in-memory stand-in for the service that stores an application's settings, such as a repository of
 * setting entities.
 */
final class SiteSettings
{
    /**
     * @var array<string, mixed>
     */
    private array $values = [];

    /**
     * @param array<string, mixed> $values each setting, keyed by its name
     */
    public function save(array $values): void
    {
        $this->values = $values;
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }
}
