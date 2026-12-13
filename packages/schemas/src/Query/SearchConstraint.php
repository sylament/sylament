<?php

declare(strict_types=1);

namespace Sylament\Schemas\Query;

use Doctrine\DBAL\Platforms\DB2Platform;
use Doctrine\DBAL\Platforms\OraclePlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\GuidType;
use Doctrine\DBAL\Types\StringType;
use Doctrine\DBAL\Types\TextType;
use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\QueryBuilder;

/**
 * @internal
 */
final class SearchConstraint
{
    /**
     * @param class-string|null $class the entity the path's alias stands for, when the builder does not declare that alias — a subselect's
     */
    public static function like(QueryBuilder $query, string $path, string $search, ?bool $forceCaseInsensitive, ?string $class = null): Comparison
    {
        $platform = $query->getEntityManager()->getConnection()->getDatabasePlatform();
        $isPostgreSql = $platform instanceof PostgreSQLPlatform;
        $caseInsensitive = $forceCaseInsensitive ?? $isPostgreSql;
        $operand = $isPostgreSql && self::holdsNoCharacterData($query, $path, $class) ? "CONCAT({$path}, '')" : $path;

        $parameter = 'sylament_search_' . count($query->getParameters());
        $escapes = ['!' => '!!', '[' => '![', '%' => '!%', '_' => '!_'];

        if ($platform instanceof OraclePlatform || $platform instanceof DB2Platform) {
            unset($escapes['[']);
        }

        $escaped = strtr($search, $escapes);

        if ($caseInsensitive) {
            $query->setParameter($parameter, '%' . mb_strtolower($escaped) . '%');

            return $query->expr()->like("LOWER({$operand})", ":{$parameter} ESCAPE '!'");
        }

        $query->setParameter($parameter, '%' . $escaped . '%');

        return $query->expr()->like($operand, ":{$parameter} ESCAPE '!'");
    }

    /**
     * Whether the path reads a mapped field whose type is neither a `TextType`
     * nor a `StringType` other than a `GuidType` — a value PostgreSQL compares
     * with `LIKE` only once it is text. False for a path it cannot resolve.
     *
     * @param class-string|null $class
     */
    private static function holdsNoCharacterData(QueryBuilder $query, string $path, ?string $class): bool
    {
        if (!str_contains($path, '.')) {
            return false;
        }

        [$alias, $field] = explode('.', $path, 2);
        $class ??= QueryAliases::classOf($query, $alias);

        if ($class === null) {
            return false;
        }

        $metadata = $query->getEntityManager()->getClassMetadata($class);
        $type = $metadata->hasField($field) ? $metadata->getTypeOfField($field) : null;

        if ($type === null) {
            return false;
        }

        $instance = $query->getEntityManager()->getConnection()->getConfiguration()->getTypeProvider()->get($type);

        return !$instance instanceof TextType && (!$instance instanceof StringType || $instance instanceof GuidType);
    }
}
