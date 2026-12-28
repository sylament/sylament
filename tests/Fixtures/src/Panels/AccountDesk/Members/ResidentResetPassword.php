<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Tests\Fixtures\Entity\Resident;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Sets the password of a user who names the hasher of it.
 */
#[AsLiveComponent]
final class ResidentResetPassword extends ResetPassword
{
    protected string $userClass = Resident::class;
}
