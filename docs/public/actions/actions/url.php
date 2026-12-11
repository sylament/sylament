<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('documentation')
    ->url('https://symfony.com/doc/current/index.html')
    ->openUrlInNewTab();
