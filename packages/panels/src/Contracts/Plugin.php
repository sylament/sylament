<?php

declare(strict_types=1);

namespace Sylament\Panels\Contracts;

use Sylament\Panels\Panel;

interface Plugin
{
    public function getId(): string;

    public function register(Panel $panel): void;

    public function boot(Panel $panel): void;
}
