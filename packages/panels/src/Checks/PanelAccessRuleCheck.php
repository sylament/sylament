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
class PanelAccessRuleCheck implements Check
{
    public function getSubject(): string
    {
        return 'login() panel rules';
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

            foreach ($context->getPanelRoutes($panel, 'home') as $route) {
                $url = $context->getProbeUrl($route);
                $access = $url === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);

                if ($url === null || ! $access instanceof RequestAccess || $access->isRuled()) {
                    continue;
                }

                yield new Finding(
                    Severity::Warning,
                    sprintf('Panel "%s" has a login page, but no access_control rule covers its home URL, %s, so a guest opens the panel without signing in.', $id, $url['path']),
                    sprintf('Gate the panel in config/packages/security.yaml with { path: ^%s, roles: ROLE_USER } after the rule for its login page; a rule on host or ips leaves it open on every other host or to every other address, so add one without either key; #[IsGranted] guards no page of a panel.', str_replace('\-', '-', preg_quote($url['path'], '#'))),
                );
            }
        }
    }
}
