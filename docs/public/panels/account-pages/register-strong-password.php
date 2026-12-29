<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Auth\Pages\Register;
use Symfony\Component\Validator\Constraints\PasswordStrength;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class RegisterStrongPassword extends Register
{
    protected function getPasswordFormComponent(): TextInput
    {
        $password = parent::getPasswordFormComponent();

        assert($password instanceof TextInput);

        return $password
            ->constraint(new PasswordStrength());
    }
}

return RegisterStrongPassword::class;
