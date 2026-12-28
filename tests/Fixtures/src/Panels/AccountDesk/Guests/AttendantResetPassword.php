<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Tests\Fixtures\Entity\Attendant;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Looks its users up by the root of a hierarchy, so the user it finds may be of a class below it.
 */
#[AsLiveComponent]
final class AttendantResetPassword extends ResetPassword
{
    protected string $userClass = Attendant::class;
}
