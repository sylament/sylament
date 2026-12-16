<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Symfony\Bundle\MakerBundle\MakerBundle;

/**
 * @internal
 */
class MakerBundleCheck implements Check
{
    public function getSubject(): string
    {
        return 'symfony/maker-bundle';
    }

    public function check(CheckContext $context): iterable
    {
        // MakerBundle's recipe registers it for dev only, so a test or prod kernel, in debug or not, would report the advice as a gap.
        if (($context->getEnvironment() !== 'dev') || in_array(MakerBundle::class, $context->getBundles(), true)) {
            return;
        }

        $isInstalled = isset($context->getPackages()['symfony/maker-bundle']);

        yield new Finding(
            Severity::Note,
            $isInstalled ? 'symfony/maker-bundle is installed, but the kernel does not register MakerBundle.' : 'symfony/maker-bundle is not installed.',
            ($isInstalled ? 'Register it for dev in config/bundles.php, as ' . MakerBundle::class . "::class => ['dev' => true]" : 'composer require --dev symfony/maker-bundle')
                . ": Sylament's make: commands register only when MakerBundle is in the kernel.",
        );
    }
}
