<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\FinishRequestEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\RouterInterface;

/**
 * Puts the live prefix of the page a request renders on the router context, as `LocaleListener` puts `_locale` there,
 * so every URL generated for a component on the live route is that page's path followed by the segment, under any
 * prefix the application imports the panel routes with; and records that page's path on the request, which the stamp
 * signs into the component's props and the guard compares a live request's props with.
 *
 * @internal
 */
class LivePagePathListener
{
    /**
     * The path of the page a request renders, as its live URL carries it before the segment: decoded, without a
     * trailing slash, and `/` for the site root.
     */
    public const string PAGE_PATH_ATTRIBUTE = '_sylament_page_path';

    public function __construct(
        private readonly RouterInterface $router,
        private readonly RequestStack $requests,
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ($event->isMainRequest()) {
            $this->setPrefix(null);
        }

        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');
        $page = match (true) {
            $route === SylamentPanelsBundle::LIVE_ROUTE => $this->readLiveRequest($request),
            $route !== null && $request->attributes->has('_sylament_panel') => $this->readPagePath($request->getPathInfo()),
            default => null,
        };

        if ($page === null) {
            return;
        }

        [$pagePath, $prefix] = $page;

        $request->attributes->set(self::PAGE_PATH_ATTRIBUTE, $pagePath);
        $request->attributes->set(PanelRouteLoader::LIVE_PREFIX, $prefix);
        $this->setPrefix($prefix);
    }

    public function onKernelFinishRequest(FinishRequestEvent $event): void
    {
        $parent = $this->requests->getParentRequest();
        $prefix = $parent?->attributes->get(PanelRouteLoader::LIVE_PREFIX) ?? $this->requests->getMainRequest()?->attributes->get(PanelRouteLoader::LIVE_PREFIX);

        $this->setPrefix($parent instanceof Request && is_string($prefix) ? $prefix : null);
    }

    /**
     * A live request on the live route: its prefix is the route variable, and its page's path is its own path up to
     * the segment. A sub-request of UX's batch names the component by its service id, matches neither tail and keeps
     * its main request's.
     *
     * @return array{string, string}|null the page's path and its live prefix
     */
    private function readLiveRequest(Request $request): ?array
    {
        $prefix = $request->attributes->get(PanelRouteLoader::LIVE_PREFIX);
        $component = $request->attributes->get('_live_component');
        $action = $request->attributes->get('_live_action');

        if (! is_string($prefix) || ! is_string($component) || ! is_string($action)) {
            return null;
        }

        $path = rawurldecode($request->getPathInfo());
        $tail = '/' . $component;

        if (! str_ends_with($path, '/' . $prefix . $tail)) {
            $tail .= '/' . $action;
        }

        if (! str_ends_with($path, '/' . $prefix . $tail)) {
            return null;
        }

        return [$this->normalizePagePath(mb_substr($path, 0, - mb_strlen('/' . PanelRouteLoader::LIVE_SEGMENT . $tail))), $prefix];
    }

    /**
     * The page a request for the path renders, as a request a panel's route serves records it: its prefix is the one
     * the router matches for a live request under the path, so the import prefix, which the route variable leaves out,
     * is never written twice.
     *
     * @param string $path a request's path info, as it arrives: below the base URL, and encoded
     *
     * @return array{string, string}|null the page's path and its live prefix, or null where no panel's live route
     *     admits a live request under the path
     */
    public function readPagePath(string $path): ?array
    {
        if (str_ends_with($path, '/')) {
            $path = mb_substr($path, 0, -1);
        }

        $prefix = $this->matchLivePrefix($path . '/' . PanelRouteLoader::LIVE_SEGMENT . '/_');

        return $prefix === null ? null : [$this->normalizePagePath(rawurldecode($path)), $prefix];
    }

    /**
     * Matches the path as the live `POST` under it, since the router may answer a `GET` with another route.
     */
    private function matchLivePrefix(string $path): ?string
    {
        $context = $this->router->getContext();
        $post = clone $context;
        $post->setMethod('POST');

        $this->router->setContext($post);

        try {
            $match = $this->router->match($path);
        } catch (RoutingException) {
            return null;
        } finally {
            $this->router->setContext($context);
        }

        $prefix = $match[PanelRouteLoader::LIVE_PREFIX] ?? null;

        return ($match['_canonical_route'] ?? $match['_route'] ?? null) === SylamentPanelsBundle::LIVE_ROUTE && is_string($prefix) ? $prefix : null;
    }

    private function normalizePagePath(string $path): string
    {
        return $path === '' ? '/' : $path;
    }

    /**
     * Removes the parameter rather than nulling it, so generating the live route outside a page fails as a missing
     * parameter.
     */
    private function setPrefix(?string $prefix): void
    {
        $context = $this->router->getContext();

        if ($prefix !== null) {
            $context->setParameter(PanelRouteLoader::LIVE_PREFIX, $prefix);

            return;
        }

        $context->setParameters(array_diff_key($context->getParameters(), [PanelRouteLoader::LIVE_PREFIX => true]));
    }
}
