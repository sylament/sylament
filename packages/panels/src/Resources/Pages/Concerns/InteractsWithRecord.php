<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Pages\Concerns;

use LogicException;
use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

use function Sylament\Support\filled;

/**
 * The one record a page is opened on: the route key the wire carries, the
 * record it resolves to, and the title both are read through.
 */
trait InteractsWithRecord
{
    /**
     * The record's route key, never the record itself — the wire carries a
     * scalar and `getRecord()` resolves it. The type is a single nullable
     * string rather than Filament's `int|string`, because
     * `LiveComponentMetadataFactory` throws on any union-typed `LiveProp`;
     * `mount()` takes the union instead.
     */
    #[LiveProp(hydrateWith: 'hydrateRecord', dehydrateWith: 'dehydrateRecord')]
    public ?string $record = null;

    /**
     * @internal the memo of `getRecord()`
     */
    protected ?object $resolvedRecord = null;

    /**
     * The parent keys are assigned before the record key, and nothing else is
     * assigned here: a page resolves its record inside its own mount tail, and
     * a chain arriving after that would scope nothing.
     *
     * @param array<string, string> $parentRecords
     */
    public function mountRecord(int|string $record, array $parentRecords = []): void
    {
        $this->parentRecords = $parentRecords;
        $this->record = (string) $record;
    }

    /**
     * UX sets the prop only once this returns, so it sets it first for the access check.
     *
     * @internal
     */
    public function hydrateRecord(?string $record): ?string
    {
        $this->record = $record;
        $this->authorizeAccessOnceHydrated('record');

        return $record;
    }

    /**
     * The wire value is the route key the property holds, not the entity
     * `PropertyAccessor` reads out of the same-named `getRecord()`.
     */
    public function dehydrateRecord(mixed $value): ?string
    {
        return $this->record;
    }

    public function hasRecord(): bool
    {
        return filled($this->record);
    }

    /**
     * The record's route key as the wire carries it — the value an embedded
     * child is mounted with, where the record object itself cannot travel.
     */
    public function getRecordKey(): ?string
    {
        return $this->record;
    }

    public function getRecord(): object
    {
        if ($this->resolvedRecord !== null) {
            return $this->resolvedRecord;
        }

        $key = $this->record;

        if ($key === null) {
            throw new LogicException(sprintf('The page [%s] has no record yet: it is read before it mounts (the document title, body attributes and layout are), so read the record there through getRecordTitle() or hasRecord(), never getRecord().', static::class));
        }

        $record = $this->getResourceInstance()->resolveRecordRouteBinding($key, $this->getParentRecordScope());

        if ($record === null) {
            throw new NotFoundHttpException(sprintf('No record matching [%s] exists for the resource [%s].', $key, static::getResource()));
        }

        return $this->resolvedRecord = $record;
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    protected function getAccessCheckedProps(): array
    {
        return [...parent::getAccessCheckedProps(), 'record'];
    }

    /**
     * A record page's gate takes its own record, resolved first, so a key naming no record answers 404 before any refusal.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    protected function getCanAccessParameters(): array
    {
        return ['record' => $this->getRecord()];
    }

    /**
     * The resource trail, then this record — titled, and linked to the page that
     * shows it where the resource has one the user may open — then the page's own
     * crumb. A record the resource titles by nothing at all leaves the trail as it is.
     *
     * @return array<int|string, string|Markup|TranslatableInterface>
     */
    public function getBreadcrumbs(): array
    {
        $breadcrumbs = $this->getResourceBreadcrumbs();
        $resource = $this->getResourceInstance();
        $key = $this->getRecordKey();

        if ($key !== null && $resource->hasRecordTitle()) {
            $breadcrumbs = $this->appendBreadcrumb(
                $breadcrumbs,
                $this->getRecordBreadcrumbUrl($resource, $this->parentRecords, $this->getRecord(), $key),
                $this->getRecordTitle(),
            );
        }

        $breadcrumbs[] = $this->getBreadcrumb();

        return $breadcrumbs;
    }

    /**
     * A record page's band is the resource's, built around this page.
     *
     * @return array<NavigationGroup|NavigationItem>
     */
    public function getSubNavigation(): array
    {
        return $this->getResourceInstance()->getRecordSubNavigation($this);
    }

    /**
     * What a sibling page's URL is minted from: this record, and the ancestors
     * it hangs under — a nested page's siblings live under the same chain.
     *
     * @return array<string, mixed>
     */
    public function getSubNavigationParameters(): array
    {
        return [
            'record' => $this->getRecordKey(),
            ...$this->parentRecords,
        ];
    }

    /**
     * Pre-mount safe: `PageController` reads the document title off an
     * un-mounted page, where the record key is still null.
     */
    public function getRecordTitle(): string
    {
        $resource = $this->getResourceInstance();

        if ($this->record === null) {
            return $resource->getTitleCaseRecordLabel();
        }

        return $resource->hasRecordTitle()
            ? $resource->getRecordTitle($this->getRecord())
            : $resource->getTitleCaseRecordLabel();
    }
}
