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
        return 'panel access rules';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity()) {
            return;
        }

        foreach ($context->getPanels() as $id => $panel) {
            foreach ($context->getPanelRoutes($panel, 'home') as $route) {
                $url = $context->getProbeUrl($route);
                $access = $url === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);

                if ($url === null || ! $access instanceof RequestAccess || $access->isRuled()) {
                    continue;
                }

                $pattern = '^' . str_replace('\-', '-', preg_quote($url['path'], '#'));

                yield new Finding(
                    Severity::Warning,
                    sprintf(
                        'Panel "%s" is open to everyone: %s, so anyone who reaches the application opens the panel without signing in.',
                        $id,
                        $access->isSecured
                            ? sprintf('no access_control rule covers its home URL, %s', $url['path'])
                            : sprintf('%s covers its home URL, %s, so no access_control rule applies there', $access->describeFirewall(), $url['path']),
                    ),
                    sprintf(
                        '%s { path: %s, roles: ROLE_USER }, after the rule for its login page when it has one; a rule on host or ips leaves it open on every other host or to every other address, so add one without either key; #[IsGranted] guards no page of a panel. Leave the warning only for a panel that is public on purpose, or end it with { path: %2$s, roles: PUBLIC_ACCESS }.',
                        $access->isSecured
                            ? 'Gate the panel in config/packages/security.yaml with'
                            : 'Cover the URL with a firewall of config/packages/security.yaml that does not set security: false, then gate the panel with',
                        $pattern,
                    ),
                );
            }
        }
    }
}
