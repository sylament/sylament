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

        foreach ($this->getJudgedRoutes($context) as [$panel, $route]) {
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

            // A home that only redirects draws nothing a live request could replay, so it matters only as the guard of the search and the user menu.
            if (! is_string($route->getDefault('_sylament_page')) && ($page->isOpenToGuests() !== false || $live->isOpenToGuests() !== true)) {
                continue;
            }

            $home = $page->isSecured ? null : $this->getHomeAccess($context, $panel, $route);

            if ($home?->isSecured === true) {
                yield new Finding(
                    // A page that no rule would guard loses only the signed-in user there.
                    $home->hasGuardingRule() || $page->hasGuardingRule() ? Severity::Error : Severity::Warning,
                    sprintf('A page of panel "%s" falls under another firewall than the panel\'s home: %s answers GET %s, so no access_control rule applies to the page, and a user signed in to the panel is a guest there.', $panel->getId(), $page->describeFirewall(), $host . $pagePath),
                    $this->describeRepair($page, $home, $pagePath) . " A page that is public on purpose takes a PUBLIC_ACCESS rule under the panel's firewall instead.",
                );

                continue;
            }

            if ($page->equals($live) || (! $page->isSecured && ! $live->isSecured)) {
                continue;
            }

            if (! $page->sharesFirewall($live)) {
                yield new Finding(
                    $page->hasGuardingRule() || $live->hasGuardingRule() ? Severity::Error : Severity::Warning,
                    sprintf('The live requests of a page of panel "%s" fall under another firewall than the page: GET %s falls under %s and asks for %s, POST %s under %s and asks for %s, so neither the page\'s firewall nor its rule holds for its live requests.', $panel->getId(), $host . $pagePath, $page->describeFirewall(), $page->describe(), $host . $livePath, $live->describeFirewall(), $live->describe()),
                    $page->isSecured ? $this->describeRepair($live, $page, $pagePath) : $this->describeRepair($page, $live, $pagePath),
                );

                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf('A rule of panel "%s" holds for its page but not for the page\'s live requests: GET %s asks for %s, POST %s asks for %s, so a client who replays a page\'s props reaches the live component under the other rule.', $panel->getId(), $host . $pagePath, $page->describe(), $host . $livePath, $live->describe()),
                $page->isPublic() ? $this->describePublicRepair($context->getPrefixPattern($route)) : sprintf('Write the rule as a prefix of the page\'s path (%s, with no $ and no route, attributes or methods key), which its live requests under %s/%s/ share.', $context->getPrefixPattern($route), mb_rtrim($pagePath, '/'), PanelRouteLoader::LIVE_SEGMENT),
            );
        }
    }

    /**
     * Each page route with its panel, and the home of a panel that has no page there, under which the panel's search and
     * user menu post.
     *
     * @return iterable<array{Panel, Route}>
     */
    private function getJudgedRoutes(PanelCheckContext $context): iterable
    {
        $panels = $context->getPanels();

        foreach ($context->getRoutes() as $route) {
            $panelId = $route->getDefault('_sylament_panel');
            $panel = is_string($panelId) ? ($panels[$panelId] ?? null) : null;
            $methods = $route->getMethods();

            if ($panel instanceof Panel && is_string($route->getDefault('_sylament_page')) && ($methods === [] || in_array('GET', $methods, true))) {
                yield [$panel, $route];
            }
        }

        foreach ($panels as $panel) {
            foreach ($context->getPanelHomeRoutes($panel) as $route) {
                if (! is_string($route->getDefault('_sylament_page'))) {
                    yield [$panel, $route];
                }
            }
        }
    }

    /**
     * What the firewall and the rules make of the panel's home on the route's own host and locale, which a home that no
     * firewall secures leaves to {@see PanelAccessRuleCheck}, reported once and not for each of its pages.
     */
    private function getHomeAccess(PanelCheckContext $context, Panel $panel, Route $route): ?RequestAccess
    {
        $homes = array_filter($context->getPanelHomeRoutes($panel), static fn(Route $home): bool => $home->getHost() === $route->getHost());
        $home = array_find($homes, static fn(Route $home): bool => $home->getDefault('_locale') === $route->getDefault('_locale')) ?? array_first($homes);
        $url = $home instanceof Route ? $context->getProbeUrl($home) : null;

        return $url === null ? null : $context->getRequestAccess('GET', $url['path'], $url['host']);
    }

    /**
     * The rule that opens a page with its live requests and no page below it, which a prefix would open too.
     */
    private function describePublicRepair(string $pattern): string
    {
        return sprintf('Write the rule as { path: %s, roles: PUBLIC_ACCESS }, which opens the page and its live requests and no page below it.', str_ends_with($pattern, '/') ? $pattern . '(?:_live/|$)' : $pattern . '(?:/_live/|$)');
    }

    /**
     * How one firewall comes to answer both URLs: the pattern of the one that strays gives the path up, or, where none
     * answers it, the pattern of the one that holds takes it in.
     */
    private function describeRepair(RequestAccess $strayed, RequestAccess $held, string $pagePath): string
    {
        $path = 'change the page\'s path, with $slug on the page or its resource or with path() on the panel';

        if (str_starts_with($pagePath, '/assets/') || $pagePath === '/assets') {
            return ucfirst($path) . ": AssetMapper serves every path under /assets/ in development, so narrowing a firewall's pattern is not enough there.";
        }

        return sprintf(
            'In config/packages/security.yaml, let one firewall cover %s and everything under it: %s; or %s.',
            $pagePath,
            match (true) {
                $strayed->firewall === null => sprintf('widen the pattern of the firewall "%s"', $held->firewall),
                $strayed->isSecured => sprintf('narrow the pattern of the firewall "%s", or widen that of "%s" when it is listed first', $strayed->firewall, $held->firewall),
                default => sprintf('narrow the pattern of the firewall "%s"', $strayed->firewall),
            },
            $path,
        );
    }
}
