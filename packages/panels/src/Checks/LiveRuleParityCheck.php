<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;

/**
 * @internal
 */
class LiveRuleParityCheck implements Check
{
    public function getSubject(): string
    {
        return 'live requests of pages';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);

        if (! $context->hasSecurity()) {
            return;
        }

        foreach ($context->getRoutes() as $route) {
            $panel = $route->getDefault('_sylament_panel');
            $methods = $route->getMethods();

            if (! is_string($panel) || ! is_string($route->getDefault('_sylament_page')) || ($methods !== [] && ! in_array('GET', $methods, true))) {
                continue;
            }

            $pagePath = $context->getSamplePath($route);
            $host = $route->getHost() === '' || str_contains($route->getHost(), '{') ? null : $route->getHost();

            if ($pagePath === null) {
                continue;
            }

            $livePath = mb_rtrim($pagePath, '/') . '/' . PanelRouteLoader::LIVE_SEGMENT . '/component/get';
            $page = $context->getRequestAccess('GET', $pagePath, $host);
            $live = $context->getRequestAccess('POST', $livePath, $host);

            if (! $page instanceof RequestAccess || ! $live instanceof RequestAccess || $page->equals($live)) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('A rule of panel "%s" holds for its page but not for the page\'s live requests: GET %s asks for %s, POST %s asks for %s, so a client who replays a page\'s props reaches the live component under the other rule.', $panel, $pagePath, $page->describe(), $livePath, $live->describe()),
                sprintf('Write the rule as a prefix of the page\'s path (^%s, with no $ and no route, attributes or methods key), which its live requests under %s/%s/ share.', str_replace('\-', '-', preg_quote($pagePath, '#')), mb_rtrim($pagePath, '/'), PanelRouteLoader::LIVE_SEGMENT),
            );
        }
    }
}
