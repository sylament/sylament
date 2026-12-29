<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class RegisterEmployee extends Register
{
    public function form(Schema $schema): Schema
    {
        return parent::form($schema)
            ->components([
                $this->getNameFormComponent(),
                TextInput::make('jobTitle')
                    ->required()
                    ->maxLength(255),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }
}

return RegisterEmployee::class;
