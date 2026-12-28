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
class TrustedHostsCheck implements Check
{
    public function getSubject(): string
    {
        return 'account email links';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        foreach ($context->getPanels() as $id => $panel) {
            if (! $panel->hasPasswordReset() && ! $panel->hasEmailVerification() && ! $panel->hasEmailChangeVerification()) {
                continue;
            }

            if ($panel->getDomains() !== [] || $context->hasTrustedHosts()) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('Panel "%s" emails links built on the Host header of the request that asks for them, and answers every host: a request under a forged Host puts another server\'s address into a genuine email, and whoever opens that link hands it over, which for a password reset is the account.', $id),
                'Set framework.trusted_hosts in config/packages/framework.yaml to the hosts the application answers, or give the panel a domain().',
            );
        }
    }
}
