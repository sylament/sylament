<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Concerns;

use LogicException;
use Sylament\Panels\Auth\AccountUsers;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Service\Attribute\Required;

trait HasUserClass
{
    /**
     * The class of the users the page works on, when the request's firewall cannot tell it.
     *
     * @var class-string<UserInterface>
     */
    protected string $userClass;

    private ?AccountUsers $accountUsers = null;

    /**
     * @internal
     */
    #[Required]
    public function setAccountUsers(AccountUsers $accountUsers): void
    {
        $this->accountUsers = $accountUsers;
    }

    /**
     * @return class-string<UserInterface>
     */
    protected function getUserClass(): string
    {
        return $this->userClass ?? $this->getAccountUsers()->getUserClass();
    }

    /**
     * @internal
     */
    protected function getAccountUsers(): AccountUsers
    {
        return $this->accountUsers
            ?? throw new LogicException(sprintf('%s has no account services: register the class as an autowired service, so its #[Required] setters run.', static::class));
    }
}
