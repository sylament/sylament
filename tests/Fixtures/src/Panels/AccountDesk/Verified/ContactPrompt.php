<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An application's own prompt, overriding `getVerifiable()` under the return type Filament gives it: it asks a contact,
 * which is no user a link can be signed for, to verify an address.
 */
#[AsLiveComponent]
final class ContactPrompt extends EmailVerificationPrompt
{
    protected function getVerifiable(): MustVerifyEmail
    {
        return new class implements MustVerifyEmail {
            public function getEmailForVerification(): string
            {
                return 'contact@example.com';
            }

            public function hasVerifiedEmail(): bool
            {
                return false;
            }

            public function markEmailAsVerified(): void {}

            public function markEmailAsUnverified(): void {}
        };
    }
}
