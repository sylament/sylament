<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

/**
 * An installed package as `vendor/composer/installed.json` records it.
 *
 * @internal
 */
final readonly class InstalledPackage
{
    /**
     * @param list<string> $requires the names of the packages it requires
     * @param list<string> $keywords
     * @param array<string, list<string>> $psr4 each PSR-4 namespace => its directories, relative to the install path
     */
    public function __construct(
        public string $name,
        public string $type,
        public string $installPath,
        public array $requires = [],
        public array $keywords = [],
        public array $psr4 = [],
        public bool $isDev = false,
    ) {
    }

    public function isSylament(): bool
    {
        return str_starts_with($this->name, 'sylament/');
    }

    /**
     * A Symfony bundle outside `sylament/*` that requires a `sylament/*` package.
     */
    public function isPlugin(): bool
    {
        if (($this->type !== 'symfony-bundle') || $this->isSylament()) {
            return false;
        }
        return array_any($this->requires, fn (string $require): bool => str_starts_with($require, 'sylament/'));
    }

    /**
     * @return string|null the real path of its `assets/package.json`, looked up where Flex looks
     */
    public function findPackageJson(): ?string
    {
        foreach (['assets', 'Resources/assets', 'src/Resources/assets'] as $directory) {
            if (is_file("{$this->installPath}/{$directory}/package.json")) {
                return "{$this->installPath}/{$directory}/package.json";
            }
        }

        return null;
    }
}
