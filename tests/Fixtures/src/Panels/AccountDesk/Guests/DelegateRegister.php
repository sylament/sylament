<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Pages\Register;
use Sylament\Tests\Fixtures\Entity\Delegate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Registers delegates, whose chapter no field of the form asks for: it gives each one the chapter "north", save one
 * named "Unplaced", whose chapter it leaves blank, and signs nobody in, since the desk's firewall loads accounts.
 */
#[AsLiveComponent]
final class DelegateRegister extends Register
{
    public const string UNPLACED = 'Unplaced';

    protected string $userClass = Delegate::class;

    protected function makeUser(array $data): Delegate
    {
        return new Delegate(($data['name'] ?? null) === self::UNPLACED ? '' : 'north');
    }

    protected function signIn(object $user): ?Response
    {
        return null;
    }
}
