<?php

declare(strict_types=1);

namespace Sylament\Support\Twig\Extension;

use LogicException;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Contracts\HasColor;
use Symfony\Component\Asset\Packages;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

use function Sylament\Support\blank;

/**
 * @internal
 */
class ColorExtension extends AbstractExtension
{
    public function __construct(
        private readonly ColorManager $colors,
        private readonly Packages $packages,
        private readonly AssetMapperInterface $assetMapper,
    ) {
    }

    /**
     * @return array<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('sy_color_attributes', $this->colorAttributes(...)),
            new TwigFunction('sylament_styles', $this->sylamentStyles(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
        ];
    }

    /**
     * @param class-string<HasColor> $policy
     * @param string|array<int, string>|null $color
     * @return array{class: list<string>, style: list<string>}
     */
    public function colorAttributes(string $policy, string|array|null $color): array
    {
        if (blank($color)) {
            return ['class' => [], 'style' => []];
        }

        if (is_array($color)) {
            return [
                'class' => ['sy-color'],
                'style' => $this->colors->getComponentCustomStyles($policy, $color),
            ];
        }

        return [
            'class' => $this->colors->getComponentClasses($policy, $color),
            'style' => [],
        ];
    }

    /**
     * Prints Sylament's sheet or the `theme` that replaces it, the fonts sheet and the palette, in that order; a `nonce`
     * lands on the `<style>`, and `attributes` on every element printed.
     *
     * @param array<string, string|bool|null> $attributes
     */
    public function sylamentStyles(Environment $twig, ?string $nonce = null, ?string $theme = null, array $attributes = []): Markup
    {
        return new Markup($twig->render('@SylamentSupport/partials/Styles/index.html.twig', [
            'stylesheet' => $this->getAssetUrl($theme ?? '@sylament/support/styles/index.css'),
            'fontsStylesheet' => $this->getAssetUrl('@sylament/support/styles/fonts.css'),
            'palette' => $this->getPaletteCss(),
            'nonce' => $nonce,
            'attributes' => $attributes,
        ]), $twig->getCharset());
    }

    /**
     * `Packages` prints a path AssetMapper does not know unchanged, a link that renders the page unstyled with no error;
     * `getPublicPath()` reads the compiled manifest first, so a production page builds no asset to check one.
     */
    private function getAssetUrl(string $path): string
    {
        if ($this->assetMapper->getPublicPath($path) === null) {
            throw new LogicException(sprintf('The stylesheet "%s" is no asset AssetMapper knows: `debug:asset-map` lists the logical paths it serves. A theme passed to `sylament_styles(theme:)` or `Panel::theme()` must be one of them, and Sylament\'s own `@sylament/support/styles/` sheets are missing when the package\'s `assets/dist` was not built or not mapped.', $path));
        }

        return $this->packages->getUrl($path);
    }

    /**
     * The shipped stylesheet already carries the six default palettes and a swap class for each,
     * so only what a consumer registered on top of them needs emitting: `:root` values for a
     * palette the defaults define differently or not at all, and a swap class for a name the
     * stylesheet has none for. Both empty means an empty `Markup`, which prints no `<style>`.
     *
     * A palette name is free-form, so it is stripped here; a shade key is not, because
     * `ColorManager::getColors()` rejects anything off the shade grid before it reaches this.
     */
    private function getPaletteCss(): Markup
    {
        $rootVariables = [];
        $swapClasses = [];

        foreach ($this->colors->getColors() as $name => $palette) {
            if ((ColorManager::DEFAULT_COLORS[$name] ?? null) === $palette) {
                continue;
            }

            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);

            foreach ($palette as $shade => $color) {
                $rootVariables[] = "    --sy-{$safeName}-{$shade}: " . $this->colors->sanitizeCssColor($color) . ';';
            }

            if (array_key_exists($name, ColorManager::DEFAULT_COLORS)) {
                continue;
            }

            $swapClasses[] = ".sy-color-{$safeName} {\n" . implode("\n", array_map(
                fn (int $shade): string => "    --sy-color-{$shade}: var(--sy-{$safeName}-{$shade});",
                array_keys($palette),
            )) . "\n}";
        }

        $blocks = [];

        if ($rootVariables !== []) {
            $blocks[] = ":root {\n" . implode("\n", $rootVariables) . "\n}";
        }

        return new Markup(implode("\n\n", [...$blocks, ...$swapClasses]), 'UTF-8');
    }
}
