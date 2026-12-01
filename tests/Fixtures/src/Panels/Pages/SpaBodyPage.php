<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page that asks its `<body>` for a Stimulus controller of its own and for the spa controller switched off.
 */
#[AsLiveComponent]
final class SpaBodyPage extends Page
{
    public function getExtraBodyAttributes(): array
    {
        return [
            'data-controller' => 'fixture-body',
            'data-sylament--panels--spa-enabled-value' => 'false',
            'data-screen' => 'spa-body',
        ];
    }
}
