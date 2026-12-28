<?php

declare(strict_types=1);

namespace Sylament\Panels\Models\Contracts;

/**
 * A user whose email address a panel with `emailVerification()` asks to have verified. Each method answers from the
 * object or changes it; the panel saves the change.
 */
interface MustVerifyEmail
{
    public function getEmailForVerification(): string;

    public function hasVerifiedEmail(): bool;

    public function markEmailAsVerified(): void;

    public function markEmailAsUnverified(): void;
}
