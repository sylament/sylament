<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\SimplePage;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Maintenance extends SimplePage
{
    protected static ?string $title = 'Back soon';

    protected ?string $subheading = 'We are updating the application.';

    protected bool $hasTopbar = false;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('Please try again in a few minutes.'),
            ]);
    }
}

return Maintenance::class;
