<?php

declare(strict_types=1);

namespace App\Service;

use Sylament\Panels\PanelRegistry;

final readonly class HelpdeskLinks
{
    public function __construct(
        private PanelRegistry $panels,
    ) {}

    public function dashboardUrl(): ?string
    {
        return $this->panels->get('helpdesk')?->route('pages.dashboard');
    }
}

return HelpdeskLinks::class;
