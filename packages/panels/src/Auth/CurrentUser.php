<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use LogicException;
use Psr\Container\ContainerInterface;
use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;
use Sylament\Panels\Models\Contracts\HasAvatar;
use Sylament\Panels\Models\Contracts\HasName;
use Sylament\Panels\Panel;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;
use Twig\Markup;

use function Sylament\Support\filled;
use function Symfony\Component\String\u;

/**
 * Reads the signed-in user, its name and avatar, and the request's firewall, for the user menu and the account pages,
 * and signs a user in on that firewall. Without SecurityBundle it reads nobody and offers nothing.
 *
 * @internal
 */
class CurrentUser
{
    private ?Security $security = null;

    private ?LogoutUrlGenerator $logoutUrlGenerator = null;

    private ?AuthenticationUtils $authenticationUtils = null;

    private ?HttpUtils $httpUtils = null;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ContainerInterface $avatarProviders,
        private readonly ?RouterInterface $router = null,
    ) {}

    /**
     * Wired by the bundle only when the kernel runs SecurityBundle, so the services it takes are never autowired without it.
     */
    public function setSecurity(Security $security, LogoutUrlGenerator $logoutUrlGenerator, AuthenticationUtils $authenticationUtils, HttpUtils $httpUtils): void
    {
        $this->security = $security;
        $this->logoutUrlGenerator = $logoutUrlGenerator;
        $this->authenticationUtils = $authenticationUtils;
        $this->httpUtils = $httpUtils;
    }

    public function getUser(): ?UserInterface
    {
        return $this->security?->getUser();
    }

    public function isFullyAuthenticated(): bool
    {
        return $this->security?->isGranted('IS_AUTHENTICATED_FULLY') ?? false;
    }

    /**
     * The attribute a voter asked the user to re-authenticate for, when the firewall sent them to the login page for it.
     */
    public function getReAuthenticationAttribute(): ?string
    {
        return $this->authenticationUtils?->getReAuthenticationAttribute();
    }

    public function getName(UserInterface $user): string
    {
        if (! $user instanceof HasName) {
            return $user->getUserIdentifier();
        }

        $name = $user->getSylamentName();

        return $name instanceof Markup ? html_entity_decode(strip_tags((string) $name), ENT_QUOTES | ENT_HTML5, 'UTF-8') : $name;
    }

    public function getAvatarUrl(UserInterface $user, Panel $panel): string
    {
        $avatar = $user instanceof HasAvatar ? $user->getSylamentAvatarUrl() : null;

        if (filled($avatar)) {
            return $avatar;
        }

        $class = $panel->getDefaultAvatarProvider();
        $provider = $this->avatarProviders->has($class) ? $this->avatarProviders->get($class) : null;

        if (! $provider instanceof AvatarProvider) {
            throw new LogicException(sprintf('The default avatar provider "%s" of panel "%s" is no %s service: implement the contract, and let autoconfiguration tag the class.', $class, $panel->getId(), AvatarProvider::class));
        }

        return $provider->get($user);
    }

    /**
     * The firewall's own logout form (action, fields, CSRF field), or null when the request's firewall has no logout.
     *
     * @return array{action: string, fields: array<string, string>, csrf_field: string|null}|null
     */
    public function getLogoutForm(): ?array
    {
        $firewall = $this->getLogoutFirewallName();

        return $firewall !== null ? $this->logoutUrlGenerator?->getLogoutForm($firewall) : null;
    }

    /**
     * The firewall's own absolute logout URL, with its CSRF token in the query when the firewall's logout asks for one,
     * or null when the request's firewall has no logout.
     */
    public function getLogoutUrl(): ?string
    {
        $firewall = $this->getLogoutFirewallName();

        return $firewall !== null ? $this->logoutUrlGenerator?->getLogoutUrl($firewall) : null;
    }

    /**
     * Whether a `GET` of the firewall's logout URL, the request a link makes, reaches the firewall's logout, as its logout
     * listener decides it: not where no route takes one, nor where another route than `logout.path` names answers it.
     */
    public function isLogoutReachedByGet(): bool
    {
        $logoutUrl = $this->getLogoutUrl();
        $logoutPath = $this->getFirewallConfig()?->getLogout()['path'] ?? null;

        if ($logoutUrl === null || ! is_string($logoutPath) || ! $this->router instanceof RouterInterface || ! $this->httpUtils instanceof HttpUtils) {
            return true;
        }

        $context = $this->router->getContext();
        [$method, $host] = [$context->getMethod(), $context->getHost()];
        $logoutHost = parse_url($logoutUrl, PHP_URL_HOST);
        $path = u((string) parse_url($logoutUrl, PHP_URL_PATH))->trimPrefix($context->getBaseUrl())->ensureStart('/')->toString();
        // The listener compares a URL that holds the base URL, which a request reads off the front controller's name.
        $script = array_intersect_key($this->requestStack->getCurrentRequest()?->server->all() ?? [], ['SCRIPT_NAME' => true, 'SCRIPT_FILENAME' => true, 'PHP_SELF' => true, 'ORIG_SCRIPT_NAME' => true]);
        // The router matches a request by its context, so a `GET` is asked about there.
        $context->setMethod('GET')->setHost(is_string($logoutHost) ? $logoutHost : $host);

        try {
            return $this->router->match($path) !== [] && $this->httpUtils->checkRequestPath(Request::create($logoutUrl, server: $script), $logoutPath);
        } catch (RoutingException) {
            return false;
        } finally {
            $context->setMethod($method)->setHost($host);
        }
    }

    /**
     * The failure the last sign-in attempt left in the session, which reading clears.
     */
    public function getLastAuthenticationError(): ?AuthenticationException
    {
        return $this->authenticationUtils?->getLastAuthenticationError();
    }

    public function getLastUsername(): string
    {
        return $this->authenticationUtils?->getLastUsername() ?? '';
    }

    public function hasRememberMe(): bool
    {
        return $this->hasAuthenticator('remember_me');
    }

    public function getFirewallName(): ?string
    {
        return $this->getFirewallConfig()?->getName();
    }

    /**
     * The service id of the user provider the request's firewall names.
     */
    public function getFirewallProviderId(): ?string
    {
        return $this->getFirewallConfig()?->getProvider();
    }

    /**
     * Signs the user in on the request's firewall, through `form_login` when the firewall has it.
     *
     * @return ?Response where the authenticator sends a user who signed in
     *
     * @throws AuthenticationException when the firewall's user checker refuses the user
     * @throws LogicException          without SecurityBundle
     */
    public function signIn(UserInterface $user): ?Response
    {
        $security = $this->security
            ?? throw new LogicException('Signing a user in needs a firewall: install symfony/security-bundle and register it.');

        return $security->login($user, $this->hasAuthenticator('form_login') ? 'form_login' : null);
    }

    private function getLogoutFirewallName(): ?string
    {
        $config = $this->getFirewallConfig();

        return $config instanceof FirewallConfig && $config->getLogout() !== null ? $config->getName() : null;
    }

    private function hasAuthenticator(string $name): bool
    {
        return array_any($this->getFirewallConfig()?->getAuthenticators() ?? [], static fn(mixed $authenticator): bool => $authenticator === $name);
    }

    private function getFirewallConfig(): ?FirewallConfig
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request instanceof Request ? $this->security?->getFirewallConfig($request) : null;
    }
}
