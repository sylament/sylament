<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles;

use Doctrine\ORM\EntityManagerInterface;
use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Records each hook and what the save mutator is handed in the request's {@see HookLog}, and acts on the name or the email
 * typed: it adds a value no field maps ({@see self::NICKNAMED_NAME}), clears the email as a form with an optional one
 * does ({@see self::CLEARING_NAME}), halts the write ({@see self::HALTING_NAME}), and stands in for another request that
 * stores something between this one's validation and its flush, giving Bob's account the email
 * ({@see self::CONTESTED_EMAIL}), verifying the stored address ({@see self::VERIFIED_MEANWHILE_NAME}) or changing the
 * password ({@see self::PASSWORD_CHANGED_MEANWHILE_NAME}).
 */
#[AsLiveComponent]
final class HookedProfile extends EditProfile
{
    public const string HALTING_NAME = 'Halted';

    public const string VERIFIED_MEANWHILE_NAME = 'Verified meanwhile';

    public const string PASSWORD_CHANGED_MEANWHILE_NAME = 'Password changed meanwhile';

    public const string NICKNAMED_NAME = 'Nicknamed';

    public const string CLEARING_NAME = 'Clearing';

    public const string CONTESTED_EMAIL = 'contested@example.com';

    public function __construct(
        private readonly HookLog $hookLog,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    protected function beforeFill(): void
    {
        $this->hookLog->record('beforeFill');
    }

    protected function afterFill(): void
    {
        $this->hookLog->record('afterFill');
    }

    protected function beforeValidate(): void
    {
        $this->hookLog->record('beforeValidate');
    }

    protected function afterValidate(): void
    {
        $this->hookLog->record('afterValidate');
    }

    protected function beforeSave(): void
    {
        $this->hookLog->record('beforeSave');

        if (($this->data['email'] ?? null) === self::CONTESTED_EMAIL) {
            $this->entityManager->createQuery('UPDATE ' . Account::class . ' account SET account.email = :email WHERE account.email = :previousEmail')->execute(['email' => self::CONTESTED_EMAIL, 'previousEmail' => 'bob@example.com']);
        }

        if (($this->data['name'] ?? null) === self::VERIFIED_MEANWHILE_NAME) {
            $this->entityManager->createQuery('UPDATE ' . Account::class . ' account SET account.isVerified = true')->execute();
        }

        if (($this->data['name'] ?? null) === self::PASSWORD_CHANGED_MEANWHILE_NAME) {
            $this->entityManager->createQuery('UPDATE ' . Account::class . " account SET account.password = 'another hash'")->execute();
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $password = $data['password'] ?? null;

        $this->hookLog->record('mutateFormDataBeforeSave: ' . (is_string($password) ? password_get_info($password)['algoName'] : 'no password'));

        return match ($data['name'] ?? null) {
            self::NICKNAMED_NAME => [...$data, 'nickname' => 'Countess'],
            self::CLEARING_NAME => [...$data, 'email' => null],
            default => $data,
        };
    }

    protected function handleRecordUpdate(object $user): object
    {
        $this->hookLog->record('handleRecordUpdate');

        if ($user instanceof Account && $user->name === self::HALTING_NAME) {
            $this->halt();
        }

        return parent::handleRecordUpdate($user);
    }

    protected function afterSave(): void
    {
        $this->hookLog->record('afterSave');
    }
}
