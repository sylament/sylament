<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources;

/**
 * One parent → child resource link: the two resources, and the association the
 * child records hang off — {@see getRelationshipName()} answers null until a
 * caller names one, which leaves the child free to derive it from the mapping.
 */
readonly class ParentResourceRegistration
{
    /**
     * @param class-string<Resource> $parentResource
     * @param class-string<Resource> $childResource
     */
    public function __construct(
        public string $parentResource,
        public string $childResource,
        protected ?string $relationshipName = null,
    ) {
    }

    public function relationship(string $name): static
    {
        return clone($this, ['relationshipName' => $name]);
    }

    public function getRelationshipName(): ?string
    {
        return $this->relationshipName;
    }
}
