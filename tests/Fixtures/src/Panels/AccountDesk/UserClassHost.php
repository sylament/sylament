<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Sylament\Panels\Auth\Concerns\HasUserClass;

/**
 * Answers the user class as a guest page does, off the request's firewall.
 */
class UserClassHost
{
    use HasUserClass {
        getUserClass as public;
    }
}
