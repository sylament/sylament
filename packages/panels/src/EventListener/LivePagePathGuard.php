<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Sylament\Panels\PanelRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\RouterInterface;

/**
 * Answers 404 to a live request on the live route whose props carry no page stamp, one naming another page than the
 * path the request came under, or another panel than the one whose route answers that path on the request's host. It
 * runs after the firewall and before UX reads the props, so props a page handed out run only under that page's path,
 * where its own panel serves it, and the `access_control` rules that path draws there.
 *
 * @internal
 */
class LivePagePathGuard
{
    /**
     * The id of the panel the live request's raw props name, or null, which a listener after the guard reads. Nothing
     * has verified it yet: a forged one fails UX's checksum before anything runs.
     */
    public const string PROPS_PANEL_ATTRIBUTE = '_sylament_props_panel';

    /**
     * The key UX keeps a component's attributes under in its dehydrated props.
     */
    private const string ATTRIBUTES_KEY = '@attributes';

    public function __construct(
        private readonly RouterInterface $router,
        private readonly PanelRegistry $panels,
    ) {}

    /**
     * Checks the main request alone: a sub-request on the live route is UX's batch running one action of a main
     * request this already checked, and carries none of its attributes.
     */
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (! $event->isMainRequest() || ($request->attributes->get('_canonical_route') ?? $request->attributes->get('_route')) !== SylamentPanelsBundle::LIVE_ROUTE) {
            return;
        }

        $pagePath = $request->attributes->get(LivePagePathListener::PAGE_PATH_ATTRIBUTE);
        $props = $this->readProps($request);
        $attributes = is_array($props[self::ATTRIBUTES_KEY] ?? null) ? $props[self::ATTRIBUTES_KEY] : [];

        // Security: a string compare of the stamp with the path the firewall matched, since the props are unverified
        // here; UX verifies their checksum, which covers the stamp and the panel, before it sets any of them.
        if (! is_string($pagePath) || ($attributes[RestoreLiveComponentPanelListener::PAGE_ATTRIBUTE] ?? null) !== $pagePath) {
            throw new NotFoundHttpException(sprintf('The live request under "%s" carries no props stamped on that page.', rawurldecode($request->getPathInfo())));
        }

        $propsPanelId = $attributes[RestoreLiveComponentPanelListener::ATTRIBUTE] ?? $props['panelId'] ?? null;

        if (! is_string($propsPanelId)) {
            return;
        }

        $request->attributes->set(self::PROPS_PANEL_ATTRIBUTE, $propsPanelId);
        $panelId = self::matchPage($this->router, $pagePath)['_sylament_panel'] ?? null;

        // Security: the rules this path draws on this host are written for the panel that answers it here, and may open
        // what the props' own panel gates.
        if (is_string($panelId) && $panelId !== $propsPanelId) {
            throw new NotFoundHttpException(sprintf('Panel "%s" answers "%s" on host "%s", and the live request under it carries the props of another panel.', $panelId, $pagePath, $request->getHost()));
        }

        $domains = isset($attributes[RestoreLiveComponentPanelListener::ATTRIBUTE]) ? $this->panels->get($propsPanelId)?->getDomains() ?? [] : [];

        // Security: a stamped component's panel is restored, and refused on a host it is not served on, only once UX
        // has run the component's update hooks; one with a `panelId` prop is refused while that prop hydrates.
        if ($domains !== [] && ! in_array($request->getHost(), array_map(mb_strtolower(...), $domains), true)) {
            throw new NotFoundHttpException(sprintf('Panel "%s" is not served on host "%s".', $propsPanelId, $request->getHost()));
        }
    }

    /**
     * The attributes of the route that answers a page load at the path on the router context's host, or none.
     *
     * @param string $path the page's path as `LivePagePathListener` records it, decoded
     *
     * @return array<array-key, mixed>
     */
    public static function matchPage(RouterInterface $router, string $path): array
    {
        $context = $router->getContext();
        $get = clone $context;
        $get->setMethod('GET');

        $router->setContext($get);

        try {
            // The router decodes the path, so a "%" the page's path holds is encoded again.
            return $router->match(str_replace('%', '%25', $path));
        } catch (RoutingException) {
            return [];
        } finally {
            $router->setContext($context);
        }
    }

    /**
     * Reads the same raw props UX hydrates: the `props` query parameter when the request has one, else the `props` of
     * the `data` body field; any other shape reads as none.
     *
     * @return array<mixed>
     */
    private function readProps(Request $request): array
    {
        $props = $request->query->has('props')
            ? $this->decode($request->query->all()['props'])
            : $this->decode($request->request->all()['data'] ?? null)['props'] ?? null;

        return is_array($props) ? $props : [];
    }

    /**
     * @return array<mixed>
     */
    private function decode(mixed $json): array
    {
        // Security: decoded as UX decodes the body, so a panel id posted as a number too big for an integer reads as the
        // string UX hydrates.
        $decoded = is_string($json) ? json_decode($json, true, flags: JSON_BIGINT_AS_STRING) : null;

        return is_array($decoded) ? $decoded : [];
    }
}
