<?php

declare(strict_types=1);

namespace Sylament\Schemas\Contracts;

interface HasRenderHookScopes
{
    /**
     * @return array<string>
     */
    public function getRenderHookScopes(): array;
}
