<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use LogicException;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\UX\Turbo\TurboBundle;

/**
 * @internal
 */
class SpaTurboCheck implements Check
{
    public function getSubject(): string
    {
        return 'spa()';
    }

    public function check(CheckContext $context): iterable
    {
        $missing = null;

        foreach (PanelCheckContext::of($context)->getPanels() as $id => $panel) {
            try {
                $hasSpaMode = $panel->hasSpaMode();
            } catch (LogicException $logicException) {
                yield new Finding(Severity::Error, $logicException->getMessage(), 'composer require symfony/ux-turbo: its recipe registers the bundle, adds @hotwired/turbo to importmap.php and enables the turbo-core controller; without Flex, add the three by hand.');

                continue;
            }

            if (! $hasSpaMode) {
                continue;
            }

            $missing ??= $this->findMissingTurbo($context);

            if ($missing === []) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" enables spa(), but Turbo Drive is not wired, so every navigation reloads the page: %s.', $id, implode('; ', $missing)),
                isset($context->getPackages()['symfony/ux-turbo'])
                    ? "Register Symfony\\UX\\Turbo\\TurboBundle in config/bundles.php, add @hotwired/turbo with bin/console importmap:require @hotwired/turbo, and set the turbo-core controller's \"enabled\" to true in assets/controllers.json."
                    : 'composer require symfony/ux-turbo: its recipe registers the bundle, adds @hotwired/turbo to importmap.php and enables the turbo-core controller; without Flex, add the three by hand.',
            );
        }
    }

    /**
     * @return list<string>
     */
    private function findMissingTurbo(CheckContext $context): array
    {
        $missing = [];

        if (! isset($context->getPackages()['symfony/ux-turbo'])) {
            $missing[] = 'symfony/ux-turbo is not installed';
        }

        if (! in_array(TurboBundle::class, $context->getBundles(), true)) {
            $missing[] = 'the kernel does not register TurboBundle';
        }

        if (! $context->getImportMapEntries()->has('@hotwired/turbo')) {
            $missing[] = 'importmap.php has no @hotwired/turbo entry';
        }

        if (($context->getApplicationControllers()['@symfony/ux-turbo']['turbo-core']['enabled'] ?? false) !== true) {
            $missing[] = 'assets/controllers.json does not enable the turbo-core controller of @symfony/ux-turbo';
        }

        return $missing;
    }
}
