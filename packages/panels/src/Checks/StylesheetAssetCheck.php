<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Support\Twig\Extension\ColorExtension;

/**
 * @internal
 */
readonly class StylesheetAssetCheck implements Check
{
    public function __construct(
        private ColorExtension $colorExtension,
    ) {}

    public function getSubject(): string
    {
        return 'assets()';
    }

    public function check(CheckContext $context): iterable
    {
        foreach ($this->colorExtension->getAppWideStylesheets() as $stylesheet) {
            $path = $stylesheet->getPath();
            $subject = sprintf('Stylesheet "%s" of package "%s" in sylament.stylesheets', $stylesheet->getId(), $stylesheet->getPackage() ?? 'app');

            if ($path === null) {
                yield new Finding(Severity::Error, "{$subject} has no path, so every page that links Sylament's styles fails to render.", "Give it a path in config/packages/sylament.yaml, or set it to false to drop a plugin's sheet.");

                continue;
            }

            if (! $stylesheet->isRemote() && ! $context->hasAsset($path)) {
                yield new Finding(Severity::Error, sprintf("%s names %s, which no asset path holds, so every page that links Sylament's styles fails to render.", $subject, $path), 'Name a path that bin/console debug:asset-map lists, or a remote URL, under sylament.stylesheets.');
            }
        }

        foreach (PanelCheckContext::of($context)->getPanels() as $id => $panel) {
            foreach ($panel->getAssets() as $stylesheet) {
                $path = $stylesheet->getPath();
                $subject = sprintf('Panel "%s" registers the stylesheet "%s" of package "%s"', $id, $stylesheet->getId(), $stylesheet->getPackage() ?? 'app');

                if ($path === null) {
                    yield new Finding(Severity::Error, "{$subject}, which has no path, so its pages fail to render.", sprintf("Wrap the sheet's AssetMapper path as Css::make('%s', '<path>').", $stylesheet->getId()));

                    continue;
                }

                if ($stylesheet->isRemote() || $context->hasAsset($path)) {
                    continue;
                }

                yield new Finding(Severity::Error, sprintf('%s, which names %s, which no asset path holds, so its pages fail to render.', $subject, $path), 'Name a path that bin/console debug:asset-map lists, or a remote URL, in assets().');
            }
        }
    }
}
