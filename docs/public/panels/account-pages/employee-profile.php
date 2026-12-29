<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class EmployeeProfile extends EditProfile
{
    public function form(Schema $schema): Schema
    {
        return parent::form($schema)
            ->components([
                $this->getNameFormComponent(),
                TextInput::make('jobTitle')
                    ->maxLength(255),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]);
    }
}

return EmployeeProfile::class;
