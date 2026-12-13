<?php

declare(strict_types=1);

namespace Sylament\Actions\Replication;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use LogicException;

/**
 * @internal the engine behind `ReplicateAction`
 */
final readonly class RecordReplicator
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    /**
     * A new, unmanaged instance carrying the record's mapped fields, its to-one
     * owning-side references and a deep clone of each embeddable — never an
     * identifier field, the version, a generated column, an inverse side, a
     * one-to-one that is no identifier or a collection, which start empty. An
     * identifier association is copied, so a replica keeps its parent, unless
     * that one association is the whole identifier: copying it would hand the
     * replica its original's key.
     *
     * @param array<string> $excludedAttributes mapped field or association names left uncopied
     */
    public function replicate(object $record, array $excludedAttributes = []): object
    {
        // Doctrine reads a null off each property of a proxy nothing has loaded.
        $this->entityManager->initializeObject($record);

        $metadata = $this->entityManager->getClassMetadata($record::class);
        $replica = $metadata->newInstance();

        foreach ($this->getCopiedFieldNames($metadata, $excludedAttributes) as $field) {
            $metadata->setFieldValue($replica, $field, $metadata->getFieldValue($record, $field));
        }

        foreach ($metadata->embeddedClasses as $property => $mapping) {
            if ($mapping->declaredField !== null || in_array($property, $excludedAttributes, true)) {
                continue;
            }

            $value = $metadata->getFieldValue($record, $property);

            $metadata->setFieldValue($replica, $property, is_object($value) ? $this->cloneEmbeddable($value) : $value);
        }

        $copiesIdentifierAssociations = count($metadata->identifier) > 1 || !$metadata->hasAssociation($metadata->identifier[0]);

        foreach ($metadata->associationMappings as $name => $mapping) {
            if (!$mapping->isToOne()) {
                $metadata->setFieldValue($replica, $name, new ArrayCollection());

                continue;
            }

            if ($mapping->isOneToOne() && !$metadata->isIdentifier($name)) {
                continue; // its join column is unique, so the copy cannot share the original's row
            }

            if ($mapping->isOwningSide() && ($copiesIdentifierAssociations || !$metadata->isIdentifier($name)) && !in_array($name, $excludedAttributes, true)) {
                $metadata->setFieldValue($replica, $name, $metadata->getFieldValue($record, $name));
            }
        }

        return $replica;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFieldValues(object $record): array
    {
        $metadata = $this->entityManager->getClassMetadata($record::class);
        $values = [];

        foreach ($this->getCopiedFieldNames($metadata, []) as $field) {
            $values[$field] = $metadata->getFieldValue($record, $field);
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $values
     */
    public function setFieldValues(object $record, array $values): void
    {
        $metadata = $this->entityManager->getClassMetadata($record::class);
        $fields = $this->getCopiedFieldNames($metadata, []);

        foreach ($values as $field => $value) {
            if (!in_array($field, $fields, true)) {
                throw new LogicException(sprintf('%s has no copyable mapped field [%s].', $record::class, $field));
            }

            $metadata->setFieldValue($record, $field, $value);
        }
    }

    /**
     * @param ClassMetadata<object> $metadata
     * @param array<string> $excludedAttributes
     *
     * @return list<string>
     */
    private function getCopiedFieldNames(ClassMetadata $metadata, array $excludedAttributes): array
    {
        $fields = [];

        foreach ($metadata->fieldMappings as $field => $mapping) {
            if (
                $metadata->isIdentifier($field)
                || ($metadata->isVersioned && $metadata->versionField === $field)
                || ($mapping->generated ?? ClassMetadata::GENERATED_NEVER) !== ClassMetadata::GENERATED_NEVER
                || $mapping->declaredField !== null
                || $mapping->notInsertable === true
                || in_array($field, $excludedAttributes, true)
            ) {
                continue;
            }

            $fields[] = $field;
        }

        return $fields;
    }

    /**
     * Doctrine maps a nested value object under a dotted key the owner has no
     * property accessor for, so each level is reached through its own
     * embeddable's metadata rather than through the record's.
     */
    private function cloneEmbeddable(object $value): object
    {
        $clone = clone $value;
        $metadata = $this->entityManager->getClassMetadata($value::class);

        foreach ($metadata->embeddedClasses as $property => $mapping) {
            if ($mapping->declaredField !== null) {
                continue;
            }

            $nested = $metadata->getFieldValue($clone, $property);

            if (is_object($nested)) {
                $metadata->setFieldValue($clone, $property, $this->cloneEmbeddable($nested));
            }
        }

        return $clone;
    }
}
