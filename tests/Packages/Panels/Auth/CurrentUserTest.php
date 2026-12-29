<?php

declare(strict_types=1);

use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Fixtures\Panels\SignInDesk\CurrentUserProbe;
use Sylament\Tests\Fixtures\Panels\SignInDesk\NamedUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;
use Twig\Markup;

beforeEach(function (): void {
    $this->currentUser = $this::getContainer()->get(CurrentUserProbe::class)->currentUser;
});

it("names a user by getSylamentName(), else its identifier, reducing a Markup name to its text", function (): void {
    $currentUser = $this->currentUser;

    expect($currentUser->getName(new NamedUser('jane@example.com', 'Jane Doe')))->toBe('Jane Doe')
        ->and($currentUser->getName(new NamedUser('jane@example.com', new Markup('<b>Jane</b> &amp; Co', 'UTF-8'))))->toBe('Jane & Co')
        ->and($currentUser->getName(new User('ada')))->toBe('ada');
});

it("takes a user's own avatar URL before the default provider", function (): void {
    $currentUser = $this->currentUser;
    $panel = Panel::make();

    expect($currentUser->getAvatarUrl(new NamedUser('jane@example.com', 'Jane', '/avatars/jane.png'), $panel))->toBe('/avatars/jane.png')
        ->and($currentUser->getAvatarUrl(new NamedUser('jane@example.com', 'Jane', 'data:image/png;base64,AAAA'), $panel))->toBe('data:image/png;base64,AAAA')
        ->and($currentUser->getAvatarUrl(new NamedUser('jane@example.com', 'Jane Doe'), $panel))->toContain('https://ui-avatars.com/api/?name=J+D&')
        ->and($currentUser->getAvatarUrl(new User('ada'), $panel))->toContain('?name=A&');
});

it('refuses a default avatar provider that is no tagged service, naming the contract', function (): void {
    $panel = Panel::make()->id('avatars')->defaultAvatarProvider(stdClass::class);

    expect(fn(): string => $this->currentUser->getAvatarUrl(new User('ada'), $panel))
        ->toThrow(LogicException::class, 'The default avatar provider "stdClass" of panel "avatars" is no ' . AvatarProvider::class . ' service');
});

it("reads whether the request's firewall has remember-me, and nothing without a request", function (): void {
    $currentUser = $this->currentUser;
    $stack = $this::getContainer()->get('request_stack');

    expect($currentUser->hasRememberMe())->toBeFalse();

    $stack->push(Request::create('/signin-desk/login'));
    expect($currentUser->hasRememberMe())->toBeTrue();
    $stack->pop();

    $stack->push(Request::create('/elsewhere'));
    expect($currentUser->hasRememberMe())->toBeFalse();
});

it("signs a user in on the request's firewall", function (): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'));
    $client = $this::getContainer()->get('test.client');
    $client->catchExceptions(false);
    $this::getContainer()->get(RequestWork::class)->work = function () use ($ada): ?RedirectResponse {
        expect(fn() => $this->currentUser->signIn(new Account('pending@example.com', 'hash', 'Pending')))->toThrow(CustomUserMessageAccountStatusException::class);

        return $this->currentUser->signIn($ada);
    };

    $client->request('GET', '/account-desk/login');

    expect($client->getResponse()->isRedirect('http://localhost/account-desk'))->toBeTrue();

    $client->followRedirect();

    expect($client->getResponse()->getStatusCode())->toBe(200);
});

it("says whether a link reaches the firewall's logout as its logout listener decides it", function (string $logoutPath, bool $isReached, string $baseUrl = ''): void {
    $routes = new RouteCollection();
    $routes->add('post_logout', new Route('/leave', methods: ['POST']));
    $routes->add('confirm', new Route('/farewell', methods: ['GET']));
    $routes->add('post_farewell', new Route('/farewell', methods: ['POST']));
    $routes->add('get_logout', new Route('/log out'));
    $routes->addAlias('renamed_logout', 'get_logout');
    $routes->add('catch_all', new Route('/pages/{path}', requirements: ['path' => '.+'], methods: ['GET']));
    $routes->add('caught_logout', new Route('/pages/logout', methods: ['POST']));
    $router = new Router(new ClosureLoader(), static fn(): RouteCollection => $routes, context: $context = new RequestContext($baseUrl, 'POST'));

    $stack = new RequestStack();
    $stack->push(Request::create("http://localhost{$baseUrl}/anywhere", server: ['SCRIPT_NAME' => rawurldecode($baseUrl) . '/index.php', 'SCRIPT_FILENAME' => '/srv/index.php']));
    $logoutUrls = new LogoutUrlGenerator($stack, $router);
    $logoutUrls->registerListener('main', $logoutPath, null, null);
    $firewalls = new readonly class ($logoutPath) {
        public function __construct(private string $logoutPath) {}

        public function getFirewallConfig(Request $request): FirewallConfig
        {
            return new FirewallConfig('main', 'security.user_checker', logout: ['path' => $this->logoutPath]);
        }
    };
    $currentUser = new CurrentUser($stack, new ServiceLocator([]), $router);
    $currentUser->setSecurity(new Security(new ServiceLocator(['security.firewall.map' => static fn(): object => $firewalls])), $logoutUrls, new AuthenticationUtils($stack), new HttpUtils($router, $router));

    expect($currentUser->isLogoutReachedByGet())->toBe($isReached)
        ->and($context->getMethod())->toBe('POST');
})->with([
    'a route that takes a GET' => ['get_logout', true],
    'that route by an alias' => ['renamed_logout', true],
    'that route below an encoded base URL' => ['get_logout', true, '/my%20shop'],
    'that alias below a base URL' => ['renamed_logout', true, '/shop'],
    'a route that takes only a POST' => ['post_logout', false],
    'such a route beside a page of its path' => ['post_farewell', false],
    'such a route below a catch-all page' => ['caught_logout', false],
    'a path a route answers' => ['/log out', true],
    'a path no route answers' => ['/nowhere', false],
]);
