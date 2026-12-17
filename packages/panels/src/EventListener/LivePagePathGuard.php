<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Answers 404 to a live request on the live route whose props carry no page stamp, or one naming another page than the
 * path the request came under, after the firewall and before UX reads the props, so props a page handed out run only
 * under that page's path and the `access_control` rules that path draws.
 *
 * @internal
 */
class LivePagePathGuard
{
    /**
     * The key UX keeps a component's attributes under in its dehydrated props.
     */
    private const string ATTRIBUTES_KEY = '@attributes';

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
        $stamp = $this->readStamp($request);

        // Security: a string compare of the stamp with the path the firewall matched, and nothing else, since the props
        // are unverified here; UX verifies their checksum, which covers the stamp, before it sets any of them.
        if (! is_string($pagePath) || $stamp !== $pagePath) {
            throw new NotFoundHttpException(sprintf('The live request under "%s" carries no props stamped on that page.', rawurldecode($request->getPathInfo())));
        }
    }

    /**
     * Reads the stamp from the same raw props UX hydrates: the `props` query parameter when the request has one, else
     * the `props` of the `data` body field; any other shape reads as no stamp.
     */
    private function readStamp(Request $request): ?string
    {
        if ($request->query->has('props')) {
            $props = $this->decode($request->query->all()['props'] ?? null);
        } else {
            $data = $this->decode($request->request->all()['data'] ?? null);
            $props = $data['props'] ?? null;
        }

        $attributes = is_array($props) ? ($props[self::ATTRIBUTES_KEY] ?? null) : null;
        $stamp = is_array($attributes) ? ($attributes[RestoreLiveComponentPanelListener::PAGE_ATTRIBUTE] ?? null) : null;

        return is_string($stamp) ? $stamp : null;
    }

    /**
     * @return array<mixed>|null
     */
    private function decode(mixed $json): ?array
    {
        if (! is_string($json)) {
            return null;
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }
}
