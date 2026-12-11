<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class StartPage extends Dashboard
{
    protected static ?string $title = 'Home';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('Welcome back.'),
            ]);
    }
}

return StartPage::class;
