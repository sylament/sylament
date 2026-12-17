<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The home page of the sign-in desks, at their root.
 */
#[AsLiveComponent]
final class DeskHomePage extends Page
{
    protected static ?string $slug = '';

    protected static ?string $title = 'Desk';

    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make('Welcome to the desk.')]);
    }
}
