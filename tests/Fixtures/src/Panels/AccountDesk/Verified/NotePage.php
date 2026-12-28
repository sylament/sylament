<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Tests\Fixtures\Panels\GatedDesk\PingPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * A page whose path names the note it shows, so a test can open it under a path holding an encoded character.
 */
#[AsLiveComponent]
final class NotePage extends PingPage
{
    protected static ?string $slug = 'notes/{note}';

    protected static bool $shouldRegisterNavigation = false;

    #[LiveProp]
    public string $note = '';
}
