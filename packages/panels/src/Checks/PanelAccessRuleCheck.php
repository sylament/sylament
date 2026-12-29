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
class PanelAccessRuleCheck implements Check
{
    public function getSubject(): string
    {
        return 'panel access rules';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        foreach ($context->getPanels() as $id => $panel) {
            if (! $context->hasSecurity()) {
                if (! $panel->hasLogin()) {
                    yield new Finding(
                        Severity::Warning,
                        sprintf('Panel "%s" is open to everyone: SecurityBundle is not registered, so no access_control rule can cover it, and anyone who reaches the application opens the panel without signing in.', $id),
                        sprintf('%s, then gate the panel with an access_control rule in config/packages/security.yaml. Leave the warning only for a panel that is public on purpose.', isset($context->getPackages()['symfony/security-bundle'])
                            ? 'Register ' . SecurityBundle::class . ' in config/bundles.php'
                            : 'Run composer require symfony/security-bundle, whose recipe registers the bundle'),
                    );
                }

                continue;
            }

            foreach ($context->getPanelHomeRoutes($panel) as $route) {
                $urls = $context->getProbeUrls($route);

                if ($urls === []) {
                    yield new Finding(
                        Severity::Warning,
                        sprintf('Whether panel "%s" is open to everyone could not be judged: no sample value meets the requirements of its home route, %s.', $id, $route->getHost() . $route->getPath()),
                        sprintf('Make sure that an access_control rule in config/packages/security.yaml covers it, such as { path: %s, roles: ROLE_USER }.', $context->getPrefixPattern($route)),
                    );

                    continue;
                }

                $url = array_find($urls, static fn(array $url): bool => $context->getRequestAccess('GET', $url['path'], $url['host'])?->isRuled() === false);
                $access = $url === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);

                if ($url === null || ! $access instanceof RequestAccess) {
                    continue;
                }

                $home = $url['host'] . $url['path'];
                $pattern = $context->getPrefixPattern($route);
                $advice = 'listed after every narrower rule, such as the one for its login page; a rule on host or ips leaves it open on every other host or to every other address, so add one without either key; #[IsGranted] guards no page of a panel. Leave the warning only for a panel that is public on purpose';

                yield $access->isSecured
                    ? new Finding(
                        Severity::Warning,
                        sprintf('Panel "%s" is open to everyone: no access_control rule covers its home URL, %s, so anyone who reaches the application opens the panel without signing in.', $id, $home),
                        sprintf('Gate the panel in config/packages/security.yaml with { path: %s, roles: ROLE_USER }, %s, or end it with { path: %s, roles: PUBLIC_ACCESS } listed after every narrower rule.', $pattern, $advice, str_ends_with($pattern, '/') ? $pattern : $pattern . '(?:/|$)'),
                    )
                    : new Finding(
                        Severity::Warning,
                        sprintf('Panel "%s" is open to everyone: %s covers its home URL, %s, so no access_control rule applies there, and anyone who reaches the application opens the panel without signing in.', $id, $access->describeFirewall(), $home),
                        sprintf('Cover the URL with a firewall of config/packages/security.yaml that does not set security: false, then gate the panel with { path: %s, roles: ROLE_USER }, %s.', $pattern, $advice),
                    );
            }
        }
    }
}
