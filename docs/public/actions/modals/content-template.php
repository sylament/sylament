<?php

declare(strict_types=1);

use Sylament\Actions\Action;

use function Sylament\Support\template;

return Action::make('archive')
    ->modalContent(template('post/archive_notice.html.twig', ['days' => 30]))
    ->successNotificationTitle('Post archived');
