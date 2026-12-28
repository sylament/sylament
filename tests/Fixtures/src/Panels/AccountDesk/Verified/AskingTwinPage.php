<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Tests\Fixtures\Panels\GatedDesk\PingPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page at the {@see AskingPage}'s path that asks for no verified address of its own.
 */
#[AsLiveComponent]
final class AskingTwinPage extends PingPage
{
    protected static ?string $slug = 'asking';
}
