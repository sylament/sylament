<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Support\Authorization\DenyResponse;

return Action::make('publish')
    ->authorize(
        fn(): DenyResponse => DenyResponse::make(
            'not_an_editor',
            'Ask an editor to publish this post.',
        ),
    )
    ->authorizationTooltip();
