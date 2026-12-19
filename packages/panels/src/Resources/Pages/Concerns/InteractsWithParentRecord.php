<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Pages\Concerns;

use Closure;
use Doctrine\ORM\QueryBuilder;
use LogicException;
use Sylament\Panels\Resources\ParentResourceRegistration;
use Sylament\Panels\Resources\Resource;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * The records a nested page hangs under: their route keys on the wire, root
 * first, and the chain they resolve to.
 */
trait InteractsWithParentRecord
{
    /**
     * The ancestor route keys, keyed by the parameter each travels under and
     * ordered root-first — keys, never records, exactly as {@see $record} is.
     *
     * @var array<string, string>
     */
    #[LiveProp(hydrateWith: 'hydrateParentRecords')]
    public array $parentRecords = [];

    /**
     * @var list<array{parameter: string, resource: Resource, record: object}>|null
     */
    private ?array $resolvedParentRecords = null;

    /**
     * UX sets the prop only once this returns, so it sets it first for the access check.
     *
     * @internal
     *
     * @param array<string, string> $parentRecords
     *
     * @return array<string, string>
     */
    public function hydrateParentRecords(array $parentRecords): array
    {
        $this->parentRecords = $parentRecords;
        $this->authorizeAccessOnceHydrated('parentRecords');

        return $parentRecords;
    }

    /**
     * The record directly above this page, or null where the resource nests
     * under nothing.
     */
    public function getParentRecord(): ?object
    {
        $chain = $this->getResolvedParentRecords();

        return $chain === [] ? null : array_last($chain)['record'];
    }

    public function getParentRecordTitle(): string
    {
        $resource = $this->getParentResourceInstance()
            ?? throw new LogicException(sprintf('The page [%s] belongs to a resource that names no parent, so it has no parent record to title.', static::class));

        $record = $this->getParentRecord();

        return $record !== null && $resource->hasRecordTitle()
            ? $resource->getRecordTitle($record)
            : $resource->getTitleCaseRecordLabel();
    }

    /**
     * The modifier a record resolution runs through while a parent is in force:
     * this resource's records narrowed to that parent record, and null where the
     * page hangs under nothing. Every key a page resolves goes through it —
     * including the unchecksummed one a mounted action's descriptor carries.
     */
    public function getParentRecordScope(): ?Closure
    {
        $parentRecord = $this->getParentRecord();

        if ($parentRecord === null) {
            return null;
        }

        $resource = $this->getResourceInstance();

        return fn(): QueryBuilder => $resource->getParentScopedRecordQuery($parentRecord);
    }

    public function getParentResourceInstance(): ?Resource
    {
        $registration = $this->getResourceInstance()->getParentResourceRegistration();

        return $registration instanceof ParentResourceRegistration
            ? $this->getResourceRegistry()->get($registration->parentResource)
            : null;
    }

    /**
     * Each ancestor, nearest first: its resource's `canAccess()`, then the ladder on its record.
     *
     * @throws AccessDeniedHttpException at the first ancestor that refuses
     */
    protected function authorizeParentRecordAccess(): void
    {
        $this->getResourceInstance()->authorizeRecordChain($this->getResolvedParentRecords());
    }

    /**
     * The ancestors above this page, root-first, as its resource resolves its
     * keys ({@see Resource::resolveParentRecordChain()}). Memoized for the
     * request; the keys are re-resolved on the next one.
     *
     * @internal
     *
     * @return list<array{parameter: string, resource: Resource, record: object}>
     */
    protected function getResolvedParentRecords(): array
    {
        return $this->resolvedParentRecords ??= $this->getResourceInstance()->resolveParentRecordChain($this->parentRecords);
    }
}
