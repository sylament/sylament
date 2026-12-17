<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use Sylament\Actions\SylamentActionsBundle;
use Sylament\Actions\Testing\Contracts\PreparesLiveComponentMount;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Names itself in {@see PreparedHost}'s mount data, and leaves every other component's alone.
 */
#[AutoconfigureTag(SylamentActionsBundle::LIVE_COMPONENT_MOUNT_PREPARER_TAG)]
final class PreparedHostMountPreparer implements PreparesLiveComponentMount
{
    public function prepare(string $name, array $data): array
    {
        return $name === PreparedHost::class ? [...$data, 'preparedBy' => 'the mount preparer'] : $data;
    }
}
