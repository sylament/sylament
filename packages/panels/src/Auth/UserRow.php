<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use BackedEnum;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\Identity\RecordKey;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @internal
 */
final class UserRow
{
    /**
     * What the user's row holds for mapped fields, each as the class metadata reads it off a user, an enum its
     * `enumType` names as the backing value. A closed manager answers too, and the user the manager holds stays as it is.
     *
     * @param non-empty-list<string> $fields
     *
     * @return array<string, mixed>|null null when no row has the user's key
     */
    public static function read(EntityManagerInterface $manager, UserInterface $user, array $fields, ?LockMode $lockMode = null): ?array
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

        $select = $query->where($isUser)->getQuery();

        if ($lockMode instanceof LockMode) {
            $select->setLockMode($lockMode);
        }

        $row = $select->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);

        if (! is_array($row)) {
            return null;
        }

        $metadata = $manager->getClassMetadata($user::class);
        $values = [];

        foreach ($fields as $index => $field) {
            $value = $row["field_{$index}"] ?? null;
            $values[$field] = $metadata->getFieldMapping($field)->enumType === null ? $value : self::unwrapEnums($value);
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
}
