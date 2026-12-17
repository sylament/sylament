<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page of the sign-in desk the `signin_desk` firewall guards with `FreshSignInVoter`'s attribute: a fully signed-in
 * user is sent to the login page to re-authenticate for it.
 */
#[AsLiveComponent]
final class FreshPage extends Page
{
    protected static ?string $slug = 'fresh';

    protected static bool $shouldRegisterNavigation = false;

    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make('Freshly signed in.')]);
    }
}
