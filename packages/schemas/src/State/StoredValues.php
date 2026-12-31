<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use BackedEnum;
use DateTime;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\InverseSideMapping;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use ReflectionClass;
use Stringable;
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
 * record no flush of this request computed. A computed one may hold something else there, written, vetoed, rolled back or
 * changed on its way, so it is read from the database, as is one with a change set.
 *
 * Security: this answers for what a client did not write, so what cannot be read counts as not stored, and what cannot
 * be compared counts as differing.
 *
 * @internal
 */
class StoredValues implements ResetInterface
{
    /**
     * The records a flush computed, by class and identifier, so one read anew is known again.
     *
     * @var array<string, array{EntityManagerInterface, class-string, array<mixed>}>
     */
    private array $computed = [];

    /**
     * Those still alive: one no manager holds any more cannot be compared.
     *
     * @var WeakMap<object, true>
     */
    private WeakMap $computedRecords;

    /**
     * Whether a flush wrote rows of a join table inside a transaction, which no row of a record shows.
     */
    private bool $hasUncertainJoinTable = false;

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
        $this->computedRecords = new WeakMap();
    }

    public function reset(): void
    {
        $this->rows = new WeakMap();
        $this->computed = [];
        $this->computedRecords = new WeakMap();
        $this->hasUncertainJoinTable = false;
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
        $this->evictComputed();
    }

    /**
     * A rollback leaves in the second-level cache what was written, so the cache forgets every computed record and its
     * to-many associations: before the response is drawn, and as it leaves, which a redirect does without being drawn.
     */
    public function evictComputed(): void
    {
        foreach ($this->computed as [$manager, $class, $identifier]) {
            $metadata = $manager->getClassMetadata($class);

            if ($metadata->cache !== null) {
                $manager->getCache()?->evictEntity($class, $identifier);
            }

            foreach ($metadata->associationMappings as $name => $mapping) {
                if ($mapping->isToMany() && $mapping->cache !== null) {
                    $manager->getCache()?->evictCollection($class, $name, $identifier);
                }
            }
        }
    }

    /**
     * Runs before every other listener, so one that refuses the flush cannot skip it.
     */
    public function onFlush(OnFlushEventArgs $event): void
    {
        $manager = $event->getObjectManager();
        $this->noteScheduled($manager);

        foreach ($manager->getUnitOfWork()->getScheduledEntityDeletions() as $record) {
            unset($this->computedRecords[$record]);
        }
    }

    /**
     * A listener of {@see onFlush()} or of the write itself may write records that were not scheduled.
     */
    public function postPersist(PostPersistEventArgs $event): void
    {
        $this->note($event->getObjectManager(), $event->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $event): void
    {
        $this->note($event->getObjectManager(), $event->getObject());
    }

    /**
     * What is scheduled still was never written, though Doctrine's original data already holds it.
     */
    public function postFlush(PostFlushEventArgs $event): void
    {
        $this->noteScheduled($event->getObjectManager());
    }

    private function noteScheduled(EntityManagerInterface $manager): void
    {
        $unit = $manager->getUnitOfWork();

        foreach ([...$unit->getScheduledEntityInsertions(), ...$unit->getScheduledEntityUpdates()] as $record) {
            $this->note($manager, $record);
        }

        if (! $this->mayBeDrawn()) {
            return;
        }

        foreach ([...$unit->getScheduledCollectionUpdates(), ...$unit->getScheduledCollectionDeletions()] as $collection) {
            $owner = $collection->getOwner();

            if ($owner !== null) {
                $this->note($manager, $owner);
                $this->hasUncertainJoinTable = $this->hasUncertainJoinTable
                    || ($collection->getMapping()->isOwningSide() && $manager->getConnection()->isTransactionActive());
            }
        }
    }

    private function note(EntityManagerInterface $manager, object $record): void
    {
        $this->rows = new WeakMap();
        $this->drawnDifference = null;

        // A record that waits for its generated identifier comes again once it has one.
        if ($this->mayBeDrawn() && $manager->getUnitOfWork()->isInIdentityMap($record)) {
            $this->computedRecords[$record] = true;
            $this->computed[$this->identify($manager, $record)] = [$manager, $manager->getClassMetadata($record::class)->getName(), $manager->getUnitOfWork()->getEntityIdentifier($record)];
        }
    }

    /**
     * A flush outside any request, such as an import's, writes nothing a client sent, and a process that lives on would
     * keep every record it wrote.
     */
    private function mayBeDrawn(): bool
    {
        return ! $this->requests instanceof RequestStack || $this->requests->getCurrentRequest() instanceof Request;
    }

    private function identify(EntityManagerInterface $manager, object $record): string
    {
        return $manager->getClassMetadata($record::class)->rootEntityName . ' ' . $manager->getUnitOfWork()->getIdHashByEntity($record);
    }

    private function isComputed(EntityManagerInterface $manager, object $record): bool
    {
        return $this->computed !== [] && $manager->getUnitOfWork()->isInIdentityMap($record) && isset($this->computed[$this->identify($manager, $record)]);
    }

    /**
     * Whether a client can have made what a record holds: {@see holdsUnstoredValues()}, asked in a live request and in
     * one whose method is not safe alone.
     */
    public function differ(?object $record = null): bool
    {
        return $this->mayHoldClientValues() && $this->holdsUnstoredValues($record);
    }

    /**
     * Whether a managed record, or the one given, holds something the database does not, whoever wrote it.
     */
    public function holdsUnstoredValues(?object $record = null): bool
    {
        if ($record !== null && $this->isNeverStored($record)) {
            return true;
        }

        return $this->isDrawing ? $this->drawnDifference ??= $this->doesAnyRecordDiffer() : $this->doesAnyRecordDiffer();
    }

    private function doesAnyRecordDiffer(): bool
    {
        if ($this->hasUncertainJoinTable) {
            return true;
        }

        foreach ($this->computedRecords as $record => $_) {
            if (! $this->findManager($record) instanceof EntityManagerInterface) {
                return true;
            }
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
     * @param list<string|null> $segments null for the key of an item, which names nothing
     */
    public function isMapped(object $record, array $segments): bool
    {
        $manager = $this->findManager($record) ?? $this->managers?->getManagerForClass($record::class);

        return $manager instanceof EntityManagerInterface
            && $this->isMappedBelow($manager, $manager->getClassMetadata($record::class), array_values(array_filter($segments, is_string(...))));
    }

    /**
     * The values the database holds at a path below the record. A null segment is the key of an item: it names no
     * association and no place, and stands for every record of a to-many and every entry of a column that holds a list or
     * a map. A list also matches a key it does not have, and a scalar is found under any further key. Nothing for a
     * record no manager holds, or the database does not.
     *
     * @param list<string|null> $segments
     *
     * @return list<mixed>
     */
    public function read(object $record, array $segments): array
    {
        $manager = $this->findManager($record);

        // A record waiting to be inserted may carry the key of another one, whose row is not its own.
        if (! $manager instanceof EntityManagerInterface || $segments === [] || ! $manager->getUnitOfWork()->isInIdentityMap($record) || $manager->getUnitOfWork()->isScheduledForInsert($record)) {
            return [];
        }

        if ($manager->getUnitOfWork()->getEntityChangeSet($record) !== [] || $this->isComputed($manager, $record)) {
            return $this->readFromDatabase($manager, $record, $segments);
        }

        $manager->initializeObject($record);
        $original = $manager->getUnitOfWork()->getOriginalEntityData($record);

        if ($original === []) {
            return [];
        }

        $metadata = $manager->getClassMetadata($record::class);
        $segments = $this->skipItemKeys($segments);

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

            if ($related instanceof PersistentCollection) {
                $related->initialize();
                $items = array_filter($related->getSnapshot(), is_object(...));
            } else {
                $items = is_object($related) ? [$related] : [];
            }

            // Who holds a computed record may have been read while its flush was not committed.
            if (array_any($items, fn(object $item): bool => $this->isComputed($manager, $item))) {
                return $this->readFromDatabase($manager, $record, $segments);
            }

            if (! $related instanceof PersistentCollection) {
                return is_object($related) ? $this->read($related, $rest) : [];
            }

            $values = [];

            foreach ($items as $item) {
                array_push($values, ...$this->read($item, $rest));
            }

            return $values;
        }

        return [];
    }

    /**
     * Whether the path is one of the values, or one of the parts the separator splits a value into.
     *
     * @param list<mixed> $values
     */
    public function isAmong(string $path, array $values, ?string $separator): bool
    {
        return array_any(
            $values,
            static fn(mixed $value): bool => (is_scalar($value) || $value instanceof Stringable)
                && ((string) $value === $path || ($separator !== null && $separator !== '' && in_array($path, explode($separator, (string) $value), true))),
        );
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
     * The record as what Doctrine maps alone makes it, and so every record it reaches: a form may have written a property
     * Doctrine does not map, which nothing here can compare. The record itself in a request no client can have written.
     */
    public function withoutUnmappedValues(object $record): object
    {
        if (! $this->mayHoldClientValues()) {
            return $record;
        }

        /** @var WeakMap<object, object> $copies */
        $copies = new WeakMap();

        return $this->copyMappedValues($record, $copies);
    }

    /**
     * Each copy is filled as it is first read, so a graph is copied no further than a getter follows it.
     *
     * @param WeakMap<object, object> $copies
     */
    private function copyMappedValues(object $record, WeakMap $copies): object
    {
        $manager = $this->findManager($record);

        if (! $manager instanceof EntityManagerInterface) {
            return $record;
        }

        $metadata = $manager->getClassMetadata($record::class);

        return $copies[$record] ??= $metadata->getReflectionClass()->newLazyGhost(function (object $copy) use ($manager, $metadata, $record, $copies): void {
            $manager->initializeObject($record);

            foreach ($metadata->getFieldNames() as $name) {
                $value = $metadata->getFieldValue($record, $name);

                // An object a column holds may hold more than its column stores, so the row's own stands in for it.
                $metadata->setFieldValue($copy, $name, match (true) {
                    $this->isShared($value) => $this->queryRow($manager, $record, [])[$name] ?? null,
                    $value instanceof DateTime => clone $value,
                    default => $value,
                });
            }

            foreach ($metadata->getAssociationNames() as $name) {
                $value = $metadata->getFieldValue($record, $name);

                $metadata->setFieldValue($copy, $name, match (true) {
                    $value instanceof Collection => new ReflectionClass(ArrayCollection::class)->newLazyGhost(
                        fn(ArrayCollection $items) => $items->__construct($value->map(fn(mixed $item): mixed => is_object($item) ? $this->copyMappedValues($item, $copies) : $item)->toArray()),
                    ),
                    is_object($value) => $this->copyMappedValues($value, $copies),
                    default => $value,
                });
            }
        });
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
     * @param list<string|null>     $segments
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
     * @param list<string|null> $segments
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
     * @param list<string|null>     $segments
     * @param array<string, string> $joins
     */
    private function collectJoins(EntityManagerInterface $manager, ClassMetadata $metadata, array $segments, string $alias, array &$joins): void
    {
        $segments = $this->skipItemKeys($segments);

        for ($length = count($segments); $length > 0; $length--) {
            $name = implode('.', array_slice($segments, 0, $length));
            $rest = array_slice($segments, $length);

            if (! $metadata->hasAssociation($name) || $rest === []) {
                continue;
            }

            $joined = $joins["{$alias}.{$name}"] ??= 'sy_stored' . count($joins);
            $target = $manager->getClassMetadata($metadata->getAssociationTargetClass($name));
            $this->collectJoins($manager, $target, $rest, $joined, $joins);
        }
    }

    /**
     * Reads the rows of every record of the class that will be asked for, in one statement a batch: those a flush
     * computed and those whose column holds an object that can be changed in place. A record it does not find is left to
     * be read by itself.
     */
    private function queryRows(EntityManagerInterface $manager, object $asked): void
    {
        $metadata = $manager->getClassMetadata($asked::class);
        $records = [];

        foreach ([$asked, ...array_values($manager->getUnitOfWork()->getIdentityMap()[$metadata->rootEntityName] ?? [])] as $record) {
            if ($this->hasReadRow($record) || $manager->getUnitOfWork()->isUninitializedObject($record)
                || $manager->getClassMetadata($record::class)->getName() !== $metadata->getName()
                || ($record !== $asked && ! $this->isComputed($manager, $record) && ! $this->holdsSharedValue($manager, $record))) {
                continue;
            }

            $records[$this->keyRecord($manager, $record)] = $record;
        }

        try {
            foreach (IdentifierConstraint::batch($manager, $metadata->getName(), array_keys($records)) as $keys) {
                $query = $manager->createQueryBuilder()->select('record')->from($metadata->getName(), 'record');
                $selection = IdentifierConstraint::select($query, 'record', $metadata->getName());
                $query->addSelect(...$selection->expressions)
                    ->andWhere(IdentifierConstraint::in($query, 'record', $metadata->getName(), $keys, 'sy_key'));

                foreach ($query->getQuery()->setHint(Query::HINT_INCLUDE_META_COLUMNS, true)->disableResultCache()->getArrayResult() as $result) {
                    $record = is_array($result) ? $records[$selection->keyOfHydrated($result)] ?? null : null;

                    if ($record !== null && is_array($result[0] ?? null)) {
                        $this->rows[$record] = [...$this->rows[$record] ?? [], '' => $result[0]];
                    }
                }
            }
        } catch (Throwable) {
            // Each record is then read by itself, and one that cannot be read stores nothing.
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

        // Inside a transaction no row is kept, so reading ahead would read the same rows for every record.
        if ($signature === '' && ! $this->hasReadRow($record) && ! $manager->getConnection()->isTransactionActive()) {
            $this->queryRows($manager, $record);
        }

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

    /**
     * Whether its row was read without a relation, which a path across one, read before, does not answer for.
     */
    private function hasReadRow(object $record): bool
    {
        return array_key_exists('', $this->rows[$record] ?? []);
    }

    private function keyRecord(EntityManagerInterface $manager, object $record): string
    {
        $metadata = $manager->getClassMetadata($record::class);
        $identifier = $manager->getUnitOfWork()->getEntityIdentifier($record);

        return RecordKey::fromValues($manager, $metadata->getName(), array_map(static fn(string $field): mixed => $identifier[$field], $metadata->identifier));
    }

    private function queryRecord(EntityManagerInterface $manager, object $record): QueryBuilder
    {
        $metadata = $manager->getClassMetadata($record::class);
        $key = $this->keyRecord($manager, $record);
        $query = $manager->createQueryBuilder()->select('record')->from($metadata->getName(), 'record');

        return $query->andWhere(IdentifierConstraint::equals($query, 'record', $metadata->getName(), $key, 'sy_key') ?? '1 = 0');
    }

    /**
     * @param ClassMetadata<object>   $metadata
     * @param array<array-key, mixed> $row
     * @param list<string|null>       $segments
     *
     * @return list<mixed>
     */
    private function readRow(EntityManagerInterface $manager, ClassMetadata $metadata, array $row, array $segments): array
    {
        $segments = $this->skipItemKeys($segments);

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
            }

            return $values;
        }

        return [];
    }

    /**
     * The key of an item among the records of an association, whose records are all read anyway.
     *
     * @param list<string|null> $segments
     *
     * @return list<string|null>
     */
    private function skipItemKeys(array $segments): array
    {
        while ($segments !== [] && $segments[0] === null) {
            array_shift($segments);
        }

        return $segments;
    }

    /**
     * @param list<string|null> $segments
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

        if ($segment === null) {
            // An item holds what lies below its key, so an entry that holds nothing below is none.
            $items = $segments === [] ? $value : array_filter($value, is_array(...));

            return array_merge([], ...array_map(fn(mixed $item): array => $this->readBelow($item, $segments), array_values($items)));
        }

        if (array_key_exists($segment, $value)) {
            return $this->readBelow($value[$segment], $segments);
        }

        if (! array_is_list($value)) {
            return [];
        }

        return array_merge([], ...array_map(fn(mixed $item): array => $this->readBelow($item, $segments), $value));
    }

    private function holdsSharedValue(EntityManagerInterface $manager, object $record): bool
    {
        $original = $manager->getUnitOfWork()->getOriginalEntityData($record);

        return array_any(
            $manager->getClassMetadata($record::class)->getFieldNames(),
            fn(string $name): bool => $this->isShared($original[$name] ?? null),
        );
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
     * Whether the record differs from its row, if a flush computed it, else from its original data.
     */
    private function holdsUnsavedValues(EntityManagerInterface $manager, object $record): bool
    {
        if ($manager->getUnitOfWork()->isUninitializedObject($record)) {
            return false;
        }

        $metadata = $manager->getClassMetadata($record::class);
        $original = $manager->getUnitOfWork()->getOriginalEntityData($record);
        $row = null;

        if ($this->isComputed($manager, $record)) {
            // What a transaction still open reads there may be rolled back yet.
            $row = $manager->getConnection()->isTransactionActive() ? null : $this->queryRow($manager, $record, []);

            if ($row === null) {
                return true;
            }
        }

        foreach ($metadata->getFieldNames() as $name) {
            if ($metadata->isIdentifier($name)) {
                // No flush writes a changed identifier, so it is compared with the one the record is managed under.
                if (IdentifierFields::printable($metadata->getFieldValue($record, $name)) !== IdentifierFields::printable($manager->getUnitOfWork()->getEntityIdentifier($record)[$name] ?? null)) {
                    return true;
                }

                continue;
            }

            if (! array_key_exists($name, $original)) {
                continue;
            }

            // An object a column holds is the record's own, so the original would change with it.
            $stored = match (true) {
                $row !== null => $row[$name] ?? null,
                $this->isShared($original[$name]) => $this->queryRow($manager, $record, [])[$name] ?? null,
                default => $original[$name],
            };

            $value = $metadata->getFieldValue($record, $name);

            // A flush wrote this row, so a float its column rounded is one a save would write as what the row holds.
            $scale = $row !== null && is_float($value) ? $metadata->getFieldMapping($name)->scale : null;

            if (! $this->isSameValue($manager, $metadata, $name, $value, $stored)
                && ($scale === null || ! $this->isSameValue($manager, $metadata, $name, round((float) $value, $scale), $stored))) {
                return true;
            }
        }

        foreach ($metadata->getAssociationNames() as $name) {
            if (! array_key_exists($name, $original)) {
                continue;
            }

            $value = $metadata->getFieldValue($record, $name);
            $mapping = $metadata->getAssociationMapping($name);

            if ($row !== null && $mapping instanceof ToOneOwningSideMapping) {
                if (! $this->isSameForeignKey($manager, $mapping, $value, $row)) {
                    return true;
                }

                continue;
            }

            if ($value !== $original[$name] || ($value instanceof PersistentCollection && $value->isDirty())
                || ($row !== null && $mapping instanceof InverseSideMapping && ! $this->isLinkedBack($manager, $mapping, $value, $record))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $row
     */
    private function isSameForeignKey(EntityManagerInterface $manager, ToOneOwningSideMapping $mapping, mixed $value, array $row): bool
    {
        foreach ($mapping->joinColumns as $column) {
            // A key the row does not hold is not a null one.
            if (! array_key_exists($column->name, $row)) {
                return false;
            }

            $stored = $row[$column->name];

            if (! is_object($value)) {
                if ($stored !== null) {
                    return false;
                }

                continue;
            }

            // One with no key yet is stored nowhere, so not here.
            $held = IdentifierFields::printable($this->readColumn($manager, $value, $column->referencedColumnName));

            if ($held === null || $held !== IdentifierFields::printable($stored)) {
                return false;
            }
        }

        return true;
    }

    /**
     * What a record holds for a column of its table, which for one that keys it by an association is that record's. Null
     * when the mapping names no such column.
     */
    private function readColumn(EntityManagerInterface $manager, object $record, string $column): mixed
    {
        $metadata = $manager->getClassMetadata($record::class);

        if (isset($metadata->fieldNames[$column])) {
            return $metadata->getFieldValue($record, $metadata->fieldNames[$column]);
        }

        foreach ($metadata->getAssociationMappings() as $name => $mapping) {
            $joined = $mapping instanceof ToOneOwningSideMapping ? $mapping->sourceToTargetKeyColumns[$column] ?? null : null;
            $value = $joined === null ? null : $metadata->getFieldValue($record, $name);

            if ($joined !== null && is_object($value)) {
                return $this->readColumn($manager, $value, $joined);
            }
        }

        return null;
    }

    /**
     * Whether what the inverse side of an association holds points back at the record, as only the owning side is written.
     */
    private function isLinkedBack(EntityManagerInterface $manager, InverseSideMapping $mapping, mixed $value, object $record): bool
    {
        $target = $manager->getClassMetadata($mapping->targetEntity);

        // Unwrapped, so an unloaded collection shows what was added to it and is not loaded for that.
        $held = $value instanceof PersistentCollection ? $value->unwrap() : $value;

        return array_all(
            array_filter($held instanceof Collection ? $held->toArray() : [$held], is_object(...)),
            static function (object $item) use ($target, $mapping, $record): bool {
                $back = $target->getFieldValue($item, $mapping->mappedBy);

                return $back instanceof Collection ? $back->contains($record) : $back === $record;
            },
        );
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

            [$value, $stored] = [$type->convertToDatabaseValue($value, $platform), $type->convertToDatabaseValue($stored, $platform)];

            // A server pads a decimal to its column's scale, so the `1.5` a form wrote comes back as `1.50`.
            if ($metadata->getTypeOfField($name) === Types::DECIMAL && is_string($value) && is_string($stored)) {
                [$value, $stored] = array_map(static fn(string $decimal): string => str_contains($decimal, '.') ? mb_rtrim(mb_rtrim($decimal, '0'), '.') : $decimal, [$value, $stored]);
            }

            return $this->isSameShape($value, $stored);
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

        if ($value === $stored) {
            return true;
        }

        // Numbers, one a PHP float, compare as numbers: a decimal column typed `float` holds `2.0` for the `2.00` it read.
        return is_numeric($value) && is_numeric($stored)
            && ((string) $value === (string) $stored || ((is_float($value) || is_float($stored)) && (float) $value === (float) $stored));
    }
}
