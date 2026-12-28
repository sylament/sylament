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
class AccountLimiterLockCheck implements Check
{
    public function getSubject(): string
    {
        return 'account page limits';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        foreach ($context->getPanels() as $id => $panel) {
            $usesAccountPages = $panel->hasRegistration() || $panel->hasPasswordReset() || $panel->hasEmailVerification() || $panel->hasEmailChangeVerification() || $panel->hasProfile();

            if (! $usesAccountPages || $context->hasLockFactory()) {
                continue;
            }

            yield new Finding(
                Severity::Warning,
                sprintf('Panel "%s" limits the attempts on its account pages, but the application has no lock.factory, so requests that arrive together can pass a limit together.', $id),
                isset($context->getPackages()['symfony/lock'])
                    ? 'Configure symfony/lock, which registers the lock.factory service the rate limiter locks through.'
                    : 'composer require symfony/lock: its recipe configures the lock.factory service the rate limiter locks through.',
            );
        }
    }
}
