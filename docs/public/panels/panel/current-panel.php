<?php

declare(strict_types=1);

namespace App\Service;

use Sylament\Panels\CurrentPanel;

final readonly class ActivityLog
{
    public function __construct(
        private CurrentPanel $currentPanel,
    ) {}

    public function panelOfThisRequest(): ?string
    {
        return $this->currentPanel->get()?->getId();
    }
}

return ActivityLog::class;
