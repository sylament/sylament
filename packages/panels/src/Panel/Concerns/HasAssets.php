<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use LogicException;
use Sylament\Support\Assets\Asset;
use Sylament\Support\Assets\Css;
use Sylament\Support\Assets\Theme;

trait HasAssets
{
    /**
     * @var array<string, list<Css>>
     */
    protected array $assets = [];

    /**
     * @param array<Asset> $assets
     */
    public function assets(array $assets, string $package = 'app'): static
    {
        $stylesheets = [];

        foreach ($assets as $asset) {
            if ($asset instanceof Theme) {
                throw new LogicException(sprintf('Panel::assets() takes no theme: the theme "%s" replaces Sylament\'s sheet, so the panel names it through Panel::theme().', $asset->getId()));
            }

            if (!$asset instanceof Css) {
                throw new LogicException(sprintf('Panel::assets() takes only stylesheets (%s): %s', Css::class, self::describeNonStylesheet($asset)));
            }

            $stylesheets[] = $asset;
        }

        $this->assets[$package] = [
            ...($this->assets[$package] ?? []),
            ...array_map(static fn (Css $stylesheet): Css => $stylesheet->package($package), $stylesheets),
        ];

        return $this;
    }

    /**
     * Takes any value, since a caller that ignores the documented type hands in a bare path as `theme()` takes one.
     */
    private static function describeNonStylesheet(mixed $asset): string
    {
        if ($asset instanceof Asset) {
            return sprintf('the asset "%s" is a %s, a kind Sylament does not register.', $asset->getId(), $asset::class);
        }

        return sprintf("it was handed a %s, so wrap a sheet's path as Css::make('<id>', '<path>').", get_debug_type($asset));
    }

    /**
     * The sheets grouped by package, the packages in the order `assets()` first named them, even with no sheet, and each package's sheets in the order registered.
     *
     * @return list<Css>
     */
    public function getAssets(): array
    {
        return array_merge(...array_values($this->assets));
    }
}
