<?php

declare(strict_types=1);

namespace Sylament\Support\Colors;

use Closure;
use InvalidArgumentException;
use LogicException;
use Psr\Container\ContainerInterface;
use Sylament\Support\Colors\Contracts\HasColor;
use Sylament\Support\Colors\Contracts\HasDefaultGrayColor;
use Sylament\Support\Concerns\EvaluatesClosures;
use Sylament\Support\Contracts\CurrentOverrides;
use Symfony\Contracts\Service\ResetInterface;

use function Sylament\Support\blank;

class ColorManager implements ResetInterface
{
    use EvaluatesClosures;

    /**
     * The shade grid every palette is addressed by, mirroring `Color::generatePalette()`'s steps
     * and the per-step rules `utilities.css` hand-writes.
     *
     * @var list<int>
     */
    public const array SHADES = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    /**
     * @var array<string, array<int, string>>
     */
    public const array DEFAULT_COLORS = [
        'danger' => Color::Red,
        'gray' => Color::Zinc,
        'info' => Color::Indigo,
        'primary' => Color::Amber,
        'success' => Color::Green,
        'warning' => Color::Amber,
    ];

    /**
     * @var array<array<string, array<int, string>|string>|Closure>
     */
    protected array $colors = [];

    /**
     * The app-wide palette under the key `''`, each scope's under its own.
     *
     * @internal
     *
     * @var array<string, array<string, array<int, string>>>
     */
    protected array $cachedColors = [];

    /**
     * @internal
     *
     * @var array<string, array<string, array<string, list<string>>>>
     */
    protected array $componentClasses = [];

    /**
     * @internal keyed by the scope too, because a policy may read another palette (`gray`) from this manager
     *
     * @var array<string, array<string, array<string, list<string>>>>
     */
    protected array $componentCustomStyles = [];

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly CurrentOverrides $currentOverrides,
    ) {
    }

    /**
     * Palettes are checked lazily, by `getColors()`: a colour string becomes a palette only there,
     * and a closure cannot be resolved before then.
     *
     * @param array<string, array<int, string>|string>|Closure $colors
     */
    public function register(array|Closure $colors): static
    {
        $this->colors[] = $colors;

        return $this;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function getColors(): array
    {
        return $this->getColorsForScope($this->getScopeCacheKey());
    }

    /**
     * Drops every scope's palettes and the classes and styles built from them, so a scope's colours are evaluated again on the next request;
     * the app-wide entry stays for the process.
     *
     * @internal
     */
    public function reset(): void
    {
        $this->cachedColors = array_intersect_key($this->cachedColors, ['' => true]);
        $this->componentClasses = array_intersect_key($this->componentClasses, ['' => true]);
        $this->componentCustomStyles = array_intersect_key($this->componentCustomStyles, ['' => true]);
    }

    /**
     * The shipped defaults, then every `register()`ed set, then the current scope's colours, a later set winning per palette name.
     *
     * @internal
     *
     * @return array<string, array<int, string>>
     */
    protected function getColorsForScope(string $scopeKey): array
    {
        if (isset($this->cachedColors[$scopeKey])) {
            return $this->cachedColors[$scopeKey];
        }

        $cachedColors = [];

        foreach ([static::DEFAULT_COLORS, ...$this->colors, $this->currentOverrides->getColors()] as $colors) {
            foreach ($this->evaluate($colors) as $name => $color) {
                $cachedColors[$name] = is_string($color)
                    ? Color::generatePalette($color)
                    : $this->normalizePalette($name, $color);
            }
        }

        return $this->cachedColors[$scopeKey] = $cachedColors;
    }

    /**
     * @internal
     */
    protected function getScopeCacheKey(): string
    {
        return $this->currentOverrides->getScopeKey() ?? '';
    }

    /**
     * @return array<int, string>|null
     */
    public function getColor(string $color): ?array
    {
        return $this->getColors()[$color] ?? null;
    }

    /**
     * @param class-string<HasColor>|HasColor $component
     * @return list<string>
     */
    public function getComponentClasses(string|HasColor $component, ?string $color): array
    {
        if (blank($color)) {
            return [];
        }

        $scopeKey = $this->getScopeCacheKey();
        $componentKey = $this->getComponentCacheKey($component);

        if (isset($this->componentClasses[$scopeKey][$componentKey][$color])) {
            return $this->componentClasses[$scopeKey][$componentKey][$color];
        }

        $component = $this->resolveComponent($component);

        if ($color === 'gray' && $component instanceof HasDefaultGrayColor) {
            return $this->componentClasses[$scopeKey][$componentKey][$color] = [];
        }

        $classes = ['sy-color', 'sy-color-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $color)];

        $resolvedColor = $this->getColorsForScope($scopeKey)[$color] ?? null;

        if ($resolvedColor === null) {
            return $this->componentClasses[$scopeKey][$componentKey][$color] = $classes;
        }

        $map = $component->getColorMap($resolvedColor);

        return $this->componentClasses[$scopeKey][$componentKey][$color] = [
            ...$classes,
            ...array_map(
                fn (int $shade, string $key): string => match ($key) {
                    'bg' => "sy-bg-color-{$shade}",
                    'dark:bg' => "dark:sy-bg-color-{$shade}",
                    'dark:hover:bg' => "dark:hover:sy-bg-color-{$shade}",
                    'dark:hover:text' => "dark:hover:sy-text-color-{$shade}",
                    'dark:text' => "dark:sy-text-color-{$shade}",
                    'hover:bg' => "hover:sy-bg-color-{$shade}",
                    'hover:text' => "hover:sy-text-color-{$shade}",
                    'text' => "sy-text-color-{$shade}",
                    default => throw new LogicException("Invalid color mapping key [{$key}]."),
                },
                array_values($map),
                array_keys($map),
            ),
        ];
    }

    /**
     * @param class-string<HasColor>|HasColor $component
     * @param array<int, string> $color
     * @return list<string>
     */
    public function getComponentCustomStyles(string|HasColor $component, array $color): array
    {
        $scopeKey = $this->getScopeCacheKey();
        $componentKey = $this->getComponentCacheKey($component);
        $colorKey = serialize($color);

        if (isset($this->componentCustomStyles[$scopeKey][$componentKey][$colorKey])) {
            return $this->componentCustomStyles[$scopeKey][$componentKey][$colorKey];
        }

        $this->assertCompletePalette($color, sprintf('The color palette passed to [%s]', $componentKey));

        $map = $this->resolveComponent($component)->getColorMap($color);

        return $this->componentCustomStyles[$scopeKey][$componentKey][$colorKey] = [
            ...array_map(
                fn (string $shadeColor, int $shade): string => "--sy-color-{$shade}: " . $this->sanitizeCssColor($shadeColor),
                array_values($color),
                array_keys($color),
            ),
            ...array_map(
                fn (int $shade, string $key): string => '--sy-' . str_replace(':', '-', $key) . ': ' . ($shade === 0 ? 'oklch(1 0 0)' : "var(--sy-color-{$shade})"),
                array_values($map),
                array_keys($map),
            ),
        ];
    }

    /**
     * @internal
     *
     * @param array<int, string> $palette
     * @return array<int, string>
     */
    protected function normalizePalette(string $name, array $palette): array
    {
        $this->assertCompletePalette($palette, sprintf('The color palette [%s]', $name));

        return array_map(Color::convertToOklch(...), $palette);
    }

    /**
     * Both shapes throw rather than degrade, because neither fails where anyone would look for it.
     * A palette missing grid shades either renders — `Color::findShade()` walks whatever it is
     * handed and settles on another shade or on the declared fallback — or dies inside a policy
     * reading a shade that is not there. A shade off the grid renders nothing at all, since the
     * `sy-*-color-{shade}` utilities and the `--color-color-{shade}` theme entries that read it
     * are hand-written one per step.
     *
     * A palette generated from a colour string carries the whole grid, so only a palette written
     * out shade by shade — registered or passed inline to `color()` — can fail either check.
     *
     * @internal
     *
     * @param array<int, string> $palette
     */
    protected function assertCompletePalette(array $palette, string $subject): void
    {
        foreach (array_keys($palette) as $shade) {
            if (!in_array($shade, static::SHADES, true)) {
                throw new InvalidArgumentException(sprintf(
                    '%s carries the shade [%s], which is outside the shade grid [%s].',
                    $subject,
                    $shade,
                    implode(', ', static::SHADES),
                ));
            }
        }

        $missingShades = array_diff(static::SHADES, array_keys($palette));

        if ($missingShades !== []) {
            throw new InvalidArgumentException(sprintf(
                '%s is missing the shades [%s].',
                $subject,
                implode(', ', $missingShades),
            ));
        }
    }

    /**
     * A policy carries no per-instance state — the outlined button is a subclass rather than
     * Filament's constructor flag — so its class is its whole cache identity. Filament keys on
     * `serialize()`, which here would walk the `ColorManager` a policy holds into the container.
     *
     * @internal
     *
     * @param class-string<HasColor>|HasColor $component
     */
    protected function getComponentCacheKey(string|HasColor $component): string
    {
        return is_string($component) ? $component : $component::class;
    }

    /**
     * @internal
     *
     * @param class-string<HasColor>|HasColor $component
     */
    protected function resolveComponent(string|HasColor $component): HasColor
    {
        if (!is_string($component)) {
            return $component;
        }

        $resolved = $this->container->get($component);

        if (!$resolved instanceof HasColor) {
            throw new LogicException(sprintf('The color component [%s] must resolve to a service implementing [%s].', $component, HasColor::class));
        }

        return $resolved;
    }

    /**
     * Security: the value is interpolated into a style attribute here and into a style element in
     * `ColorExtension::sylamentStyles()`, so a value carrying any character outside CSS colour
     * syntax — a quote, a semicolon, a brace, an angle bracket — is dropped whole.
     */
    public function sanitizeCssColor(string $color): string
    {
        return preg_match('/^[a-zA-Z0-9\s.,%()#\/-]+$/', $color) === 1 ? $color : '';
    }
}
