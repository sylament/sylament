<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Handbook extends Page
{
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Handbook')
                    ->tabs([
                        Tab::make('Onboarding')
                            ->components([
                                Text::make('Ask your manager for a laptop.'),
                            ]),
                        Tab::make('Security')
                            ->components([
                                Text::make('Use a password manager.'),
                            ]),
                    ]),
            ]);
    }
}

return Handbook::class;
