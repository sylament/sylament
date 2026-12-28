<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Doctrine\DBAL\Types\ConversionException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Auth\Http\Controllers\BlockEmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailChangeVerificationController;
use Sylament\Panels\Auth\Http\Controllers\EmailVerificationController;
use Sylament\Panels\Auth\UserRow;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use WeakMap;

/**
 * Puts the signed-in user's fields back to what is stored when a panel request that writes ends: SecurityBundle writes
 * the token's user into the session then, so an identifier or password a refused save left on it would sign the user
 * out on the next request. An impersonator is in the session too, behind the user they impersonate.
 *
 * @internal
 */
class RestoreSignedInUserListener
{
    /**
     * The controllers of the links an account email carries, which write to the signed-in user outside a live request.
     */
    private const array LINK_CONTROLLERS = [
        EmailVerificationController::class,
        EmailChangeVerificationController::class,
        BlockEmailChangeVerificationController::class,
    ];

    /**
     * @var WeakMap<Request, list<array{user: UserInterface, manager: EntityManagerInterface, identifier: array<string, mixed>, fields: array<string, mixed>}>>
     */
    private readonly WeakMap $loaded;

    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ?ManagerRegistry $managerRegistry,
    ) {
        $this->loaded = new WeakMap();
    }

    /**
     * Keeps the mapped values of each user the token holds, before UX hydrates a component and anything can write to them.
     */
    public function keep(ControllerEvent $event): void
    {
        $request = $event->getRequest();

        if (! $event->isMainRequest() || ! $this->writes($request)) {
            return;
        }

        $loaded = [];

        for ($token = $this->tokenStorage->getToken(); $token instanceof TokenInterface; $token = $token instanceof SwitchUserToken ? $token->getOriginalToken() : null) {
            $user = $token->getUser();
            $manager = $user instanceof UserInterface ? $this->managerRegistry?->getManagerForClass($user::class) : null;

            if ($user instanceof UserInterface && $manager instanceof EntityManagerInterface && $manager->contains($user)) {
                $loaded[] = $this->load($user, $manager);
            }
        }

        $this->loaded[$request] = $loaded;
    }

    /**
     * Keeps a changed value this request stored, and puts each user back to what they were for any other.
     */
    public function putBack(ResponseEvent $event): void
    {
        foreach ($this->loaded[$event->getRequest()] ?? [] as $loaded) {
            $this->restore(...$loaded);
        }
    }

    /**
     * @return array{user: UserInterface, manager: EntityManagerInterface, identifier: array<string, mixed>, fields: array<string, mixed>}
     */
    private function load(UserInterface $user, EntityManagerInterface $manager): array
    {
        $metadata = $manager->getClassMetadata($user::class);
        $identifier = [];
        $fields = [];

        foreach ($metadata->identifier as $field) {
            $identifier[$field] = $metadata->getFieldValue($user, $field);
        }

        foreach (array_diff($metadata->getFieldNames(), $metadata->identifier) as $field) {
            $fields[$field] = $metadata->getFieldValue($user, $field);
        }

        return ['user' => $user, 'manager' => $manager, 'identifier' => $identifier, 'fields' => $fields];
    }

    /**
     * @param array<string, mixed> $identifier
     * @param array<string, mixed> $fields
     */
    private function restore(UserInterface $user, EntityManagerInterface $manager, array $identifier, array $fields): void
    {
        $metadata = $manager->getClassMetadata($user::class);

        // Security: always, because Doctrine stores no new identifier, and one left on the user could name another in the session.
        foreach ($identifier as $field => $value) {
            if ($metadata->getFieldValue($user, $field) !== $value) {
                $metadata->setFieldValue($user, $field, $value);
            }
        }

        $changedFields = array_keys(array_filter(
            $fields,
            fn(mixed $value, string $field): bool => ! $this->isSame($manager, $metadata, $field, $metadata->getFieldValue($user, $field), $value),
            ARRAY_FILTER_USE_BOTH,
        ));

        if ($changedFields === []) {
            return;
        }

        $row = UserRow::read($manager, $user, $changedFields);
        $recorded = $manager->getUnitOfWork()->getOriginalEntityData($user);
        $values = [];

        foreach ($changedFields as $field) {
            if ($row !== null && $this->isSame($manager, $metadata, $field, $metadata->getFieldValue($user, $field), $row[$field])) {
                continue;
            }

            // Security: a value only the row holds is never taken over, since another session may have stored it, such as a password whose change ends this session.
            // It may also be what this request stored, spelled another way, as a row does a decimal; the unit of work has that as it was flushed.
            $values[$field] = $row === null || $this->isSame($manager, $metadata, $field, $fields[$field], $row[$field]) || ! array_key_exists($field, $recorded)
                ? $fields[$field]
                : $recorded[$field];
        }

        foreach ($metadata->embeddedClasses as $property => $embeddable) {
            $isEmbedded = static fn(string $field): bool => str_starts_with($field, "{$property}.");

            // One that a readonly property holds is still the object it was loaded with, and takes the write itself.
            if ($embeddable->declaredField !== null || ! array_any(array_keys($values), $isEmbedded) || $metadata->getPropertyAccessor($property)?->getUnderlyingReflector()->isReadOnly() === true) {
                continue;
            }

            foreach (array_filter($metadata->getFieldNames(), $isEmbedded) as $field) {
                $values += [$field => $metadata->getFieldValue($user, $field)];
            }

            // Built anew from all its fields, as a load builds it, because a readonly one refuses a write to them.
            $metadata->setFieldValue($user, $property, $manager->getClassMetadata($embeddable->class)->newInstance());
        }

        foreach ($values as $field => $value) {
            $metadata->setFieldValue($user, $field, $value);
        }
    }

    /**
     * Whether a flush would write the same value for both, since a row hands back another object than the one it stored.
     *
     * @param ClassMetadata<UserInterface> $metadata
     */
    private function isSame(EntityManagerInterface $manager, ClassMetadata $metadata, string $field, mixed $value, mixed $otherValue): bool
    {
        if (! is_object($value) || ! is_object($otherValue)) {
            return $value === $otherValue;
        }

        $connection = $manager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $type = $connection->getConfiguration()->getTypeProvider()->get($metadata->getFieldMapping($field)->type);

        try {
            return $type->convertToDatabaseValue($value, $platform) === $type->convertToDatabaseValue($otherValue, $platform);
        } catch (ConversionException) {
            // An object the field's type refuses was never stored.
            return false;
        }
    }

    private function writes(Request $request): bool
    {
        return ($request->attributes->get('_canonical_route') ?? $request->attributes->get('_route')) === SylamentPanelsBundle::LIVE_ROUTE
            || in_array($request->attributes->get('_controller'), self::LINK_CONTROLLERS, true);
    }
}
