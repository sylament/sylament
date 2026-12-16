<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

/**
 * @internal
 */
class StimulusSetupCheck implements Check
{
    public function getSubject(): string
    {
        return 'assets/stimulus_bootstrap.js';
    }

    public function check(CheckContext $context): iterable
    {
        $missing = [];

        if (! is_file($context->projectDirectory . '/assets/stimulus_bootstrap.js')) {
            $missing[] = 'assets/stimulus_bootstrap.js is missing.';
        }

        if (! $context->getImportMapEntries()->has('@symfony/stimulus-bundle')) {
            $missing[] = 'The @symfony/stimulus-bundle entry of importmap.php is missing.';
        }

        if ($missing === []) {
            return;
        }

        yield new Finding(
            Severity::Error,
            implode(' ', $missing),
            "Install StimulusBundle's recipe, which creates the bootstrap file and the entry, then run this command again: without them, Sylament's components render with no controller running. `composer recipes:install symfony/stimulus-bundle --force` rewrites every file the recipe owns, assets/controllers.json included, so review `git diff` afterwards and restore your own changes. Without Flex, create what the message names by hand: assets/stimulus_bootstrap.js holding `import { startStimulusApp } from '@symfony/stimulus-bundle';` and `startStimulusApp();`, and the importmap.php entry `'@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js']`.",
        );
    }
}
