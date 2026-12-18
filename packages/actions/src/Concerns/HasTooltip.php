<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Sylament\Support\Components\Concerns\HasTooltip as BaseHasTooltip;
use Twig\Markup;

use function Sylament\Support\filled;

trait HasTooltip
{
    use BaseHasTooltip {
        getTooltip as protected getBaseTooltip;
    }

    public function getTooltip(): string|Markup|null
    {
        if ($this->hasAuthorizationTooltip()) {
            $response = $this->getAuthorizationResponseWithMessage();

            if (! $response->isGranted && filled($message = $this->getDenialMessage($response))) {
                return $message;
            }
        }

        return $this->getBaseTooltip();
    }
}
