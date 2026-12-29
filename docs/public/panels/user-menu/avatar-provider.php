<?php

declare(strict_types=1);

namespace App\AvatarProviders;

use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;

final class SilhouetteAvatarProvider implements AvatarProvider
{
    public function get(object $record): string
    {
        return '/images/silhouette.svg';
    }
}

return SilhouetteAvatarProvider::class;
