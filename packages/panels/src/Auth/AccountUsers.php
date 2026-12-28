<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use Closure;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use ReflectionClass;
use SensitiveParameter;
use Stringable;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Schemas\State\PropertyAccessor;
use Sylament\Schemas\State\RecordManager;
use Sylament\Support\Exceptions\Halt;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Throwable;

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
     * Runs the work on the user as a write of the property leaves them, then puts every property the write changed back
     * past the setters, because a setter may normalize the value, stamp a date or record an event.
     *
     * An object the setter edits in place, such as a collection, keeps the edit, and so does a readonly or hooked property
     * it is the first to write.
     *
     * @template TResult
     *
     * @param Closure(): TResult $work
     *
     * @return TResult
     */
    public function preview(UserInterface $user, string $property, ?string $value, Closure $work): mixed
    {
        $values = [];
        $uninitialized = [];

        for ($class = new ReflectionClass($user); $class !== false; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $reflection) {
                if ($reflection->isStatic() || $reflection->isVirtual()) {
                    continue;
                }

                if ($reflection->isInitialized($user)) {
                    $values[] = [$reflection, $reflection->getRawValue($user)];
                } elseif (! $reflection->isReadOnly() && ! $reflection->hasHooks()) {
                    $uninitialized[] = $reflection;
                }
            }
        }

        try {
            $this->write($user, $property, $value);

            return $work();
        } finally {
            foreach ($values as [$reflection, $previousValue]) {
                if (! $reflection->isInitialized($user) || $reflection->getRawValue($user) !== $previousValue) {
                    $reflection->setRawValue($user, $previousValue);
                }
            }

            // Doctrine loads a user without its constructor, so a typed property that only this sets was uninitialized before the write.
            foreach ($uninitialized as $reflection) {
                if ($reflection->isInitialized($user)) {
                    $name = $reflection->name;
                    Closure::bind(function () use ($name): void {
                        unset($this->{$name});
                    }, $user, $reflection->class)?->__invoke();
                }
            }
        }
    }

    /**
     * Hashes a password with the hasher `security.yaml` configures for the user, who may name one, or for the class of
     * one who does not exist yet.
     *
     * @param UserInterface|class-string<UserInterface> $user
     */
    public function hashPassword(UserInterface|string $user, #[SensitiveParameter] string $password): string
    {
        $passwordHashers = $this->passwordHashers ?? throw $this->missingSecurityBundle();

        return $passwordHashers->getPasswordHasher($user instanceof UserInterface && ! $user instanceof PasswordAuthenticatedUserInterface ? $user::class : $user)->hash($password);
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
     * Runs the work in a transaction that first locks the user's row and reads the user again from it, then flushes.
     *
     * A halt commits what was flushed before it unless it asks for a rollback, and a validation error rolls back; after
     * either the manager stays open for what the page still draws. Any other throwable rolls back and closes it, as
     * `wrapInTransaction()` does.
     *
     * @template TResult
     *
     * @param Closure(): TResult $work
     * @param bool               $shouldRefresh false for a user who holds changes the work is to store, which another read would drop
     *
     * @return TResult
     *
     * @throws AccessDeniedException when the user is the signed-in one, and another session stored a new password since this request loaded them
     * @throws Throwable             what the work or its flush throws
     */
    public function transaction(UserInterface $user, Closure $work, bool $shouldRefresh = true): mixed
    {
        $manager = $this->getManager($user::class);
        $connection = $manager->getConnection();
        $connection->beginTransaction();

        try {
            $this->lock($manager, $user, $shouldRefresh);

            $result = $work();

            $manager->flush();
            $connection->commit();

            return $result;
        } catch (Halt $halt) {
            $halt->shouldRollbackDatabaseTransaction() ? $connection->rollBack() : $connection->commit();

            throw $halt;
        } catch (ValidationException $exception) {
            $connection->rollBack();

            throw $exception;
        } catch (Throwable $exception) {
            $manager->close();

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @throws AccessDeniedException when the user is the signed-in one, and another session stored a new password
     */
    private function lock(EntityManagerInterface $manager, UserInterface $user, bool $shouldRefresh): void
    {
        $passwordField = $this->tokenStorage?->getToken()?->getUser() === $user ? $this->findPasswordField($manager, $user) : null;

        // The read takes the lock itself, because MySQL answers a plain one from before the lock inside a transaction the application opened earlier.
        // PostgreSQL refuses to lock an outer join, which the read of a user with an inverse one-to-one holds, and answers a plain read from the row as it is.
        $readLock = $manager->getConnection()->getDatabasePlatform() instanceof PostgreSQLPlatform ? LockMode::NONE : LockMode::PESSIMISTIC_WRITE;

        if ($readLock === LockMode::NONE || ($passwordField === null && ! $shouldRefresh)) {
            $manager->lock($user, LockMode::PESSIMISTIC_WRITE);
        }

        if ($passwordField === null) {
            if ($shouldRefresh) {
                $manager->refresh($user, $readLock);
            }

            return;
        }

        $metadata = $manager->getClassMetadata($user::class);
        // One this request stored past the unit of work, in a statement of the application's own, is on the user alone.
        $password = $metadata->getFieldValue($user, $passwordField);
        $ownPasswords = [$password, $manager->getUnitOfWork()->getOriginalEntityData($user)[$passwordField] ?? $password];

        if ($shouldRefresh) {
            $manager->refresh($user, $readLock);
            $storedPassword = $metadata->getFieldValue($user, $passwordField);
        } else {
            $storedPassword = UserRow::read($manager, $user, [$passwordField], $readLock)[$passwordField] ?? null;
        }

        if (in_array($storedPassword, $ownPasswords, true)) {
            return;
        }

        // Security: the user keeps the password this session signed in with, because the new one in the session would let it outlive the change that ends it.
        $metadata->setFieldValue($user, $passwordField, $password);

        throw new AccessDeniedException('Another session changed the password of the signed-in user while this request ran.');
    }

    /**
     * The mapped field `getPassword()` reads, whatever the user class calls it.
     */
    private function findPasswordField(EntityManagerInterface $manager, UserInterface $user): ?string
    {
        $password = $user instanceof PasswordAuthenticatedUserInterface ? $user->getPassword() : null;

        if ($password === null) {
            return null;
        }

        $metadata = $manager->getClassMetadata($user::class);

        // `password` comes first, because an empty one may equal another empty field.
        return array_find(
            ['password', ...$metadata->getFieldNames()],
            static fn(string $field): bool => $metadata->hasField($field) && $metadata->getFieldValue($user, $field) === $password,
        );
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
