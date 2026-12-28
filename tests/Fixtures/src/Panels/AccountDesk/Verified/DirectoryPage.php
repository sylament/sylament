<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Schemas\Components\LiveComponent;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page that opens to a user whose address is not verified and draws the application's own {@see MembersSearch}.
 */
#[AsLiveComponent]
final class DirectoryPage extends Page
{
    protected static ?string $slug = 'directory';

    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([LiveComponent::make(MembersSearch::class)->key('search')]);
    }
}
