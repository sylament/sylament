<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use BackedEnum;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\PersistentCollection;
use Doctrine\Persistence\ManagerRegistry;
use UnitEnum;

/**
 * What the database holds for a managed record, whatever a form has written onto it since: Doctrine's original data.
 *
 * Security: this answers for what a client did not write, so a value it cannot be sure of counts as not stored, and a
 * record it cannot be sure of counts as changed.
 *
 * @internal
 */
final readonly class StoredValues
{
    public function __construct(private ManagerRegistry|EntityManagerInterface $managers) {}

    /**
     * Whether the database holds this record at all, which it does not for a new, a detached or an unmapped one.
     */
    public function isStored(object $record): bool
    {
        $manager = $this->findManager($record);

        return $manager instanceof EntityManagerInterface
            && ($manager->getUnitOfWork()->isUninitializedObject($record) || $manager->getUnitOfWork()->getOriginalEntityData($record) !== []);
    }

    /**
     * The stored values at a path below the record, leniently about the keys a form's items have of their own: a list
     * matches a key it does not have, a scalar is found under any further key, and behind a to-many association the
     * first segment may name one of its records or be left out.
     *
     * @param list<string> $segments
     *
     * @return list<mixed>
     */
    public function read(object $record, array $segments): array
    {
        $manager = $this->findManager($record);

        if (! $manager instanceof EntityManagerInterface) {
            return [];
        }

        $manager->initializeObject($record);
        $stored = $manager->getUnitOfWork()->getOriginalEntityData($record);

        if ($stored === []) {
            return [];
        }

        $metadata = $manager->getClassMetadata($record::class);

        // An embeddable's fields are stored under a dotted name of their own.
        for ($length = count($segments); $length > 0; $length--) {
            $name = implode('.', array_slice($segments, 0, $length));
            $rest = array_slice($segments, $length);

            if ($metadata->hasField($name)) {
                return $this->readBelow($stored[$name] ?? null, $rest);
            }

            if ($metadata->hasAssociation($name)) {
                $related = $stored[$name] ?? null;

                if ($related instanceof PersistentCollection) {
                    return $this->readItems($related, $rest);
                }

                return is_object($related) && $rest !== [] ? $this->read($related, $rest) : [];
            }
        }

        return [];
    }

    /**
     * Whether a managed record holds a value the database does not.
     */
    public function hasChanges(): bool
    {
        foreach ($this->getManagers() as $manager) {
            foreach ($manager->getUnitOfWork()->getIdentityMap() as $records) {
                foreach ($records as $record) {
                    if ($this->isChanged($manager, $record)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @return list<EntityManagerInterface>
     */
    private function getManagers(): array
    {
        if ($this->managers instanceof EntityManagerInterface) {
            return [$this->managers];
        }

        return array_values(array_filter($this->managers->getManagers(), static fn(object $manager): bool => $manager instanceof EntityManagerInterface));
    }

    private function findManager(object $record): ?EntityManagerInterface
    {
        return array_find($this->getManagers(), static fn(EntityManagerInterface $manager): bool => $manager->contains($record));
    }

    private function isChanged(EntityManagerInterface $manager, object $record): bool
    {
        $unit = $manager->getUnitOfWork();

        if ($unit->isUninitializedObject($record)) {
            return false;
        }

        $metadata = $manager->getClassMetadata($record::class);

        foreach ($unit->getOriginalEntityData($record) as $name => $stored) {
            if (! $this->isCompared($metadata, $name)) {
                continue;
            }

            $value = $metadata->getFieldValue($record, $name);
            $isChanged = match (true) {
                $metadata->hasField($name) => ! $this->isSameValue($value, $stored),
                default => $value !== $stored || ($value instanceof PersistentCollection && $value->isDirty()),
            };

            if ($isChanged) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function isCompared(ClassMetadata $metadata, string $name): bool
    {
        // A flush records an embeddable's object beside its fields, which are compared on their own.
        return ! isset($metadata->embeddedClasses[$name])
            && ($metadata->hasField($name) || $metadata->hasAssociation($name))
            && ! $metadata->isIdentifier($name);
    }

    /**
     * An object other than a date or an enum is the one Doctrine keeps as the original, so what it holds now says
     * nothing about what was read.
     */
    private function isSameValue(mixed $value, mixed $stored): bool
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if ($stored instanceof BackedEnum) {
            $stored = $stored->value;
        }

        if ($value instanceof DateTimeInterface && $stored instanceof DateTimeInterface) {
            return $value->format('U.u e') === $stored->format('U.u e');
        }

        if (is_array($value) && is_array($stored)) {
            return array_keys($value) === array_keys($stored)
                && array_all($value, fn(mixed $item, int|string $key): bool => $this->isSameValue($item, $stored[$key]));
        }

        return $value === $stored && (! is_object($value) || $value instanceof UnitEnum);
    }

    /**
     * @param PersistentCollection<array-key, object> $collection
     * @param list<string>                            $segments
     *
     * @return list<mixed>
     */
    private function readItems(PersistentCollection $collection, array $segments): array
    {
        if ($segments === []) {
            return [];
        }

        $collection->initialize();
        $withoutKey = array_slice($segments, 1);
        $values = [];

        foreach (array_filter($collection->getSnapshot(), is_object(...)) as $item) {
            array_push($values, ...$this->read($item, $segments), ...$this->read($item, $withoutKey));
        }

        return $values;
    }

    /**
     * @param list<string>      $segments
     *
     * @return list<mixed>
     */
    private function readBelow(mixed $value, array $segments): array
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        // Security: an object in a column is shared with the record, so a form may have written into it.
        if (is_object($value)) {
            return [];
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
}
