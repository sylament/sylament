<?php

declare(strict_types=1);

namespace Sylament\Support\Assets;

abstract class Asset
{
    protected ?string $package = null;

    final public function __construct(protected string $id, protected ?string $path = null)
    {
    }

    public static function make(string $id, ?string $path = null): static
    {
        return new static($id, $path);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function package(?string $package): static
    {
        $this->package = $package;

        return $this;
    }

    public function getPackage(): ?string
    {
        return $this->package;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function isRemote(): bool
    {
        $path = $this->getPath() ?? '';

        return array_any(['http://', 'https://', '//'], static fn (string $prefix): bool => str_starts_with($path, $prefix));
    }
}
