<?php

declare(strict_types=1);

namespace Sylament\Website\Host;

use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Schemas\State\AssociationTarget;
use Sylament\Schemas\State\Relationship;
use Sylament\Website\Example\ExampleClassLoader;

/**
 * The to-many association a table example's `relationship` attribute names (`Post.tags`), which the
 * compile checks and the table host lists for the entity's first record by key.
 */
final readonly class FixtureRelationship
{
    /**
     * @param class-string $ownerClass
     */
    private function __construct(
        public string $ownerClass,
        public string $name,
    ) {}

    /**
     * @throws InvalidArgumentException worded as the compile reports it, for a value that names
     *                                  no to-many association the docs entity manager maps on a
     *                                  fixture entity
     */
    public static function parse(string $value, AssociationReader $associationReader): self
    {
        $parts = explode('.', $value);

        if (count($parts) !== 2) {
            throw new InvalidArgumentException(sprintf('the relationship "%s" is not <Entity>.<association>', $value));
        }

        [$entity, $name] = $parts;
        $ownerClass = ExampleClassLoader::fixtureEntityClass($entity)
            ?? throw new InvalidArgumentException(sprintf('the relationship "%s" names no entity of fixtures/Entity/', $value));

        $target = $associationReader->describe($ownerClass, $name);

        if (! $target instanceof AssociationTarget || ! $target->isToMany) {
            throw new InvalidArgumentException(sprintf('the relationship "%s" names no to-many association of %s', $value, $ownerClass));
        }

        return new self($ownerClass, $name);
    }

    public function ofFirstRecord(ManagerRegistry $managerRegistry): Relationship
    {
        return new Relationship(owner: FixtureRecord::first($managerRegistry, $this->ownerClass), name: $this->name);
    }
}
