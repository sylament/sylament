<?php

declare(strict_types=1);

namespace Sylament\Panels\AvatarProviders\Contracts;

interface AvatarProvider
{
    public function get(object $record): string;
}
