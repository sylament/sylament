<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Settings\SiteSettings;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Billing extends Page
{
    public function __construct(
        private readonly SiteSettings $settings,
    ) {}

    public function canAccess(): bool
    {
        return ($this->settings->values()['billing_open'] ?? false) === true;
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('Invoices'),
            ]);
    }
}

return Billing::class;
