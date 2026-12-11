<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Support\Enums\Size;

return Action::make('publish')
    ->size(Size::Large);
