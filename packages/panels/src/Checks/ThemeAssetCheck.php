<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;

/**
 * @internal
 */
class ThemeAssetCheck implements Check
{
    public function getSubject(): string
    {
        return 'theme()';
    }

    public function check(CheckContext $context): iterable
    {
        foreach (PanelCheckContext::of($context)->getPanels() as $id => $panel) {
            $theme = $panel->getTheme();
            $path = $theme->getPath();

            if ($theme->isRemote() || (($path !== null) && ($path === $panel->getDefaultTheme()->getPath()))) {
                continue;
            }

            if ($path === null) {
                yield new Finding(Severity::Error, sprintf('Panel "%s" names the theme "%s", which has no path, so its pages fail to render.', $id, $theme->getId()), sprintf("Name the theme by its compiled file's AssetMapper path, such as ->theme('styles/%s-theme.css').", $id));

                continue;
            }

            if (! $context->hasAsset($path)) {
                yield new Finding(Severity::Error, sprintf('Panel "%s" names the theme %s, which no asset path holds, so its pages fail to render.', $id, $path), 'Compile the theme into that file with the command make:sylament-theme printed, or name in theme() a path that bin/console debug:asset-map lists.');
            }
        }
    }
}
