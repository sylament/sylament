<?php

declare(strict_types=1);

namespace Sylament\Support\Assets;

class Css extends Asset
{
    /**
     * The importmap path of Sylament's own sheet, which a `Theme` replaces.
     *
     * @internal
     */
    public const string DEFAULT_SHEET = '@sylament/support/styles/index.css';
}
