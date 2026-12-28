<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The account desk's home, which any signed-in account reaches.
 */
#[AsLiveComponent]
final class AccountHomePage extends Page
{
    protected static ?string $slug = '/';

    protected static ?string $title = 'Account desk';
}
