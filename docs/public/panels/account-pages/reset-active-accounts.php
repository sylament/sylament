<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use SensitiveParameter;
use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class RequestActivePasswordReset extends RequestPasswordReset
{
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            ...parent::getCredentialsFromFormData($data),
            'isActive' => true,
        ];
    }
}

#[AsLiveComponent]
final class ResetActivePassword extends ResetPassword
{
    protected function getCredentialsFromFormData(
        #[SensitiveParameter]
        array $data,
    ): array {
        return [
            ...parent::getCredentialsFromFormData($data),
            'isActive' => true,
        ];
    }
}

return RequestActivePasswordReset::class;
