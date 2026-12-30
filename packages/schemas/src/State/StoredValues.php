<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use BackedEnum;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\Query;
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
 * What the database holds for a record, whatever has been written onto it since. Doctrine's original data answers while
 * everything the flushes wrote is in the database, however it came there. A rollback or a veto leaves that data at what
 * was to be written, so until then every record is read from the database, as is one with a computed change set.
 *
 * Security: this answers for what a client did not write, so what cannot be read counts as not stored, and what cannot
 * be compared counts as differing.
 *
 * @internal
 */
class StoredValues implements ResetInterface
{
    /**
     * What flushes wrote that nobody has seen in the database yet: by record, the values of its changed fields and to-one
     * associations. A removal moves no original data and leaves no record managed, so none is noted.
     *
     * @var WeakMap<object, array<string, mixed>>
     */
    private WeakMap $unseenWrites;

    /**
     * How many records were noted. Fewer left means PHP freed one, and what was written of it cannot be asked.
     */
    private int $notedRecords = 0;

    /**
     * Whether a flush wrote what no row of its own shows: the rows of a join table.
     */
    private bool $hasUnseenCollections = false;

    private bool $hadUnseenCollections = false;

    /**
     * The records the last flush to start noted first, to forget once it is committed. Each flush takes its own list, so
     * one that runs inside another leaves the outer records noted.
     *
     * @var WeakMap<object, true>|null
     */
    private ?WeakMap $forgettable = null;

    /**
     * @var WeakMap<object, array<string, array<array-key, mixed>|null>>
     */
    private WeakMap $rows;

    /**
     * What {@see differ()} found while the response is drawn, once the request's own code has run.
     */
    private ?bool $drawnDifference = null;

    private bool $isDrawing = false;

    public function __construct(
        private readonly ?ManagerRegistry $managers = null,
        private readonly ?RequestStack $requests = null,
    ) {
        $this->rows = new WeakMap();
        $this->unseenWrites = new WeakMap();
    }

    public function reset(): void
    {
        $this->rows = new WeakMap();
        $this->unseenWrites = new WeakMap();
        $this->notedRecords = 0;
        $this->hasUnseenCollections = false;
        $this->forgettable = null;
        $this->drawnDifference = null;
        $this->isDrawing = false;
    }

    /**
     * A live request draws its component after its action, in answer to one of these two events, and writes nothing more.
     */
    public function onDraw(): void
    {
        $this->isDrawing = true;
        $this->drawnDifference = null;
    }

    /**
     * Runs before every other listener, so one that refuses the flush leaves its writes unseen. From here Doctrine's
     * original data is what the flush means to write.
     */
    public function onFlush(OnFlushEventArgs $event): void
    {
        $manager = $event->getObjectManager();
        $unit = $manager->getUnitOfWork();

        $this->forgettable = new WeakMap();
        $this->hadUnseenCollections = $this->hasUnseenCollections;

        foreach ([...$unit->getScheduledEntityInsertions(), ...$unit->getScheduledEntityUpdates()] as $record) {
            $this->noteWritten($manager, $record);
        }

        $this->hasUnseenCollections = $this->hasUnseenCollections || $unit->getScheduledCollectionUpdates() !== [] || $unit->getScheduledCollectionDeletions() !== [];
    }

    /**
     * A listener of {@see onFlush()} or of the write itself may write records, and more fields, than were scheduled.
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
     * Outside any other transaction Doctrine has just committed what it wrote.
     */
    public function postFlush(PostFlushEventArgs $event): void
    {
        $manager = $event->getObjectManager();
        $unit = $manager->getUnitOfWork();
        $forgettable = $this->forgettable;
        $this->forgettable = null;

        // Scheduled still, so never written, though Doctrine's original data already holds it.
        foreach ([...$unit->getScheduledEntityInsertions(), ...$unit->getScheduledEntityUpdates()] as $record) {
            $this->noteWritten($manager, $record);
            unset($forgettable[$record]);
        }

        if (! $forgettable instanceof WeakMap || $manager->getConnection()->isTransactionActive()) {
            return;
        }

        foreach ($forgettable as $record => $_) {
            // Gone already where it was asked about during the flush.
            if ($this->unseenWrites->offsetExists($record)) {
                unset($this->unseenWrites[$record]);
                $this->notedRecords--;
            }
        }

        $this->hasUnseenCollections = $this->hadUnseenCollections;
    }

    private function noteWritten(EntityManagerInterface $manager, object $record): void
    {
        $written = array_map(
            static fn(array|PersistentCollection $change): mixed => is_array($change) ? $change[1] : null,
            $manager->getUnitOfWork()->getEntityChangeSet($record),
        );

        if (! $this->unseenWrites->offsetExists($record)) {
            $this->notedRecords++;

            if ($this->forgettable instanceof WeakMap) {
                $this->forgettable[$record] = true;
            }
        }

        $this->unseenWrites[$record] = [...$this->unseenWrites[$record] ?? [], ...$written];
        $this->rows = new WeakMap();
        $this->drawnDifference = null;
    }

    /**
     * Whether Doctrine's original data is what the database holds: every value a flush wrote is asked for there, since
     * nothing else says that a transaction around it was committed. How a value came there does not matter.
     */
    private function isOriginalDataTrue(): bool
    {
        if ($this->hasUnseenCollections || count($this->unseenWrites) < $this->notedRecords) {
            return false;
        }

        foreach ($this->unseenWrites as $record => $written) {
            if (! $this->isInDatabase($record, $written)) {
                return false;
            }
        }

        $this->unseenWrites = new WeakMap();
        $this->notedRecords = 0;

        return true;
    }

    /**
     * @param array<string, mixed> $written
     */
    private function isInDatabase(object $record, array $written): bool
    {
        $manager = $this->findManager($record);

        if (! $manager instanceof EntityManagerInterface) {
            // Removed, or cleared away: what was written of it cannot be asked.
            return false;
        }

        // What a transaction still open reads there may be rolled back yet.
        $row = $manager->isOpen() && ! $manager->getConnection()->isTransactionActive()
            ? $this->queryRow($manager, $record, [])
            : null;

        if ($row === null) {
            return false;
        }

        $metadata = $manager->getClassMetadata($record::class);

        foreach ($written as $name => $value) {
            if ($metadata->hasField($name)) {
                if (! $metadata->isIdentifier($name) && ! $this->isSameValue($manager, $metadata, $name, $value, $row[$name] ?? null)) {
                    return false;
                }

                continue;
            }

            $mapping = $metadata->hasAssociation($name) ? $metadata->getAssociationMapping($name) : null;

            if (! $mapping instanceof ToOneOwningSideMapping) {
                continue;
            }

            foreach ($mapping->joinColumns as $column) {
                $target = $manager->getClassMetadata($metadata->getAssociationTargetClass($name));
                $held = is_object($value) ? $target->getFieldValue($value, $target->getFieldForColumn($column->referencedColumnName)) : null;

                // A key the row does not hold is not a null one.
                if (! array_key_exists($column->name, $row)) {
                    return false;
                }

                $stored = $row[$column->name];

                if ($held === null ? $stored !== null : (IdentifierFields::printable($held) === null || IdentifierFields::printable($held) !== IdentifierFields::printable($stored))) {
                    return false;
                }
            }
        }

        return true;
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

        if ($record !== null && $this->isNeverStored($record)) {
            return true;
        }

        return $this->isDrawing ? $this->drawnDifference ??= $this->doesAnyRecordDiffer() : $this->doesAnyRecordDiffer();
    }

    private function doesAnyRecordDiffer(): bool
    {
        if (! $this->isOriginalDataTrue()) {
            return true;
        }

        foreach ($this->getManagers() as $manager) {
            if (! $manager->isOpen() || $manager->getUnitOfWork()->getScheduledEntityInsertions() !== []) {
                return true;
            }

            foreach ($manager->getUnitOfWork()->getIdentityMap() as $records) {
                foreach ($records as $managed) {
                    if ($manager->getUnitOfWork()->getEntityChangeSet($managed) !== [] || $this->holdsUnsavedValues($manager, $managed)) {
                        return true;
                    }
                }
            }
        }

        return false;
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

        if ($manager->getUnitOfWork()->getEntityChangeSet($record) !== [] || ! $this->isOriginalDataTrue()) {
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

            $row = $query->getQuery()->setHint(Query::HINT_INCLUDE_META_COLUMNS, true)->disableResultCache()->getArrayResult()[0] ?? null;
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
            if ($metadata->isIdentifier($name) || ! array_key_exists($name, $original)) {
                continue;
            }

            // An object a column holds is the record's own, so the original would change with it.
            $stored = $this->isShared($original[$name]) ? $this->queryRow($manager, $record, [])[$name] ?? null : $original[$name];

            if (! $this->isSameValue($manager, $metadata, $name, $metadata->getFieldValue($record, $name), $stored)) {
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
