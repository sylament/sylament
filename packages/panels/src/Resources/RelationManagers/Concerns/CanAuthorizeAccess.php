<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\RelationManagers\Concerns;

use LogicException;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Support\Authorization\AccessDecisions;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\TwigComponent\Attribute\PostMount;

trait CanAuthorizeAccess
{
    protected bool $hasAuthorizedAccess = false;

    /**
     * @var array<string, true>
     */
    private array $hydratedAccessProps = [];

    private ?PageResolver $ownerPageResolver = null;

    /**
     * @internal the locator the access check takes its owner page's unmounted instance from
     */
    #[Required]
    public function setOwnerPageResolver(PageResolver $pageResolver): void
    {
        $this->ownerPageResolver = $pageResolver;
    }

    /**
     * @throws AccessDeniedHttpException when the manager, its owner page or a record it hangs under refuses the user
     */
    #[PostMount(priority: 100)]
    #[PostHydrate(priority: 100)]
    public function bootCanAuthorizeAccess(): void
    {
        if ($this->hasAuthorizedAccess) {
            return;
        }

        $ownerRecord = $this->getOwnerRecord();
        $pageClass = $this->getPageClass();

        // Security: a signed snapshot binds no user and survives a revoked access, so every request re-asks the manager's own answer.
        if (! $this->canViewForRecord($ownerRecord, $pageClass)) {
            throw AccessDecisions::denial(subject: $ownerRecord);
        }

        // Security: the owner page's gate, the ladder on the owner and each ancestor's are asked here and never inside
        // `canViewForRecord()`, so an override of that hook keeps them.
        $this->authorizeOwnerRecordAccess($ownerRecord, $pageClass, $this->getResolvedParentRecords());

        $this->hasAuthorizedAccess = true;
    }

    /**
     * Whether the user may reach the owner, by the questions the access check asks after `canViewForRecord()`. The
     * tabs and a relation group ask an unmounted instance, so it reads the owner, its page and the page's ancestors
     * from its arguments rather than from props.
     *
     * @internal
     *
     * @param class-string<Page> $pageClass
     * @param list<array{parameter: string, resource: Resource, record: object}> $parentRecords the owner page's ancestors root-first, as the page resolves them
     *
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function canAccessOwnerRecord(object $ownerRecord, string $pageClass, array $parentRecords): bool
    {
        try {
            $this->authorizeOwnerRecordAccess($ownerRecord, $pageClass, $parentRecords);
        } catch (AccessDeniedHttpException) {
            // A denial is the answer; strict's throw and a not-found error are faults, so they surface as the check's do.
            return false;
        }

        return true;
    }

    /**
     * The hydrate callback of each prop the check reads calls it once the prop is set.
     *
     * @internal
     */
    protected function authorizeAccessOnceHydrated(string $prop): void
    {
        $this->hydratedAccessProps[$prop] = true;

        // Security: UX runs every onUpdated hook after the last prop hydrates, so the last of these four to arrive runs the check, in whatever order UX hydrates them.
        if (isset($this->hydratedAccessProps['ownerRecord'], $this->hydratedAccessProps['pageClass'], $this->hydratedAccessProps['parentRecords'], $this->hydratedAccessProps['panelId'])) {
            $this->bootCanAuthorizeAccess();
        }
    }

    /**
     * @param class-string<Page> $pageClass
     * @param list<array{parameter: string, resource: Resource, record: object}> $parentRecords
     *
     * @throws AccessDeniedHttpException at the first that refuses
     */
    private function authorizeOwnerRecordAccess(object $ownerRecord, string $pageClass, array $parentRecords): void
    {
        $page = $this->getOwnerPageResolver()->get($pageClass);

        if ((! $page instanceof Page) || (! $page->canAccess(['record' => $ownerRecord]))) {
            throw AccessDecisions::denial(subject: $ownerRecord);
        }

        $resource = $this->getPageResource($pageClass);

        if (! $resource->canAccess()) {
            throw AccessDecisions::denial(subject: $resource->getRecordClass());
        }

        $response = $resource->getRecordAccessResponse($ownerRecord);

        if (! $response->isGranted) {
            throw AccessDecisions::denial($response, subject: $ownerRecord);
        }

        $resource->authorizeRecordChain($parentRecords);
    }

    private function getOwnerPageResolver(): PageResolver
    {
        return $this->ownerPageResolver
            ?? throw new LogicException(sprintf('The relation manager [%s] was built outside the container, so it holds no page resolver; register it as an autowired service.', static::class));
    }
}
