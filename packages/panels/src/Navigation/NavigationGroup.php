<?php

declare(strict_types=1);

namespace Sylament\Panels\Navigation;

use Closure;
use LogicException;
use Sylament\Panels\Navigation\Concerns\HasExtraSidebarAttributes;
use Sylament\Panels\Navigation\Concerns\HasExtraTopbarAttributes;
use Sylament\Support\Components\Component;
use Sylament\Support\Components\Concerns\HasIcon;
use Sylament\Support\Contracts\Collapsible;
use Sylament\Support\Contracts\HasIcon as IconContract;
use Sylament\Support\Contracts\HasLabel;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;
use UnitEnum;

use function Sylament\Support\filled;

class NavigationGroup extends Component
{
    use HasExtraSidebarAttributes;
    use HasExtraTopbarAttributes;
    use HasIcon;

    protected bool|Closure $isCollapsed = false;

    protected bool|Closure|null $isCollapsible = null;

    protected bool $collapsibleFallback = true;

    /**
     * @var array<NavigationItem> | Closure
     */
    protected array|Closure $items = [];

    protected string|Markup|Template|TranslatableInterface|Closure|null $label = null;

    public static function make(string|Markup|Template|TranslatableInterface|Closure|null $label = null): static
    {
        $group = static::newInstance();

        if (filled($label)) {
            $group->label($label);
        }

        $group->configure();

        return $group;
    }

    public static function fromEnum(UnitEnum $case): static
    {
        $group = static::make()->label($case->name)->labelAndIconFromEnum($case);

        if ($case instanceof Collapsible) {
            $group->collapsed($case->isCollapsed());
            $group->collapsible($case->isCollapsible());
        }

        return $group;
    }

    /**
     * @internal the label and icon a case's contracts give a group, which `fromEnum()` and the panel's group for an unregistered case share; a case implementing neither label contract keeps the label the group has
     */
    public function labelAndIconFromEnum(UnitEnum $case): static
    {
        if ($case instanceof HasLabel) {
            $this->label($case->getLabel());
        } elseif ($case instanceof TranslatableInterface) {
            $this->label($case);
        }

        if ($case instanceof IconContract) {
            $this->icon($case->getIcon());
        }

        return $this;
    }

    public function label(string|Markup|Template|TranslatableInterface|Closure|null $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function collapsed(bool|Closure $condition = true): static
    {
        $this->isCollapsed = $condition;

        return $this;
    }

    public function collapsible(bool|Closure|null $condition = true): static
    {
        $this->isCollapsible = $condition;

        return $this;
    }

    public function collapsibleFallback(bool $fallback): static
    {
        $this->collapsibleFallback = $fallback;

        return $this;
    }

    /**
     * @param  array<NavigationItem> | Closure  $items
     */
    public function items(array|Closure $items): static
    {
        $this->items = $items;

        return $this;
    }

    public function getLabel(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->label)));
    }

    /**
     * @return array<NavigationItem>
     */
    public function getItems(): array
    {
        return $this->evaluate($this->items);
    }

    public function isCollapsed(): bool
    {
        if (! $this->isCollapsible()) {
            return false;
        }

        return (bool) $this->evaluate($this->isCollapsed);
    }

    public function isCollapsible(): bool
    {
        return (bool) ($this->evaluate($this->isCollapsible) ?? $this->collapsibleFallback);
    }

    /**
     * @internal the sidebar's refusal of a group whose icon its items' icons would sit beside, which Filament's group template throws
     */
    public function assertItemsHaveNoIcons(): void
    {
        if (! filled($this->getIcon())) {
            return;
        }

        foreach ($this->getItems() as $item) {
            if ($item->isHidden()) {
                continue;
            }

            if (filled($item->getIcon()) || filled($item->getActiveIcon())) {
                throw new LogicException(sprintf('Navigation group [%s] has an icon but one or more of its items also have icons. Either the group or its items can have icons, but not both. This is to ensure a proper user experience.', $this->getLabel()));
            }
        }
    }

    public function isActive(): bool
    {
        foreach ($this->getItems() as $item) {
            if ($item->isHidden()) {
                continue;
            }

            if ($item->isActive()) {
                return true;
            }
        }

        return false;
    }
}
