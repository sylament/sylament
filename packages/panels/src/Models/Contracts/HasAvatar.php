<?php

declare(strict_types=1);

namespace Sylament\Panels\Models\Contracts;

interface HasAvatar
{
    public function getSylamentAvatarUrl(): ?string;
}
