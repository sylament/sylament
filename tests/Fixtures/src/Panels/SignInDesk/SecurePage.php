<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page of the sign-in desk the `signin_desk` firewall asks full authentication for: a remembered user is sent to the login page for it.
 */
#[AsLiveComponent]
final class SecurePage extends Page
{
    protected static ?string $slug = 'secure';

    protected static bool $shouldRegisterNavigation = false;

    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make('Fully signed in.')]);
    }
}
