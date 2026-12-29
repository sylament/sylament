<?php

declare(strict_types=1);

namespace App\Sylament\Pages\Auth;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Auth\Pages\Login;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

use function Symfony\Component\Translation\t;

#[AsLiveComponent]
final class WorkEmailLogin extends Login
{
    protected function getEmailFormComponent(): TextInput
    {
        return TextInput::make('_username')
            ->name('_username')
            ->label(t('Work email'))
            ->email()
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }
}

return WorkEmailLogin::class;
