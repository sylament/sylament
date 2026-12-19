<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\RelationManagers;

use Closure;
use LogicException;
use Sylament\Panels\DependencyInjection\RelationManagerResolver;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Support\Components\Component;
use Sylament\Support\Components\Concerns\HasBadge;
use Sylament\Support\Components\Concerns\HasBadgeTooltip;
use Sylament\Support\Components\Concerns\HasIcon;
use Sylament\Support\Components\Concerns\HasIconPosition;
use Sylament\Support\Evaluation\ClosureParameter;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * Several relation managers behind one tab: the group supplies the tab's label
 * and chrome, and the page mounts every manager it holds inside that tab.
 */
class RelationGroup extends Component
{
    use HasBadge;
    use HasBadgeTooltip;
    use HasIcon;
    use HasIconPosition;

    protected string|TranslatableInterface|Closure $label;

    /**
     * @var array<class-string<RelationManager>|RelationManagerConfiguration>|Closure
     */
    protected array|Closure $managers = [];

    protected ?object $ownerRecord = null;

    /**
     * @var class-string<Page>|null
     */
    protected ?string $pageClass = null;

    /**
     * @internal the owner page's ancestors, which the owner checks of the group's filter walk
     *
     * @var list<array{parameter: string, resource: Resource, record: object}>
     */
    protected array $resolvedParentRecords = [];

    /**
     * The tab the callback answers, typed into the union so `evaluate()` infers
     * it — the same shape tables' query scopes carry.
     */
    protected Tab|Closure|null $modifyTabUsing = null;

    private ?RelationManagerResolver $relationManagerResolver = null;

    /**
     * @param array<class-string<RelationManager>|RelationManagerConfiguration>|Closure $managers
     */
    public static function make(string|TranslatableInterface|Closure $label, array|Closure $managers = []): static
    {
        $relationGroup = static::newInstance();

        $relationGroup->label($label);
        $relationGroup->managers($managers);

        $relationGroup->configure();

        return $relationGroup;
    }

    /**
     * @internal
     */
    #[Required]
    public function setRelationManagerResolver(RelationManagerResolver $relationManagerResolver): void
    {
        $this->relationManagerResolver = $relationManagerResolver;
    }

    public function label(string|TranslatableInterface|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * @param array<class-string<RelationManager>|RelationManagerConfiguration>|Closure $managers
     */
    public function managers(array|Closure $managers): static
    {
        $this->managers = $managers;

        return $this;
    }

    public function ownerRecord(?object $record): static
    {
        $this->ownerRecord = $record;

        return $this;
    }

    /**
     * @param class-string<Page>|null $class
     */
    public function pageClass(?string $class): static
    {
        $this->pageClass = $class;

        return $this;
    }

    /**
     * The owner page hands its ancestors over with its owner and its class, so the group's filter asks what the page's
     * own filter asks.
     *
     * @internal
     *
     * @param list<array{parameter: string, resource: Resource, record: object}> $records the owner page's ancestors root-first, as the page resolves them
     */
    public function resolvedParentRecords(array $records): static
    {
        $this->resolvedParentRecords = $records;

        return $this;
    }

    public function tab(?Closure $callback): static
    {
        $this->modifyTabUsing = $callback;

        return $this;
    }

    public function getLabel(): string
    {
        $label = $this->evaluate($this->label);

        return $this->translateText($label);
    }

    /**
     * The managers this group shows, filtered by each one's own access answer
     * once the owner and the page are both known, and none when the owner
     * checks every manager asks refuse the user.
     *
     * @return array<class-string<RelationManager>|RelationManagerConfiguration>
     */
    public function getManagers(): array
    {
        $managers = $this->evaluate($this->managers);

        $ownerRecord = $this->getOwnerRecord();
        $pageClass = $this->getPageClass();

        if ($ownerRecord === null || $pageClass === null) {
            return $managers;
        }

        $managers = array_filter(
            $managers,
            fn(string|RelationManagerConfiguration $manager): bool => $this->getRelationManagerResolver()->get($this->normalizeRelationManagerClass($manager))->canViewForRecord($ownerRecord, $pageClass),
        );

        $manager = array_first($managers);

        if ($manager === null || $this->getRelationManagerResolver()->get($this->normalizeRelationManagerClass($manager))->canAccessOwnerRecord($ownerRecord, $pageClass, $this->resolvedParentRecords)) {
            return $managers;
        }

        return [];
    }

    public function getOwnerRecord(): ?object
    {
        return $this->ownerRecord;
    }

    /**
     * @return class-string<Page>|null
     */
    public function getPageClass(): ?string
    {
        return $this->pageClass;
    }

    public function getTabComponent(): Tab
    {
        $badge = $this->getBadge();

        $tab = Tab::make($this->getLabel())
            ->badge($badge)
            ->badgeColor($this->getBadgeColor($badge))
            ->badgeTooltip($this->getBadgeTooltip($badge))
            ->icon($this->getIcon())
            ->iconPosition($this->getIconPosition());

        return $this->evaluate($this->modifyTabUsing, ['tab' => $tab]) ?? $tab;
    }

    /**
     * @param class-string<RelationManager>|RelationManagerConfiguration $manager
     *
     * @return class-string<RelationManager>
     */
    protected function normalizeRelationManagerClass(string|RelationManagerConfiguration $manager): string
    {
        return $manager instanceof RelationManagerConfiguration ? $manager->relationManager : $manager;
    }

    /**
     * @internal the locator the group asks each manager's gate through
     */
    protected function getRelationManagerResolver(): RelationManagerResolver
    {
        return $this->relationManagerResolver
            ?? throw new LogicException(sprintf('The relation group [%s] was built outside the container, so it holds no relation manager resolver; build it with make() once the kernel has booted.', static::class));
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return match ($parameterName) {
            'ownerRecord' => ClosureParameter::make($this->getOwnerRecord()),
            'pageClass' => ClosureParameter::make($this->getPageClass()),
            default => parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
        };
    }

    protected function resolveDefaultClosureDependencyForEvaluationByType(string $parameterType): ?ClosureParameter
    {
        $ownerRecord = $this->getOwnerRecord();

        if ($ownerRecord === null || ! $ownerRecord instanceof $parameterType) {
            return parent::resolveDefaultClosureDependencyForEvaluationByType($parameterType);
        }

        return ClosureParameter::make($ownerRecord);
    }
}
