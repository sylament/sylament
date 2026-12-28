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
class LoginThrottlingCheck implements Check
{
    public function getSubject(): string
    {
        return 'login() throttling';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity()) {
            return;
        }

        foreach ($context->getPanels() as $id => $panel) {
            if (! $panel->hasLogin()) {
                continue;
            }

            foreach ($context->getPanelRoutes($panel, 'auth.login') as $route) {
                $url = $context->getProbeUrl($route);
                $access = $url === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);

                if ($url === null || $access?->firewall === null || ! $access->isSecured || in_array('login_throttling', $context->getFirewallAuthenticators($url['path'], $url['host']), true)) {
                    continue;
                }

                yield new Finding(
                    Severity::Warning,
                    sprintf('Panel "%s" has a login page, but its firewall, "%s", has no login_throttling, so a password can be guessed there as often as anyone likes.', $id, $access->firewall),
                    sprintf('Add login_throttling: ~ to the firewall "%s" in config/packages/security.yaml%s.', $access->firewall, isset($context->getPackages()['symfony/rate-limiter']) ? '' : ', after composer require symfony/rate-limiter, which it counts through'),
                );

                break;
            }
        }
    }
}
