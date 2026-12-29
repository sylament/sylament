<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\Panel;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Component\Routing\Route;

/**
 * @internal
 */
class LiveRuleParityCheck implements Check
{
    public function getSubject(): string
    {
        return 'pages and their live requests';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity()) {
            return;
        }

        $hasSecuredHome = [];

        foreach ($context->getRoutes() as $route) {
            $panel = $route->getDefault('_sylament_panel');
            $methods = $route->getMethods();

            if (! is_string($panel) || ! is_string($route->getDefault('_sylament_page')) || ($methods !== [] && ! in_array('GET', $methods, true))) {
                continue;
            }

            $url = $context->getProbeUrl($route);

            if ($url === null) {
                continue;
            }

            ['path' => $pagePath, 'host' => $host] = $url;

            $livePath = mb_rtrim($pagePath, '/') . '/' . PanelRouteLoader::LIVE_SEGMENT . '/component/get';
            $page = $context->getRequestAccess('GET', $pagePath, $host);
            $live = $context->getRequestAccess('POST', $livePath, $host);

            if (! $page instanceof RequestAccess || ! $live instanceof RequestAccess) {
                continue;
            }

            if (! $page->isSecured && ($hasSecuredHome[$panel] ??= $this->hasSecuredHome($context, $panel))) {
                yield new Finding(
                    Severity::Error,
                    sprintf('A page of panel "%s" falls under another firewall than the panel\'s home: %s answers GET %s, so no access_control rule applies to the page, and a user signed in to the panel is a guest there.', $panel, $page->describeFirewall(), $pagePath),
                    sprintf('In config/packages/security.yaml, %s; or change the page\'s path, with $slug on the page or its resource or with path() on the panel. A page that is public on purpose takes a PUBLIC_ACCESS rule under the panel\'s firewall instead.', $page->firewall === null ? sprintf("widen the pattern of the panel's firewall so that it covers %s", $pagePath) : sprintf('narrow the pattern of the firewall "%s" so that it leaves out %s', $page->firewall, $pagePath)),
                );

                continue;
            }

            if ($page->equals($live) || (! $page->isSecured && ! $live->isSecured)) {
                continue;
            }

            if ($page->firewall !== $live->firewall) {
                yield new Finding(
                    Severity::Error,
                    sprintf('The live requests of a page of panel "%s" fall under another firewall than the page: GET %s falls under %s and asks for %s, POST %s under %s and asks for %s, so what guards the page does not guard its live requests.', $panel, $pagePath, $page->describeFirewall(), $page->describe(), $livePath, $live->describeFirewall(), $live->describe()),
                    sprintf('In config/packages/security.yaml, let one firewall cover %s and everything under it: %s; or change the page\'s path, with $slug on the page or its resource or with path() on the panel.', $pagePath, match (true) {
                        $live->firewall === null => sprintf('widen the pattern of the firewall "%s"', $page->firewall),
                        $page->firewall === null => sprintf('narrow the pattern of the firewall "%s"', $live->firewall),
                        default => sprintf('narrow the pattern of the firewall "%s", or widen that of "%s" when it is listed first', $live->firewall, $page->firewall),
                    }),
                );

                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('A rule of panel "%s" holds for its page but not for the page\'s live requests: GET %s asks for %s, POST %s asks for %s, so a client who replays a page\'s props reaches the live component under the other rule.', $panel, $pagePath, $page->describe(), $livePath, $live->describe()),
                sprintf('Write the rule as a prefix of the page\'s path (%s, with no $ and no route, attributes or methods key), which its live requests under %s/%s/ share.', $this->prefixPattern($route), mb_rtrim($pagePath, '/'), PanelRouteLoader::LIVE_SEGMENT),
            );
        }
    }

    /**
     * Whether a firewall secures the panel's home. A panel whose home none secures is reported whole by
     * {@see PanelAccessRuleCheck}, and not once more for each of its pages.
     */
    private function hasSecuredHome(PanelCheckContext $context, string $panelId): bool
    {
        $panel = $context->getPanels()[$panelId] ?? null;

        return $panel instanceof Panel && array_any(
            $context->getPanelRoutes($panel, 'home'),
            static fn(Route $route): bool => ($url = $context->getProbeUrl($route)) !== null && $context->getRequestAccess('GET', $url['path'], $url['host'])?->isSecured === true,
        );
    }

    /**
     * The route's path as a rule's pattern: its static parts quoted, each placeholder any segment, so the rule covers every
     * record of a record page and not the sample the probe filled in.
     */
    private function prefixPattern(Route $route): string
    {
        $parts = preg_split('/\{\w+\}/', $route->getPath()) ?: [];

        return '^' . implode('[^/]+', array_map(static fn(string $part): string => str_replace('\\-', '-', preg_quote($part, '#')), $parts));
    }
}
