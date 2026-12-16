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
class ImportmapEntrypointCheck implements Check
{
    public function getSubject(): string
    {
        return 'importmap()';
    }

    public function check(CheckContext $context): iterable
    {
        $entries = $context->getImportMapEntries();

        foreach (PanelCheckContext::of($context)->getPanels() as $id => $panel) {
            foreach ($panel->getImportmapEntrypoints() as $name) {
                $fix = ($name === 'sylament')
                    ? "Run bin/console sylament:install --panels and answer with the ID of a panel you have, whose provider it skips, or add 'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true] to importmap.php."
                    : sprintf("Add '%s' => ['path' => '<its file>', 'entrypoint' => true] to importmap.php, or remove it from the panel's importmap().", $name);

                if (! $entries->has($name)) {
                    yield new Finding(Severity::Error, sprintf('Panel "%s" loads the importmap entrypoint "%s", which importmap.php lacks, so its pages fail to render.', $id, $name), $fix);

                    continue;
                }

                $entry = $entries->get($name);

                if (! $entry->isEntrypoint) {
                    yield new Finding(Severity::Error, sprintf('Panel "%s" loads "%s" as an importmap entrypoint, but importmap.php does not mark it \'entrypoint\' => true.', $id, $name), $fix);
                } elseif ((! $entry->isRemotePackage()) && (! $context->resolvesToAsset($entry))) {
                    yield new Finding(Severity::Error, sprintf('Panel "%s" loads the importmap entrypoint "%s", whose path %s no asset path holds.', $id, $name, $entry->path), $fix);
                }
            }
        }
    }
}
