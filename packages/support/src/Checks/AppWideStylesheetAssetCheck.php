<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Sylament\Support\Twig\Extension\ColorExtension;

/**
 * @internal
 */
readonly class AppWideStylesheetAssetCheck implements Check
{
    public function __construct(
        private ColorExtension $colorExtension,
    ) {}

    public function getSubject(): string
    {
        return 'sylament.stylesheets';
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
    }
}
