<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use LogicException;
use Sylament\Support\Icons\IconManager;
use Symfony\Contracts\Service\Attribute\Required;
use Twig\Markup;

/**
 * Use it once per class hierarchy: a parent and a child that both use it each get their own private manager, and the container fills only the child's.
 */
trait HasIconManager
{
    private IconManager $iconManager;

    #[Required]
    public function setIconManager(IconManager $iconManager): void
    {
        $this->iconManager = $iconManager;
    }

    /**
     * The icon the current scope or the configuration names for the alias, else the shipped default.
     *
     * @internal
     *
     * @param string|array<string> $alias
     *
     * @throws LogicException when the component was built with new, so the container never called setIconManager()
     */
    protected function resolveIcon(string|array $alias, string $default): string|BackedEnum|Markup
    {
        if (!isset($this->iconManager)) {
            throw new LogicException(sprintf('The [%s] was built without the container, so setIconManager() never ran and it cannot resolve the icon alias "%s": build it through make() after the kernel has booted, or register the class as a service.', static::class, implode('", "', (array) $alias)));
        }

        return $this->iconManager->resolve($alias) ?? $default;
    }
}
