<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use LogicException;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Sends a signed-in user whose email address is not verified to the panel's prompt, from a page that asks for a verified
 * address and from every live request under that page's path, after the firewall and the guard of the page's path and
 * before UX reads the props. A verified user who opens the prompt is sent on from it.
 *
 * @internal
 */
class RequireVerifiedEmailListener
{
    use TargetPathTrait;

    /**
     * The routes that name a page and stay open: those a guest signs in, registers and resets a password on, and the
     * prompt itself. The links, the logout and a panel's own routes name no page.
     */
    private const array OPEN_ROUTES = [
        'auth.login',
        'auth.register',
        'auth.password-reset.request',
        'auth.password-reset.reset',
        self::PROMPT_ROUTE,
    ];

    private const string PROMPT_ROUTE = 'auth.email-verification.prompt';

    /**
     * The components that post under their panel's home path, whatever page draws them.
     */
    private const array PANEL_COMPONENTS = ['SylamentPanels:GlobalSearch', 'SylamentPanels:SimpleUserMenu'];

    public function __construct(
        private readonly PanelRegistry $panels,
        private readonly CurrentUser $currentUser,
        private readonly RouterInterface $router,
        private readonly EmailVerificationResponse $response,
    ) {}

    /**
     * Checks the main request alone, as the guard does: a sub-request on the live route is UX's batch running one action
     * of a main request this already checked.
     *
     * @throws AccessDeniedException for a guest, whom the firewall's entry point then sends to sign in
     * @throws LogicException        for a user class that cannot say whether its address is verified
     */
    public function onKernelRequest(RequestEvent $event): void
    {
        if (! $event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->all();

        if ($this->isPrompt($route)) {
            $user = $this->currentUser->getUser();

            if ($user instanceof MustVerifyEmail && $user->hasVerifiedEmail()) {
                $event->setResponse($this->response->toResponse($request));
            }

            return;
        }

        $isLive = $this->getRouteName($route) === SylamentPanelsBundle::LIVE_ROUTE;
        $panel = $isLive ? $this->getPanelRequiringLiveRequest($request) : $this->getPanelRequiringPage($route);

        if (! $panel instanceof Panel) {
            return;
        }

        $user = $this->currentUser->getUser();

        if (! $user instanceof UserInterface) {
            throw new AccessDeniedException(sprintf('Panel "%s" opens this page only to a user whose email address is verified, and nobody is signed in.', $panel->getId()));
        }

        if (! $user instanceof MustVerifyEmail) {
            throw new LogicException(sprintf('Panel "%s" asks for a verified email address through emailVerification(), and the user class "%s" cannot say whether it has one: implement %s on it, or remove the call.', $panel->getId(), $user::class, MustVerifyEmail::class));
        }

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $firewall = $this->currentUser->getFirewallName();

        if (! $isLive && $firewall !== null && $request->hasSession()) {
            $this->saveTargetPath($request->getSession(), $firewall, $request->getUri());
        }

        $event->setResponse(new RedirectResponse($panel->route(self::PROMPT_ROUTE)));
    }

    /**
     * Whether the route answers with a panel's prompt page. A controller of the application's own decides for itself.
     *
     * @param array<array-key, mixed> $route
     */
    private function isPrompt(array $route): bool
    {
        $panel = $this->getRoutePanel($route);

        return $panel instanceof Panel && isset($route['_sylament_page']) && $this->getRouteName($route) === $panel->generateRouteName(self::PROMPT_ROUTE);
    }

    /**
     * @param array<array-key, mixed> $route the attributes the router matched for the page
     */
    private function getPanelRequiringPage(array $route): ?Panel
    {
        $panel = $this->getRoutePanel($route);
        $page = $route['_sylament_page'] ?? null;

        if (! $panel instanceof Panel || ! $panel->hasEmailVerification() || ! is_string($page) || ! is_subclass_of($page, Page::class)) {
            return null;
        }

        if (in_array($this->getRouteName($route), array_map($panel->generateRouteName(...), self::OPEN_ROUTES), true)) {
            return null;
        }

        return $page::isEmailVerificationRequired($panel) ? $panel : null;
    }

    /**
     * A live request asks the page whose path it runs under, and the search and the user menu ask the panel, since a home
     * page that opens to everyone would otherwise open them too.
     */
    private function getPanelRequiringLiveRequest(Request $request): ?Panel
    {
        $panels = $this->getPanelsAbove($request->attributes->getString(PanelRouteLoader::LIVE_PREFIX));

        if ($panels === []) {
            return null;
        }

        $route = $this->matchPage($request->attributes->getString(LivePagePathListener::PAGE_PATH_ATTRIBUTE));
        $panel = $this->getRoutePanel($route);

        if ($panel instanceof Panel && ! in_array($request->attributes->get('_live_component'), self::PANEL_COMPONENTS, true)) {
            return $this->getPanelRequiringPage($route);
        }

        // Security: a path no page answers, as on a host its panel is not served on, asks the panels it lies under.
        return array_find(
            $panel instanceof Panel ? [$panel] : $panels,
            static fn(Panel $panel): bool => $panel->hasEmailVerification() && $panel->isEmailVerificationRequired(),
        );
    }

    /**
     * The panels with `emailVerification()` that the live request's page can belong to, so one under any other panel's
     * path matches no route.
     *
     * @return array<string, Panel>
     */
    private function getPanelsAbove(string $livePrefix): array
    {
        return array_filter($this->panels->all(), static function (Panel $panel) use ($livePrefix): bool {
            $path = mb_trim($panel->getPath(), '/');

            return $panel->hasEmailVerification() && ($path === '' || str_starts_with($livePrefix, $path . '/'));
        });
    }

    /**
     * The attributes of the route that answers a page load at the path, or none.
     *
     * @param string $path the page's path as the listener records it, decoded
     *
     * @return array<array-key, mixed>
     */
    private function matchPage(string $path): array
    {
        $context = $this->router->getContext();
        $get = clone $context;
        $get->setMethod('GET');

        $this->router->setContext($get);

        try {
            // The router decodes the path, so a "%" the page's path holds is encoded again.
            return $this->router->match(str_replace('%', '%25', $path));
        } catch (RoutingException) {
            return [];
        } finally {
            $this->router->setContext($context);
        }
    }

    /**
     * @param array<array-key, mixed> $route
     */
    private function getRoutePanel(array $route): ?Panel
    {
        $id = $route['_sylament_panel'] ?? null;

        return is_string($id) ? $this->panels->get($id) : null;
    }

    /**
     * @param array<array-key, mixed> $route
     */
    private function getRouteName(array $route): mixed
    {
        return $route['_canonical_route'] ?? $route['_route'] ?? null;
    }
}
