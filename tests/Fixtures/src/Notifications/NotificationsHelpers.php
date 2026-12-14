<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Notifications;

use LogicException;
use Sylament\Actions\Testing\Testable;
use Sylament\Notifications\Delivery\SessionNotifications;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpFoundation\Session\SessionFactoryInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\HttpKernelInterface;

trait NotificationsHelpers
{
    /**
     * Starts a request that carries the session, as a page's request does, so a test can
     * send a toast and render the stack in-process.
     */
    protected function startSessionRequest(?SessionInterface $session = null): SessionInterface
    {
        $session ??= $this->createSessionFromFactory();
        $requestStack = static::getContainer()->get('request_stack');

        if (!$requestStack instanceof RequestStack) {
            throw new LogicException("The kernel's [request_stack] service is not a request stack.");
        }

        $request = new Request();
        $request->setSession($session);

        $requestStack->push($request);

        return $session;
    }

    /**
     * Starts a request that has no session at all, as a console command or a stateless
     * firewall's request has none.
     */
    protected function startSessionlessRequest(): Request
    {
        $request = new Request();

        $this->requestStack()->push($request);

        return $request;
    }

    /**
     * Starts a request the way the kernel gives it its session: the session listener
     * installs a lazy factory, so the session is not built until something asks for it,
     * and a cookie holding `$previousSessionId` makes it a visitor's returning request.
     */
    protected function startLazySessionRequest(?string $previousSessionId = null, bool $stateless = false): Request
    {
        $listener = static::getContainer()->get('session_listener');

        if (!$listener instanceof AbstractSessionListener || static::$kernel === null) {
            throw new LogicException("The kernel's [session_listener] service is not a session listener.");
        }

        $request = Request::create('/');

        if ($previousSessionId !== null) {
            $request->cookies->set('MOCKSESSID', $previousSessionId);
        }

        if ($stateless) {
            $request->attributes->set('_stateless', true);
        }

        $listener->onKernelRequest(new RequestEvent(static::$kernel, $request, HttpKernelInterface::MAIN_REQUEST));
        $this->requestStack()->push($request);

        return $request;
    }

    protected function endRequest(): void
    {
        $this->requestStack()->pop();
    }

    /**
     * A session from the container's session factory, which is how a request gets one.
     */
    protected function createSessionFromFactory(string $id = ''): SessionInterface
    {
        $factory = static::getContainer()->get('session.factory');

        if (!$factory instanceof SessionFactoryInterface) {
            throw new LogicException("The kernel's [session.factory] service is not a session factory.");
        }

        $session = $factory->createSession();

        if ($id !== '') {
            $session->setId($id);
        }

        return $session;
    }

    /**
     * The bag that holds the notifications a session carries to the next page.
     */
    protected function notificationsBag(SessionInterface $session): FlashBagInterface
    {
        $bag = $session->getBag(SessionNotifications::BAG_NAME);

        if (!$bag instanceof FlashBagInterface) {
            throw new LogicException('The notifications bag is not a flash bag.');
        }

        return $bag;
    }

    private function requestStack(): RequestStack
    {
        $requestStack = static::getContainer()->get('request_stack');

        if (!$requestStack instanceof RequestStack) {
            throw new LogicException("The kernel's [request_stack] service is not a request stack.");
        }

        return $requestStack;
    }

    /**
     * The toasts the tester's last response hands the stack, read from the
     * `sy:notification` browser events UX writes onto the host's root.
     */
    protected function deliveredToasts(Testable $tester): Crawler
    {
        $root = $tester->render()->crawler()->filter('[data-live-events-to-dispatch-value]');

        if ($root->count() === 0) {
            return new Crawler();
        }

        $events = json_decode((string) $root->attr('data-live-events-to-dispatch-value'), true, flags: JSON_THROW_ON_ERROR);

        if (!is_array($events)) {
            throw new LogicException('The browser events to dispatch are not a list.');
        }

        $html = '';

        foreach ($events as $event) {
            if (!is_array($event) || ($event['event'] ?? null) !== 'sy:notification') {
                continue;
            }

            $payload = $event['payload'] ?? null;

            if (!is_array($payload) || !is_string($payload['html'] ?? null)) {
                throw new LogicException('A [sy:notification] event carries no toast markup.');
            }

            $html .= $payload['html'];
        }

        return new Crawler($html);
    }
}
