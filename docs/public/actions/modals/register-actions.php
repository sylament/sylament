<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Support\Twig\Template;

use function Sylament\Support\template;

return Action::make('review')
    ->modalHeading('Review the post')
    ->registerModalActions([
        Action::make('report')
            ->requiresConfirmation()
            ->successNotificationTitle('Post reported'),
    ])
    ->modalContent(
        fn(Action $action): Template => template(
            'post/review.html.twig',
            [
                'action' => $action,
            ],
        ),
    );
