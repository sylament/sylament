<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use BackedEnum;
use Closure;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use SensitiveParameter;
use Stringable;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Schemas\State\PropertyAccessor;
use Sylament\Schemas\State\RecordManager;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Finds, reads, writes and saves the application's users for the account pages and the links they send, over the entity
 * provider of the request's firewall. A kernel without SecurityBundle or DoctrineBundle builds it, and its use throws.
 *
 * @internal
 */
class AccountUsers
{
    /**
     * @param array<string, class-string<UserInterface>> $userClasses each entity provider's service id and its class
     */
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly PropertyAccessor $propertyAccessor,
        private readonly array $userClasses,
        private readonly ?ManagerRegistry $managerRegistry,
        private readonly ?TokenStorageInterface $tokenStorage,
        private readonly ?PasswordHasherFactoryInterface $passwordHashers,
    ) {}

    /**
     * @return class-string<UserInterface>|null null for a provider that is no Doctrine entity provider
     */
    public function getProviderUserClass(string $providerId): ?string
    {
        return $this->userClasses[$providerId] ?? null;
    }

    /**
     * The entity class the provider of the request's firewall loads.
     *
     * @return class-string<UserInterface>
     *
     * @throws LogicException when no firewall covers the request, or its provider is no entity provider
     */
    public function getUserClass(): string
    {
        if (! $this->tokenStorage instanceof TokenStorageInterface) {
            throw $this->missingSecurityBundle();
        }

        $firewall = $this->currentUser->getFirewallName()
            ?? throw new LogicException('No firewall covers this request, so the class of its users is unknown: cover the panel\'s path with a firewall in security.yaml, or set $userClass on the page.');
        $providerId = $this->currentUser->getFirewallProviderId();

        return ($providerId !== null ? $this->getProviderUserClass($providerId) : null)
            ?? throw new LogicException(sprintf('The firewall "%s" loads its users through no Doctrine entity provider, so their class is unknown: give it an "entity" provider in security.yaml, or set $userClass on the page.', $firewall));
    }

    /**
     * The signed-in user, held by a Doctrine manager.
     *
     * @throws AccessDeniedException for a guest
     * @throws LogicException        when no manager holds the user
     */
    public function getUser(): UserInterface
    {
        $user = $this->getTokenStorage()->getToken()?->getUser()
            ?? throw new AccessDeniedException('Only a signed-in user has an account.');

        if (RecordManager::find($this->getManagerRegistry(), $user::class)?->contains($user) !== true) {
            throw new LogicException(sprintf('No Doctrine manager holds the signed-in user, a %s, so its account can be neither read nor saved: load it through an "entity" provider in security.yaml.', $user::class));
        }

        return $user;
    }

    /**
     * @template TUser of UserInterface
     *
     * @param class-string<TUser>  $userClass
     * @param array<string, mixed> $criteria
     *
     * @return ?TUser
     */
    public function find(string $userClass, array $criteria): ?UserInterface
    {
        return $this->getManager($userClass)->getRepository($userClass)->findOneBy($criteria);
    }

    public function read(UserInterface $user, string $property): ?string
    {
        $value = $this->propertyAccessor->getFromRecord($user, $property);

        return match (true) {
            $value === null, is_string($value) => $value,
            $value instanceof Stringable => (string) $value,
            default => throw new LogicException(sprintf('The account pages read "%s" of %s as a string, and it holds a %s.', $property, $user::class, get_debug_type($value))),
        };
    }

    public function write(UserInterface $user, string $property, #[SensitiveParameter] ?string $value): void
    {
        $this->propertyAccessor->setOnRecord($user, $property, $value);
    }

    /**
     * Hashes a password with the hasher `security.yaml` configures for the user class.
     *
     * @param class-string<UserInterface> $userClass
     */
    public function hashPassword(string $userClass, #[SensitiveParameter] string $password): string
    {
        $passwordHashers = $this->passwordHashers ?? throw $this->missingSecurityBundle();

        return $passwordHashers->getPasswordHasher($userClass)->hash($password);
    }

    public function getKey(UserInterface $user): string
    {
        return RecordKey::of($this->getManager($user::class), $user);
    }

    public function save(object $user): void
    {
        $manager = $this->getManager($user::class);

        $manager->persist($user);
        $manager->flush();
    }

    /**
     * Runs the work in a transaction that first locks the user's row and reads it again, then flushes. A throwable
     * closes the manager, as `wrapInTransaction()` does.
     *
     * @template TResult
     *
     * @param Closure(): TResult $work
     *
     * @return TResult
     */
    public function transaction(UserInterface $user, Closure $work): mixed
    {
        $manager = $this->getManager($user::class);

        return $manager->wrapInTransaction(static function () use ($manager, $user, $work): mixed {
            $manager->refresh($user, LockMode::PESSIMISTIC_WRITE);

            return $work();
        });
    }

    /**
     * What the user's row holds for mapped fields, each as the class metadata reads it off a user, an enum as its backing
     * value. A closed manager answers too, and the user the manager holds stays as it is.
     *
     * @param non-empty-list<string> $fields
     *
     * @return array<string, mixed>|null null when no row has the user's key
     */
    public static function readRow(EntityManagerInterface $manager, UserInterface $user, array $fields): ?array
    {
        $key = RecordKey::find($manager, $user);
        $query = $manager->createQueryBuilder()->from($user::class, 'user');
        $isUser = $key === null ? null : IdentifierConstraint::equals($query, 'user', $user::class, $key, 'key');

        if ($isUser === null) {
            return null;
        }

        foreach ($fields as $index => $field) {
            $query->addSelect("user.{$field} AS field_{$index}");
        }

        $row = $query->where($isUser)->getQuery()->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);

        if (! is_array($row)) {
            return null;
        }

        $values = [];

        foreach ($fields as $index => $field) {
            $values[$field] = self::unwrapEnums($row["field_{$index}"] ?? null);
        }

        return $values;
    }

    private static function unwrapEnums(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            is_array($value) => array_map(self::unwrapEnums(...), $value),
            default => $value,
        };
    }

    /**
     * @param class-string $class
     */
    private function getManager(string $class): EntityManagerInterface
    {
        return RecordManager::of($this->getManagerRegistry(), $class);
    }

    private function getManagerRegistry(): ManagerRegistry
    {
        return $this->managerRegistry
            ?? throw new LogicException('The account pages read and save their users through Doctrine: install doctrine/doctrine-bundle and register it.');
    }

    private function getTokenStorage(): TokenStorageInterface
    {
        return $this->tokenStorage ?? throw $this->missingSecurityBundle();
    }

    private function missingSecurityBundle(): LogicException
    {
        return new LogicException('The account pages work on the users of a firewall: install symfony/security-bundle and register it.');
    }
}
