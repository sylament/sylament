<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Pages\SimplePage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A simple page of the sign-in desks, whose strip holds the user menu.
 */
#[AsLiveComponent]
final class SimpleDeskPage extends SimplePage
{
    protected static ?string $slug = 'simple';
}
