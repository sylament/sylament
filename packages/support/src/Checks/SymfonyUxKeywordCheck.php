<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

/**
 * @internal
 */
class SymfonyUxKeywordCheck implements Check
{
    public function getSubject(): string
    {
        return 'symfony-ux';
    }

    public function check(CheckContext $context): iterable
    {
        foreach ($context->getPackages() as $package) {
            if (((! $package->isSylament()) && (! $package->isPlugin())) || in_array('symfony-ux', $package->keywords, true)) {
                continue;
            }

            $symfony = $context->getSymfonySection($package);

            if (($symfony === null) || (($symfony['controllers'] === []) && ($symfony['importmap'] === []))) {
                continue;
            }

            yield new Finding(
                Severity::Warning,
                sprintf('%s declares controllers or importmap entries in its assets/package.json, but its composer.json lacks the "symfony-ux" keyword, so Flex syncs none of them and removes a controller you add by hand on the next composer update.', $package->name),
                sprintf('Ask the author of %s to add "keywords": ["symfony-ux"] to its composer.json.', $package->name),
            );
        }
    }
}
