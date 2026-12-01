<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Sylament\Website\Output\Importmap;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Replaces AssetMapper's `importmap()` for the docs panel: the map is the head contract's, written
 * from `config/importmap.php`, because AssetMapper cannot map a specifier to a CDN URL or to a copy
 * under `/sylament/`, which the previews already load.
 */
final class ImportmapExtension extends AbstractExtension
{
    public function __construct(
        private readonly Importmap $importmap,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [new TwigFunction('importmap', $this->render(...), ['is_safe' => ['html']])];
    }

    /**
     * @param string|list<string> $entryPoint module URLs the document imports after the map
     * @param array<string, string|true> $attributes
     */
    public function render(string|array $entryPoint = [], array $attributes = []): string
    {
        $attributeString = '';

        foreach ($attributes as $name => $value) {
            $attributeString .= ' ' . htmlspecialchars($name, ENT_COMPAT | ENT_SUBSTITUTE) . ($value === true ? '' : '="' . htmlspecialchars($value, ENT_COMPAT | ENT_SUBSTITUTE) . '"');
        }

        $json = json_encode(['imports' => $this->importmap->entries()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        $html = "\n<script type=\"importmap\"{$attributeString}>\n{$json}\n</script>";

        foreach ((array) $entryPoint as $module) {
            $html .= "\n<script type=\"module\"{$attributeString}>import " . json_encode($module, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) . ';</script>';
        }

        return $html;
    }
}
