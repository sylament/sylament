<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Bundle\SecurityBundle\SecurityBundle;

/**
 * @internal
 */
class LoginSecurityBundleCheck implements Check
{
    public function getSubject(): string
    {
        return 'login()';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        foreach ($context->getPanels() as $id => $panel) {
            if (! $panel->hasLogin() || in_array(SecurityBundle::class, $context->getBundles(), true)) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" calls login(), which signs in through SecurityBundle, but the kernel does not register it, so the panel\'s routes fail to load.', $id),
                isset($context->getPackages()['symfony/security-bundle'])
                    ? 'Register Symfony\Bundle\SecurityBundle\SecurityBundle in config/bundles.php, or remove the login() call.'
                    : 'composer require symfony/security-bundle: its recipe registers the bundle and writes config/packages/security.yaml; or remove the login() call.',
            );
        }
    }
}
