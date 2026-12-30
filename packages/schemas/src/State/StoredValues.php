<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use BackedEnum;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use ReflectionClass;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\Identity\IdentifierFields;
use Sylament\Schemas\Identity\RecordKey;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\AbstractUid;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;
use UnitEnum;
use WeakMap;

/**
 * What the database holds for a record, whatever has been written onto it since. Doctrine's original data answers for a
 * record nothing tried to save in this request. A flush or a computed change set moves that data to what was written,
 * which a rollback or a veto leaves behind, so such a record is read from the database again.
 *
 * Security: this answers for what a client did not write, so what cannot be read counts as not stored, and what cannot
 * be compared counts as differing.
 *
 * @internal
 */
class StoredValues implements ResetInterface
{
    /**
     * The records a flush writes, and those they point at, whose collections it changes: by class and identifier, so one
     * read anew after the manager was cleared counts too.
     *
     * @var array<string, true>
     */
    private array $flushedKeys = [];

    /**
     * The records a flush inserts or updates, which some manager has to keep holding to say what differs.
     *
     * @var array<string, array{class-string, array<array-key, mixed>}>
     */
    private array $writtenKeys = [];

    private bool $hasDeletedUnsavedValues = false;

    /**
     * @var WeakMap<object, array<string, array<array-key, mixed>|null>>
     */
    private WeakMap $rows;

    public function __construct(
        private readonly ?ManagerRegistry $managers = null,
        private readonly ?RequestStack $requests = null,
    ) {
        $this->rows = new WeakMap();
    }

    public function reset(): void
    {
        $this->rows = new WeakMap();
        $this->flushedKeys = [];
        $this->writtenKeys = [];
        $this->hasDeletedUnsavedValues = false;
    }

    /**
     * Runs before every other listener, so one that refuses the flush leaves it noted.
     */
    public function onFlush(OnFlushEventArgs $event): void
    {
        $manager = $event->getObjectManager();
        $unit = $manager->getUnitOfWork();

        foreach ([...$unit->getScheduledEntityInsertions(), ...$unit->getScheduledEntityUpdates()] as $record) {
            $this->noteWritten($manager, $record);
        }

        foreach ($unit->getScheduledEntityDeletions() as $record) {
            // An orphan's change set is computed before it is scheduled for removal, which moves its original data.
            $this->hasDeletedUnsavedValues = $this->hasDeletedUnsavedValues || $unit->getEntityChangeSet($record) !== [] || $this->holdsUnsavedValues($manager, $record);
            $this->note($manager, $record);
            $this->noteRelated($manager, $record);
            unset($this->writtenKeys[$this->findKey($manager, $record) ?? '']);
        }

        foreach ([...$unit->getScheduledCollectionUpdates(), ...$unit->getScheduledCollectionDeletions()] as $collection) {
            $owner = $collection->getOwner();

            if ($owner !== null) {
                $this->noteWritten($manager, $owner);
            }

            foreach ([...$collection->getSnapshot(), ...$collection->unwrap()->toArray()] as $item) {
                if (is_object($item)) {
                    $this->note($manager, $item);
                }
            }
        }
    }

    /**
     * A listener of {@see onFlush()} may write records of its own, which only the write itself names.
     */
    public function postPersist(PostPersistEventArgs $event): void
    {
        $this->noteWritten($event->getObjectManager(), $event->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $event): void
    {
        $this->noteWritten($event->getObjectManager(), $event->getObject());
    }

    /**
     * Whether a path below the record names a place Doctrine maps, by the record's class alone.
     *
     * @param list<string> $segments
     */
    public function isMapped(object $record, array $segments): bool
    {
        $manager = $this->findManager($record) ?? $this->managers?->getManagerForClass($record::class);

        return $manager instanceof EntityManagerInterface
            && $this->isMappedBelow($manager, $manager->getClassMetadata($record::class), $segments);
    }

    /**
     * The values the database holds at a path below the record, leniently about the keys a form's items have of their
     * own: a list matches a key it does not have, a scalar is found under any further key, and behind a to-many
     * association the first segment may name one of its records or be left out. Nothing for a record no manager holds,
     * or the database does not.
     *
     * @param list<string> $segments
     *
     * @return list<mixed>
     */
    public function read(object $record, array $segments): array
    {
        $manager = $this->findManager($record);

        if (! $manager instanceof EntityManagerInterface || $segments === [] || ! $manager->getUnitOfWork()->isInIdentityMap($record)) {
            return [];
        }

        if ($this->isFlushed($manager, $record)) {
            return $this->readFromDatabase($manager, $record, $segments);
        }

        $manager->initializeObject($record);
        $original = $manager->getUnitOfWork()->getOriginalEntityData($record);

        if ($original === []) {
            return [];
        }

        $metadata = $manager->getClassMetadata($record::class);

        for ($length = count($segments); $length > 0; $length--) {
            $name = implode('.', array_slice($segments, 0, $length));
            $rest = array_slice($segments, $length);

            if ($metadata->hasField($name)) {
                // An object a column holds is the record's own, so a form may have written into it.
                return $this->isShared($original[$name] ?? null)
                    ? $this->readFromDatabase($manager, $record, $segments)
                    : $this->readBelow($original[$name] ?? null, $rest);
            }

            if (! $metadata->hasAssociation($name)) {
                continue;
            }

            $related = $original[$name] ?? null;

            if (! $related instanceof PersistentCollection) {
                return is_object($related) ? $this->read($related, $rest) : [];
            }

            $related->initialize();
            $values = [];

            foreach (array_filter($related->getSnapshot(), is_object(...)) as $item) {
                array_push($values, ...$this->read($item, $rest), ...$this->read($item, array_slice($rest, 1)));
            }

            return $values;
        }

        return [];
    }

    /**
     * Whether a managed record, or the one given, holds something the database does not. Asked only where a client can
     * have written: in a live request, and in one whose method is not safe.
     */
    public function differ(?object $record = null): bool
    {
        if (! $this->mayHoldClientValues()) {
            return false;
        }

        if ($this->hasDeletedUnsavedValues || ($record !== null && $this->isNeverStored($record))) {
            return true;
        }

        $managers = $this->getManagers();

        foreach ($managers as $manager) {
            if (! $manager->isOpen() || $manager->getUnitOfWork()->getScheduledEntityInsertions() !== []) {
                return true;
            }

            foreach ($manager->getUnitOfWork()->getIdentityMap() as $records) {
                foreach ($records as $managed) {
                    if ($this->isChanged($manager, $managed)) {
                        return true;
                    }
                }
            }
        }

        // What a record a flush wrote held is anybody's guess once no manager holds it.
        return array_any($this->writtenKeys, static fn(array $written): bool => array_all(
            $managers,
            static fn(EntityManagerInterface $manager): bool => $manager->getUnitOfWork()->tryGetById($written[1], $written[0]) === false,
        ));
    }

    private function mayHoldClientValues(): bool
    {
        if (! $this->requests instanceof RequestStack) {
            return true;
        }

        $current = $this->requests->getCurrentRequest();

        if (! $current instanceof Request) {
            return false;
        }

        return array_any(
            [$current, $this->requests->getMainRequest() ?? $current],
            static fn(Request $request): bool => $request->attributes->has('_live_component') || ! $request->isMethodSafe(),
        );
    }

    /**
     * A record of a mapped class that the database holds no row of, as far as any manager knows.
     */
    private function isNeverStored(object $record): bool
    {
        $manager = $this->findManager($record);

        if (! $manager instanceof EntityManagerInterface) {
            return $this->managers?->getManagerForClass($record::class) instanceof ObjectManager;
        }

        return ! $manager->getUnitOfWork()->isUninitializedObject($record) && $manager->getUnitOfWork()->getOriginalEntityData($record) === [];
    }

    /**
     * @return list<EntityManagerInterface>
     */
    private function getManagers(): array
    {
        return array_values(array_filter(
            $this->managers?->getManagers() ?? [],
            static fn(object $manager): bool => $manager instanceof EntityManagerInterface,
        ));
    }

    private function findManager(object $record): ?EntityManagerInterface
    {
        return array_find($this->getManagers(), static fn(EntityManagerInterface $manager): bool => $manager->contains($record));
    }

    private function noteWritten(EntityManagerInterface $manager, object $record): void
    {
        $this->note($manager, $record);
        $this->noteRelated($manager, $record);

        $key = $this->findKey($manager, $record);

        if ($key !== null) {
            $this->writtenKeys[$key] = [
                $manager->getClassMetadata($record::class)->rootEntityName,
                $manager->getUnitOfWork()->getEntityIdentifier($record),
            ];
        }
    }

    private function note(EntityManagerInterface $manager, object $record): void
    {
        $this->rows = new WeakMap();

        $key = $this->findKey($manager, $record);

        if ($key !== null) {
            $this->flushedKeys[$key] = true;
        }
    }

    /**
     * The records a written one points at, before and after: an inverse side is changed by writing the owning one.
     */
    private function noteRelated(EntityManagerInterface $manager, object $record): void
    {
        $unit = $manager->getUnitOfWork();
        $metadata = $manager->getClassMetadata($record::class);
        $original = $unit->getOriginalEntityData($record);
        $changes = $unit->getEntityChangeSet($record);

        foreach ($metadata->getAssociationNames() as $name) {
            if (! $metadata->isSingleValuedAssociation($name)) {
                continue;
            }

            foreach ([$metadata->getFieldValue($record, $name), $original[$name] ?? null, ...(is_array($changes[$name] ?? null) ? $changes[$name] : [])] as $related) {
                if (is_object($related)) {
                    $this->note($manager, $related);
                }
            }
        }
    }

    private function findKey(EntityManagerInterface $manager, object $record): ?string
    {
        $identity = $this->findIdentity($manager, $record);

        return $identity === null ? null : $manager->getClassMetadata($record::class)->rootEntityName . "\0" . $identity;
    }

    private function findIdentity(EntityManagerInterface $manager, object $record): ?string
    {
        if (! $manager->getUnitOfWork()->isInIdentityMap($record)) {
            return null;
        }

        return implode("\0", array_map(
            static fn(mixed $value): string => IdentifierFields::printable($value) ?? '',
            array_values($manager->getUnitOfWork()->getEntityIdentifier($record)),
        ));
    }

    private function isFlushed(EntityManagerInterface $manager, object $record): bool
    {
        return $manager->getUnitOfWork()->getEntityChangeSet($record) !== []
            || ($this->flushedKeys !== [] && isset($this->flushedKeys[$this->findKey($manager, $record) ?? '']));
    }

    /**
     * @param ClassMetadata<object> $metadata
     * @param list<string>          $segments
     */
    private function isMappedBelow(EntityManagerInterface $manager, ClassMetadata $metadata, array $segments): bool
    {
        // A subclass the mapping knows may hold what the class of the association does not.
        $candidates = [$metadata, ...array_map($manager->getClassMetadata(...), $metadata->subClasses)];

        foreach ($candidates as $candidate) {
            for ($length = count($segments); $length > 0; $length--) {
                $name = implode('.', array_slice($segments, 0, $length));
                $rest = array_slice($segments, $length);

                if ($candidate->hasField($name)) {
                    return true;
                }

                if (! $candidate->hasAssociation($name) || $rest === []) {
                    continue;
                }

                $target = $manager->getClassMetadata($candidate->getAssociationTargetClass($name));

                if ($this->isMappedBelow($manager, $target, $rest)
                    || ($candidate->isCollectionValuedAssociation($name) && $this->isMappedBelow($manager, $target, array_slice($rest, 1)))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param list<string> $segments
     *
     * @return list<mixed>
     */
    private function readFromDatabase(EntityManagerInterface $manager, object $record, array $segments): array
    {
        $metadata = $manager->getClassMetadata($record::class);
        $joins = [];
        $this->collectJoins($manager, $metadata, $segments, 'record', $joins);

        $row = $this->queryRow($manager, $record, $joins);

        return $row === null ? [] : $this->readRow($manager, $metadata, $row, $segments);
    }

    /**
     * The associations a path may cross, each joined once, keyed by `alias.name`.
     *
     * @param ClassMetadata<object> $metadata
     * @param list<string>          $segments
     * @param array<string, string> $joins
     */
    private function collectJoins(EntityManagerInterface $manager, ClassMetadata $metadata, array $segments, string $alias, array &$joins): void
    {
        for ($length = count($segments); $length > 0; $length--) {
            $name = implode('.', array_slice($segments, 0, $length));
            $rest = array_slice($segments, $length);

            if (! $metadata->hasAssociation($name) || $rest === []) {
                continue;
            }

            $joined = $joins["{$alias}.{$name}"] ??= 'sy_stored' . count($joins);
            $target = $manager->getClassMetadata($metadata->getAssociationTargetClass($name));
            $this->collectJoins($manager, $target, $rest, $joined, $joins);

            if ($metadata->isCollectionValuedAssociation($name)) {
                $this->collectJoins($manager, $target, array_slice($rest, 1), $joined, $joins);
            }
        }
    }

    /**
     * The record's row as the database holds it now, past the result cache and the second-level cache, with what the
     * joins reach. Null when there is none, or it cannot be read.
     *
     * @param array<string, string> $joins
     *
     * @return array<array-key, mixed>|null
     */
    private function queryRow(EntityManagerInterface $manager, object $record, array $joins): ?array
    {
        $signature = implode(' ', array_keys($joins));
        $rows = $this->rows[$record] ?? [];

        if (array_key_exists($signature, $rows)) {
            return $rows[$signature];
        }

        try {
            $query = $this->queryRecord($manager, $record);

            foreach ($joins as $path => $alias) {
                $query->leftJoin($path, $alias)->addSelect($alias);
            }

            $row = $query->getQuery()->disableResultCache()->getArrayResult()[0] ?? null;
        } catch (Throwable) {
            // A row that cannot be read stores nothing, which fails closed.
            $row = null;
        }

        $row = is_array($row) ? $row : null;

        // Inside a transaction the row may be rolled back yet.
        if (! $manager->getConnection()->isTransactionActive()) {
            $this->rows[$record] = [...$rows, $signature => $row];
        }

        return $row;
    }

    private function queryRecord(EntityManagerInterface $manager, object $record): QueryBuilder
    {
        $metadata = $manager->getClassMetadata($record::class);
        $identifier = $manager->getUnitOfWork()->getEntityIdentifier($record);
        $key = RecordKey::fromValues($manager, $metadata->getName(), array_map(static fn(string $field): mixed => $identifier[$field], $metadata->identifier));
        $query = $manager->createQueryBuilder()->select('record')->from($metadata->getName(), 'record');

        return $query->andWhere(IdentifierConstraint::equals($query, 'record', $metadata->getName(), $key, 'sy_key') ?? '1 = 0');
    }

    /**
     * @param ClassMetadata<object>   $metadata
     * @param array<array-key, mixed> $row
     * @param list<string>            $segments
     *
     * @return list<mixed>
     */
    private function readRow(EntityManagerInterface $manager, ClassMetadata $metadata, array $row, array $segments): array
    {
        for ($length = count($segments); $length > 0; $length--) {
            $name = implode('.', array_slice($segments, 0, $length));
            $rest = array_slice($segments, $length);

            // A row of an inherited class holds its subclass's fields too.
            if (array_key_exists($name, $row) && ! $metadata->hasAssociation($name)) {
                return $this->readBelow($row[$name], $rest);
            }

            if (! $metadata->hasAssociation($name) || $rest === []) {
                continue;
            }

            $related = $row[$name] ?? null;

            if (! is_array($related)) {
                return [];
            }

            $target = $manager->getClassMetadata($metadata->getAssociationTargetClass($name));
            $isCollection = $metadata->isCollectionValuedAssociation($name);
            $values = [];

            foreach ($isCollection ? $related : [$related] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                array_push($values, ...$this->readRow($manager, $target, $item, $rest));

                if ($isCollection) {
                    array_push($values, ...$this->readRow($manager, $target, $item, array_slice($rest, 1)));
                }
            }

            return $values;
        }

        return [];
    }

    /**
     * @param list<string> $segments
     *
     * @return list<mixed>
     */
    private function readBelow(mixed $value, array $segments): array
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return [];
        }

        // Read off the database or immutable, so its public shape is what is stored.
        if (is_object($value)) {
            $value = json_decode((string) json_encode($value), true);
        }

        if (! is_array($value)) {
            return [$value];
        }

        if ($segments === []) {
            return array_merge([], ...array_map(fn(mixed $item): array => $this->readBelow($item, []), array_values($value)));
        }

        $segment = array_shift($segments);

        if (array_key_exists($segment, $value)) {
            return $this->readBelow($value[$segment], $segments);
        }

        if (! array_is_list($value)) {
            return [];
        }

        return array_merge([], ...array_map(fn(mixed $item): array => $this->readBelow($item, $segments), $value));
    }

    /**
     * Whether a value is an object that can be changed in place, and so may be the one Doctrine keeps as its original.
     */
    private function isShared(mixed $value): bool
    {
        if (is_array($value)) {
            return array_any($value, $this->isShared(...));
        }

        return is_object($value)
            && ! $value instanceof UnitEnum
            && ! $value instanceof DateTimeInterface
            && ! $value instanceof AbstractUid
            && ! new ReflectionClass($value)->isReadOnly();
    }

    private function isChanged(EntityManagerInterface $manager, object $record): bool
    {
        if ($manager->getUnitOfWork()->isUninitializedObject($record)) {
            return false;
        }

        $metadata = $manager->getClassMetadata($record::class);
        $original = $manager->getUnitOfWork()->getOriginalEntityData($record);

        if ($original === []) {
            return true;
        }

        $mustBeRead = $this->isFlushed($manager, $record)
            || array_any($metadata->getFieldNames(), fn(string $name): bool => ! $metadata->isIdentifier($name) && $this->isShared($original[$name] ?? null));

        return $mustBeRead
            ? $this->differsFromDatabase($manager, $record)
            : $this->holdsUnsavedValues($manager, $record);
    }

    /**
     * Whether the record differs from its original data.
     */
    private function holdsUnsavedValues(EntityManagerInterface $manager, object $record): bool
    {
        if ($manager->getUnitOfWork()->isUninitializedObject($record)) {
            return false;
        }

        $metadata = $manager->getClassMetadata($record::class);
        $original = $manager->getUnitOfWork()->getOriginalEntityData($record);

        foreach ($metadata->getFieldNames() as $name) {
            if (! $metadata->isIdentifier($name) && array_key_exists($name, $original)
                && ! $this->isSameValue($manager, $metadata, $name, $metadata->getFieldValue($record, $name), $original[$name])) {
                return true;
            }
        }

        foreach ($metadata->getAssociationNames() as $name) {
            if (! array_key_exists($name, $original)) {
                continue;
            }

            $value = $metadata->getFieldValue($record, $name);

            if ($value !== $original[$name] || ($value instanceof PersistentCollection && $value->isDirty())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Its fields and the associations it owns, against the row the database holds now, and its other sides against what
     * was last loaded or written.
     */
    private function differsFromDatabase(EntityManagerInterface $manager, object $record): bool
    {
        if (! $manager->getUnitOfWork()->isInIdentityMap($record)) {
            return true;
        }

        $metadata = $manager->getClassMetadata($record::class);
        $joins = [];
        $owned = [];

        foreach ($metadata->associationMappings as $name => $mapping) {
            if (! $mapping->isOwningSide()) {
                // Its items are records of their own, compared as such; what was added or removed shows here.
                $value = $metadata->getFieldValue($record, $name);

                if ($value !== ($manager->getUnitOfWork()->getOriginalEntityData($record)[$name] ?? null)
                    || ($value instanceof PersistentCollection && $value->isDirty())) {
                    return true;
                }

                continue;
            }

            $alias = $joins["record.{$name}"] = 'sy_stored' . count($joins);
            $owned[$name] = $target = $manager->getClassMetadata($mapping->targetEntity);

            foreach ($target->identifier as $field) {
                if ($target->hasAssociation($field)) {
                    $joins["{$alias}.{$field}"] = 'sy_stored' . count($joins);
                }
            }
        }

        $row = $this->queryRow($manager, $record, $joins);

        if ($row === null) {
            return true;
        }

        foreach ($metadata->getFieldNames() as $name) {
            if (! $metadata->isIdentifier($name)
                && ! $this->isSameValue($manager, $metadata, $name, $metadata->getFieldValue($record, $name), $row[$name] ?? null)) {
                return true;
            }
        }

        foreach ($owned as $name => $target) {
            $value = $metadata->getFieldValue($record, $name);
            $stored = is_array($row[$name] ?? null) ? $row[$name] : [];

            if ($metadata->isSingleValuedAssociation($name)) {
                if (! is_object($value)) {
                    if ($stored !== []) {
                        return true;
                    }

                    continue;
                }

                $current = $this->findIdentity($manager, $value);

                if ($current === null || $stored === [] || $current !== $this->findRowIdentity($target, $stored)) {
                    return true;
                }

                continue;
            }

            // A collection never loaded holds what the database does, unless something was added to it.
            if ($value instanceof PersistentCollection && ! $value->isInitialized() && ! $value->isDirty()) {
                continue;
            }

            $current = [];

            foreach (is_iterable($value) ? $value : [] as $item) {
                $current[] = is_object($item) ? $this->findIdentity($manager, $item) ?? '' : '';
            }

            $held = array_values(array_map(fn(mixed $item): string => is_array($item) ? $this->findRowIdentity($target, $item) : '', $stored));
            sort($current);
            sort($held);

            if ($current !== $held) {
                return true;
            }
        }

        return false;
    }

    /**
     * {@see findIdentity()} of a related record read as a row, an identifier that is an association joined under it.
     *
     * @param ClassMetadata<object>   $metadata
     * @param array<array-key, mixed> $row
     */
    private function findRowIdentity(ClassMetadata $metadata, array $row): string
    {
        $values = [];

        foreach ($metadata->identifier as $field) {
            $value = $row[$field] ?? null;

            if (is_array($value)) {
                $value = array_first(array_filter($value, static fn(mixed $item): bool => $item !== null && ! is_array($item)));
            }

            $values[] = IdentifierFields::printable($value) ?? '';
        }

        return implode("\0", $values);
    }

    /**
     * Both as the field's type would write them, so a date is compared at its column's precision and a value object by
     * its value.
     *
     * @param ClassMetadata<object> $metadata
     */
    private function isSameValue(EntityManagerInterface $manager, ClassMetadata $metadata, string $name, mixed $value, mixed $stored): bool
    {
        $value = $value instanceof BackedEnum ? $value->value : $value;
        $stored = $stored instanceof BackedEnum ? $stored->value : $stored;

        if (is_array($value) || is_array($stored) || $value === $stored) {
            return $this->isSameShape($value, $stored);
        }

        if ($value === null || $stored === null) {
            return false;
        }

        try {
            $connection = $manager->getConnection();
            $type = $connection->getConfiguration()->getTypeProvider()->get((string) $metadata->getTypeOfField($name));
            $platform = $connection->getDatabasePlatform();

            return $this->isSameShape($type->convertToDatabaseValue($value, $platform), $type->convertToDatabaseValue($stored, $platform));
        } catch (Throwable) {
            // A value its type cannot write counts as differing.
            return false;
        }
    }

    /**
     * Keys are matched whatever their order, which a JSON column does not keep on every platform.
     */
    private function isSameShape(mixed $value, mixed $stored): bool
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($stored instanceof BackedEnum) {
            $stored = $stored->value;
        }

        if (is_array($value) && is_array($stored)) {
            return count($value) === count($stored)
                && array_all($value, fn(mixed $item, int|string $key): bool => array_key_exists($key, $stored) && $this->isSameShape($item, $stored[$key]));
        }

        if (is_object($value) && is_object($stored)) {
            return $value::class === $stored::class && $value === $stored;
        }

        return $value === $stored || (is_numeric($value) && is_numeric($stored) && (string) $value === (string) $stored);
    }
}
