<?php

declare(strict_types=1);

namespace Sylament\Support\Twig\Extension;

use LogicException;
use Sylament\Support\Assets\Css;
use Sylament\Support\Assets\Theme;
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
    /**
     * @param array<string, array<string, string>> $stylesheets the app-wide `sylament.stylesheets`, by package then id
     */
    public function __construct(
        private readonly ColorManager $colors,
        private readonly Packages $packages,
        private readonly AssetMapperInterface $assetMapper,
        private readonly array $stylesheets = [],
    ) {}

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
     * Prints Sylament's sheet or the `theme` that replaces it, the fonts sheet, the app-wide `sylament.stylesheets` in
     * configuration order, the `assets` handed in (a panel's) in order, and the palette; a `nonce` lands on the
     * `<style>`, and `attributes` on every element printed.
     *
     * @param array<string, string|bool|null> $attributes
     * @param list<Css> $assets
     */
    public function sylamentStyles(Environment $twig, ?string $nonce = null, string|Theme|null $theme = null, array $attributes = [], array $assets = []): Markup
    {
        if ($theme === null) {
            $theme = Css::make('sylament', Css::DEFAULT_SHEET);
        } elseif (!$theme instanceof Theme) {
            $theme = Theme::make('app', $theme);
        }

        return new Markup($twig->render('@SylamentSupport/partials/Styles/index.html.twig', [
            'stylesheet' => $this->getStylesheetUrl($theme),
            'fontsStylesheet' => $this->getAssetUrl('@sylament/support/styles/fonts.css', 'The stylesheet "@sylament/support/styles/fonts.css"'),
            'stylesheets' => array_map($this->getStylesheetUrl(...), [...$this->getAppWideStylesheets(), ...$assets]),
            'palette' => $this->getPaletteCss(),
            'nonce' => $nonce,
            'attributes' => $attributes,
        ]), $twig->getCharset());
    }

    /**
     * The `sylament.stylesheets` as `Css` assets in configuration order, which `sylament:check` reads without resolving any path.
     *
     * @return list<Css>
     */
    public function getAppWideStylesheets(): array
    {
        $stylesheets = [];

        foreach ($this->stylesheets as $package => $paths) {
            foreach ($paths as $id => $path) {
                $stylesheets[] = Css::make($id, $path)->package($package);
            }
        }

        return $stylesheets;
    }

    private function getStylesheetUrl(Css $stylesheet): string
    {
        $path = $stylesheet->getPath();

        if ($stylesheet instanceof Theme) {
            $subject = sprintf('The theme "%s"', $path ?? $stylesheet->getId());
        } else {
            $subject = sprintf('The stylesheet "%s"', $stylesheet->getId()) . ($stylesheet->getPackage() === null ? '' : sprintf(' of package "%s"', $stylesheet->getPackage()));
        }

        if ($path === null) {
            throw new LogicException("{$subject} has no path.");
        }

        if ($stylesheet->isRemote()) {
            return $path;
        }

        return $this->getAssetUrl($path, $stylesheet instanceof Theme ? $subject : sprintf('%s names "%s", which', $subject, $path));
    }

    /**
     * `Packages` prints a path AssetMapper does not know unchanged, a link that renders the page unstyled with no error;
     * `getPublicPath()` reads the compiled manifest first, so a production page builds no asset to check one.
     */
    private function getAssetUrl(string $path, string $subject): string
    {
        if ($this->assetMapper->getPublicPath($path) === null) {
            throw new LogicException(sprintf("%s is no asset AssetMapper knows: `debug:asset-map` lists the logical paths it serves. Sylament's own `@sylament/support/styles/` sheets are missing when the package's `assets/dist` was not built or not mapped.", $subject));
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
                fn(int $shade): string => "    --sy-color-{$shade}: var(--sy-{$safeName}-{$shade});",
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
