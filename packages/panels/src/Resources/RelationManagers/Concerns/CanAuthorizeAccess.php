<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\RelationManagers\Concerns;

use LogicException;
use Sylament\Panels\DependencyInjection\PageResolver;
use Sylament\Panels\Resources\Pages\Page;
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
        $this->authorizeOwnerRecordAccess($ownerRecord, $pageClass);

        $this->hasAuthorizedAccess = true;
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
     * Asks what the owner page asks of its record: the page's own gate with the owner as its record, its resource's
     * `canAccess()`, the record ladder on the owner, and, under a nested page, each ancestor's `canAccess()` and ladder.
     *
     * @param class-string<Page> $pageClass
     *
     * @throws AccessDeniedHttpException at the first that refuses
     */
    private function authorizeOwnerRecordAccess(object $ownerRecord, string $pageClass): void
    {
        $page = $this->getOwnerPageResolver()->get($pageClass);

        if ((! $page instanceof Page) || (! $page->canAccess(['record' => $ownerRecord]))) {
            throw AccessDecisions::denial(subject: $ownerRecord);
        }

        $resource = $this->getOwnerPageResource();

        if (! $resource->canAccess()) {
            throw AccessDecisions::denial(subject: $resource->getRecordClass());
        }

        $response = $resource->getRecordAccessResponse($ownerRecord);

        if (! $response->isGranted) {
            throw AccessDecisions::denial($response, subject: $ownerRecord);
        }

        $resource->authorizeRecordChain($this->getResolvedParentRecords());
    }

    private function getOwnerPageResolver(): PageResolver
    {
        return $this->ownerPageResolver
            ?? throw new LogicException(sprintf('The relation manager [%s] was built outside the container, so it holds no page resolver; register it as an autowired service.', static::class));
    }
}
