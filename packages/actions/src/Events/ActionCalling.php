<?php

declare(strict_types=1);

namespace Sylament\Actions\Events;

use Sylament\Actions\Action;

readonly class ActionCalling
{
    public function __construct(
        protected Action $action,
    ) {
    }

    public function getAction(): Action
    {
        return $this->action;
    }
}
