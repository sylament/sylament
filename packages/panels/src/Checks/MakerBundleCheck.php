<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Symfony\Bundle\MakerBundle\MakerBundle;

/**
 * @internal
 */
class MakerBundleCheck implements Check
{
    public function check(CheckContext $context): iterable
    {
        // MakerBundle's recipe registers it for dev only, so a prod run would report the advice as a gap.
        if ((! $context->isDebug()) || in_array(MakerBundle::class, $context->getBundles(), true)) {
            return;
        }

        yield new Finding(
            Severity::Note,
            isset($context->getPackages()['symfony/maker-bundle']) ? 'symfony/maker-bundle is installed, but the kernel does not register MakerBundle.' : 'symfony/maker-bundle is not installed.',
            "composer require --dev symfony/maker-bundle: Sylament's make: commands register only when MakerBundle is in the kernel.",
        );
    }
}
