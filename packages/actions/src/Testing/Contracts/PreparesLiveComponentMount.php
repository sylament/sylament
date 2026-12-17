<?php

declare(strict_types=1);

namespace Sylament\Actions\Testing\Contracts;

/**
 * Prepares the data a test mounts a live component with, which UX's tester mounts in the test process, outside any
 * request: a preparer adds what the request a browser's page load renders the component in would have given its
 * mount, and may set on the router context the parameters the component's live URL takes from it, which the tester
 * then puts on the context for each request it sends.
 *
 * @internal the seam a Sylament package hooks its components' testing into, tagged
 *     `SylamentActionsBundle::LIVE_COMPONENT_MOUNT_PREPARER_TAG`
 */
interface PreparesLiveComponentMount
{
    /**
     * @param string               $name the component's name or class, as the test hands it to `createLiveComponent()`
     * @param array<string, mixed> $data the mount data
     *
     * @return array<string, mixed> the mount data the tester mounts the component with
     */
    public function prepare(string $name, array $data): array;
}
