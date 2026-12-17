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
class LogoutAccessCheck implements Check
{
    public function getSubject(): string
    {
        return 'login() sign-out';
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

            $judged = [];

            foreach ($context->getPanelRoutes($panel, 'home') as $route) {
                $home = $context->getProbeUrl($route);
                $logoutPath = $home === null ? null : $context->getRequestAccess('GET', $home['path'], $home['host'])?->logoutPath;

                if ($home === null || $logoutPath === null) {
                    continue;
                }

                foreach ($context->getFirewallPathUrls($logoutPath, $home['host']) as ['path' => $path, 'host' => $host]) {
                    if (isset($judged[$host . $path])) {
                        continue;
                    }

                    $judged[$host . $path] = true;
                    $access = $context->getRequestAccess('POST', $path, $host);

                    if ($access?->isOpenToSignedInUsers() !== false) {
                        continue;
                    }

                    yield new Finding(
                        Severity::Warning,
                        sprintf('The logout URL of panel "%s", POST %s, falls under a rule asking for %s, so a signed-in user that rule refuses cannot sign out: a lazy firewall judges access_control before its logout listener runs, and answers the sign-out with a 403.', $id, $path, $access->describe()),
                        sprintf('Add an access_control rule for the logout URL ahead of the rule that covers it: { path: %s, roles: IS_AUTHENTICATED }.', sprintf('^%s(?:/|$)', str_replace('\\-', '-', preg_quote($path, '#')))),
                    );
                }
            }
        }
    }
}
