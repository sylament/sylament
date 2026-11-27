<?php

declare(strict_types=1);

namespace Sylament\Support\Icons;

use BackedEnum;
use LogicException;
use Sylament\Support\Contracts\CurrentOverrides;
use Symfony\UX\Icons\IconRendererInterface;
use Symfony\UX\Icons\UXIconsBundle;
use Twig\Markup;

class IconManager
{
    /**
     * @var array<string, string|BackedEnum|Markup>
     */
    protected array $icons = [];

    public function __construct(
        /**
         * @internal the renderer the constructor receives
         */
        protected readonly ?IconRendererInterface $renderer,
        /**
         * @internal the current scope, whose icons win over the registered ones
         */
        protected readonly CurrentOverrides $currentOverrides,
    ) {
    }

    /**
     * @param array<string, string|BackedEnum|Markup> $icons
     */
    public function register(array $icons): void
    {
        $this->icons = [
            ...$this->icons,
            ...$icons,
        ];
    }

    /**
     * The current scope's icon wins over the registered one per alias, and the first alias either names wins.
     *
     * @param string|array<string> $alias
     */
    public function resolve(string|array $alias): string|BackedEnum|Markup|null
    {
        $scopeIcons = $this->currentOverrides->getIcons();

        foreach ((array) $alias as $singleAlias) {
            if (array_key_exists($singleAlias, $scopeIcons)) {
                return $scopeIcons[$singleAlias];
            }

            if (array_key_exists($singleAlias, $this->icons)) {
                return $this->icons[$singleAlias];
            }
        }

        return null;
    }

    /**
     * @param array<string, string|bool> $attributes
     */
    public function renderIcon(string $name, array $attributes = []): string
    {
        if (!$this->renderer instanceof IconRendererInterface) {
            throw new LogicException(sprintf('Icon rendering requires symfony/ux-icons; register "%s" in your kernel.', UXIconsBundle::class));
        }

        return $this->renderer->renderIcon($name, $attributes);
    }
}
