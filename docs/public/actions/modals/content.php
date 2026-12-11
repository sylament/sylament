<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Twig\Markup;

return Action::make('inviteMember')
    ->schema([
        TextInput::make('email'),
    ])
    ->modalContent(
        new Markup('<p>Members can <em>edit</em> posts.</p>', 'UTF-8'),
    )
    ->modalContentFooter(
        new Markup('<p>You can remove a member later.</p>', 'UTF-8'),
    )
    ->successNotificationTitle('Invitation sent');
