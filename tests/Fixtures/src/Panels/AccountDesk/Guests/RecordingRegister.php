<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Pages\Register;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Records each hook and seam of the registration in the order it runs, with the kind of password those handed the data
 * or the user see. Its mutator writes the name in capitals, adds a referrer no field maps for "Referred", and its last
 * hook halts for "Halted".
 */
#[AsLiveComponent]
final class RecordingRegister extends Register
{
    public function __construct(
        private readonly HookLog $hookLog,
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

    protected function mutateFormDataBeforeRegister(array $data): array
    {
        $this->hookLog->record('mutateFormDataBeforeRegister: ' . $this->describePassword($data['password'] ?? null));

        $name = $data['name'] ?? null;

        return match ($name) {
            'Referred' => [...$data, 'referrer' => 'ada'],
            default => [...$data, 'name' => is_string($name) ? mb_strtoupper($name) : $name],
        };
    }

    protected function beforeRegister(): void
    {
        $this->hookLog->record('beforeRegister');
    }

    protected function makeUser(array $data): object
    {
        $this->hookLog->record('makeUser: ' . $this->describePassword($data['password'] ?? null));

        return parent::makeUser($data);
    }

    protected function handleRegistration(object $user): object
    {
        $this->hookLog->record('handleRegistration: ' . $this->describePassword($user instanceof Account ? $user->password : null));

        return parent::handleRegistration($user);
    }

    protected function afterRegister(): void
    {
        $this->hookLog->record('afterRegister');

        if (($this->data['name'] ?? null) === 'Halted') {
            $this->halt();
        }
    }

    private function describePassword(mixed $password): string
    {
        return match (true) {
            ! is_string($password) => 'none',
            password_get_info($password)['algo'] !== null => 'hashed',
            default => 'plain',
        };
    }
}
