<?php

declare(strict_types=1);

namespace Sylament\Panels\Navigation;

use BackedEnum;
use Closure;
use LogicException;
use Sylament\Support\Components\Component;
use Sylament\Support\Components\Concerns\HasBadgeTooltip;
use Sylament\Support\Components\Concerns\HasExtraAttributes;
use Sylament\Support\Components\Concerns\HasIcon;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Support\Icons\IconManager;
use Sylament\Support\Twig\Template;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;
use UnitEnum;

use function Sylament\Support\blank;
use function Sylament\Support\filled;
use function Sylament\Support\sanitize_url;

class NavigationItem extends Component
{
    use HasBadgeTooltip;
    use HasExtraAttributes;
    use HasIcon {
        getIcon as private getOwnIcon;
    }
    private const array ALLOWED_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    protected string|Closure|null $key = null;

    protected string|Closure|null $parentItem = null;

    /**
     * @var array<NavigationItem>|Closure
     */
    protected array|Closure $childItems = [];

    protected string|BackedEnum|Markup|Template|Closure|null $activeIcon = null;

    protected string|Markup|Template|TranslatableInterface|Closure $label;

    protected string|TranslatableInterface|Closure|null $badge = null;

    /**
     * @var string | array<string> | Closure | null
     */
    protected string|array|Closure|null $badgeColor = null;

    protected string|UnitEnum|TranslatableInterface|Closure|null $group = null;

    protected bool|Closure|null $isActive = null;

    protected bool|Closure $isHidden = false;

    protected bool|Closure $isVisible = true;

    protected bool|Closure $shouldOpenUrlInNewTab = false;

    protected int|Closure|null $sort = null;

    protected string|Closure|null $url = null;

    private ?UrlGeneratorInterface $urlGenerator = null;

    private ?RequestStack $requestStack = null;

    private ?IconManager $iconManager = null;

    public static function make(string|Markup|Template|TranslatableInterface|Closure|null $label = null): static
    {
        $item = static::newInstance();

        if (filled($label)) {
            $item->label($label);
        }

        $item->configure();

        return $item;
    }

    #[Required]
    public function setEvaluationServices(UrlGeneratorInterface $urlGenerator, RequestStack $requestStack, IconManager $iconManager): void
    {
        $this->urlGenerator = $urlGenerator;
        $this->requestStack = $requestStack;
        $this->iconManager = $iconManager;
    }

    public function key(string|Closure|null $key): static
    {
        $this->key = $key;

        return $this;
    }

    public function label(string|Markup|Template|TranslatableInterface|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function activeIcon(string|BackedEnum|Markup|Template|Closure|null $activeIcon): static
    {
        $this->activeIcon = $activeIcon;

        return $this;
    }

    /**
     * @param  string | array<string> | Closure | null  $color
     */
    public function badge(string|TranslatableInterface|Closure|null $badge, string|array|Closure|null $color = null): static
    {
        $this->badge = $badge;

        if ($color !== null) {
            $this->badgeColor($color);
        }

        return $this;
    }

    /**
     * @param  string | array<string> | Closure | null  $color
     */
    public function badgeColor(string|array|Closure|null $color): static
    {
        $this->badgeColor = $color;

        return $this;
    }

    public function group(string|UnitEnum|TranslatableInterface|Closure|null $group): static
    {
        $this->group = $group;

        return $this;
    }

    public function parentItem(string|Closure|null $group): static
    {
        $this->parentItem = $group;

        return $this;
    }

    public function activeWhen(?Closure $callback): static
    {
        $this->isActive = $callback;

        return $this;
    }

    public function hidden(bool|Closure $condition = true): static
    {
        $this->isHidden = $condition;

        return $this;
    }

    public function visible(bool|Closure $condition = true): static
    {
        $this->isVisible = $condition;

        return $this;
    }

    public function sort(int|Closure|null $sort): static
    {
        $this->sort = $sort;

        return $this;
    }

    public function url(string|Closure|null $url, bool|Closure|null $shouldOpenInNewTab = null): static
    {
        $this->url = $url;

        if ($shouldOpenInNewTab !== null) {
            $this->openUrlInNewTab($shouldOpenInNewTab);
        }

        return $this;
    }

    public function openUrlInNewTab(bool|Closure $condition = true): static
    {
        $this->shouldOpenUrlInNewTab = $condition;

        return $this;
    }

    public function getActiveIcon(): string|BackedEnum|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->activeIcon));
    }

    public function getKey(): string
    {
        return $this->evaluate($this->key) ?? (string) $this->getLabel();
    }

    public function getLabel(): string|Markup
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->label)));
    }

    public function getBadge(): ?string
    {
        $badge = $this->evaluate($this->badge);

        return $this->translateText($badge);
    }

    /**
     * @return string | array<string> | null
     */
    public function getBadgeColor(?string $badge = null): string|array|null
    {
        return $this->evaluate($this->badgeColor, ['badge' => $badge]);
    }

    public function getGroup(): string|UnitEnum|null
    {
        $group = $this->evaluate($this->group);

        if ($group instanceof UnitEnum) {
            return $group;
        }

        return $this->translateText($group);
    }

    public function getParentItem(): ?string
    {
        return $this->evaluate($this->parentItem);
    }

    public function getIcon(string|BackedEnum|Markup|null $default = null): string|BackedEnum|Markup|null
    {
        $icon = $this->getOwnIcon($default);

        if (blank($icon) && $this->getChildItems() !== []) {
            throw new LogicException(sprintf('Navigation item [%s] has child items but no icon. Parent items must have an icon to ensure a proper user experience.', $this->getLabel()));
        }

        return $icon;
    }

    public function getSort(): int
    {
        return $this->evaluate($this->sort) ?? -1;
    }

    public function getUrl(): ?string
    {
        return sanitize_url($this->evaluate($this->url), self::ALLOWED_URL_SCHEMES);
    }

    public function shouldOpenUrlInNewTab(): bool
    {
        return (bool) $this->evaluate($this->shouldOpenUrlInNewTab);
    }

    public function isActive(): bool
    {
        if ($this->isActive instanceof Closure) {
            $this->isActive = (bool) $this->evaluate($this->isActive);
        }

        return (bool) $this->isActive;
    }

    public function hasActiveChildItems(): bool
    {
        return array_any($this->getChildItems(), fn(NavigationItem $childItem): bool => $childItem->isActive());
    }

    /**
     * @param array<NavigationItem>|Closure $items
     */
    public function childItems(array|Closure $items): static
    {
        $this->childItems = $items;

        return $this;
    }

    /**
     * @return array<NavigationItem>
     */
    public function getChildItems(): array
    {
        return $this->evaluate($this->childItems);
    }

    /**
     * @internal the nesting pass the panel's navigation and a page's sub-navigation share: each item naming a parent by key or label joins that root's children in sort order, and a child whose parent `$items` lacks is dropped
     *
     * @param array<NavigationItem> $items
     *
     * @return array<NavigationItem>
     */
    public static function nestUnderParentItems(array $items): array
    {
        $itemsByParent = [];

        foreach ($items as $item) {
            $itemsByParent[$item->getParentItem() ?? ''][] = $item;
        }

        $roots = $itemsByParent[''] ?? [];
        unset($itemsByParent['']);

        foreach ($itemsByParent as $parentKey => $children) {
            $parent = array_find($roots, static fn(NavigationItem $item): bool => $item->getKey() === (string) $parentKey || (string) $item->getLabel() === (string) $parentKey);

            if ($parent === null) {
                continue;
            }

            $mergedChildren = [...$parent->getChildItems(), ...$children];
            usort($mergedChildren, static fn(NavigationItem $a, NavigationItem $b): int => $a->getSort() <=> $b->getSort());
            $parent->childItems($mergedChildren);
        }

        return $roots;
    }

    public function isHidden(): bool
    {
        if ($this->evaluate($this->isHidden)) {
            return true;
        }

        return ! $this->evaluate($this->isVisible);
    }

    public function isVisible(): bool
    {
        return ! $this->isHidden();
    }

    protected function resolveDefaultClosureDependencyForEvaluationByType(string $parameterType): ?ClosureParameter
    {
        return match ($parameterType) {
            UrlGeneratorInterface::class => $this->urlGenerator instanceof UrlGeneratorInterface ? ClosureParameter::make($this->urlGenerator) : null,
            RequestStack::class => $this->requestStack instanceof RequestStack ? ClosureParameter::make($this->requestStack) : null,
            IconManager::class => $this->iconManager instanceof IconManager ? ClosureParameter::make($this->iconManager) : null,
            default => null,
        };
    }
}
