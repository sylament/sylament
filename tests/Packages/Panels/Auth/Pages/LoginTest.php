<?php

declare(strict_types=1);

use Sylament\Panels\Twig\PanelsRenderHook;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    $client = $this::getContainer()->get('test.client');
    assert($client instanceof KernelBrowser);

    $this->client = $client;
    $this->signIn = function (string $username, string $password = 'secret', bool $remember = false): void {
        $this->client->request('GET', '/signin-desk');
        $form = $this->client->followRedirect()->filter(Selectors::LOGIN_FORM)->form([
            '_username' => $username,
            '_password' => $password,
            '_remember_me' => $remember,
        ]);

        $this->client->submit($form);
    };
});

it('sends a guest to the login page', function (): void {
    $this->client->request('GET', '/signin-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();
});

it("renders a form posting to form_login's own fields", function (): void {
    $crawler = $this->client->request('GET', '/signin-desk/login');
    $form = $crawler->filter(Selectors::LOGIN_FORM);

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($form)->toHaveCount(1)
        ->and($form->attr('action'))->toBe('/signin-desk/login')
        ->and($form->attr('method'))->toBe('post')
        ->and($form->filter('input[name="_username"]'))->toHaveCount(1)
        ->and($form->filter('input[name="_password"][type="password"]'))->toHaveCount(1)
        ->and($form->filter('input[name="_remember_me"][type="checkbox"]'))->toHaveCount(1)
        ->and($form->filter('input[name="_csrf_token"][type="hidden"]')->attr('value'))->not->toBeEmpty()
        ->and($form->filter('input[name="_csrf_token"]')->attr('data-controller'))->toBe('csrf-protection')
        ->and($form->filter('button[type="submit"]'))->toHaveCount(1)
        ->and($crawler->filter('h1')->text())->toBe('Sign in')
        ->and($crawler->filter('title')->text())->toContain('Login');
});

it('signs a user in and lands on the saved target', function (): void {
    ($this->signIn)('ada');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk'))->toBeTrue();

    $this->client->followRedirect();

    expect($this->client->getResponse()->getStatusCode())->toBe(200);
});

it('shows the failure on the email field and keeps the username', function (): void {
    ($this->signIn)('ada', 'wrong');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();

    $crawler = $this->client->followRedirect();

    expect($crawler->filter('input[name="_username"]')->attr('value'))->toBe('ada')
        ->and($crawler->filter('.sy-fo-field')->first()->text())->toContain('These credentials do not match our records.');
});

it("refuses a signed-in user the panel's rule refuses with a 403", function (): void {
    ($this->signIn)('bob');
    $this->client->followRedirect();

    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

it("signs out a user the panel's rule refuses, through a rule above it that admits the logout path to any signed-in user", function (): void {
    ($this->signIn)('bob');
    $form = $this->client->request('GET', '/signin-desk/secure')->filter(Selectors::USER_MENU_LOGOUT_FORM);

    expect($form)->toHaveCount(1);

    $this->client->submit($form->form());

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();

    $this->client->request('GET', '/signin-desk/secure');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();
});

it('sends a signed-in visitor on from the login page', function (): void {
    ($this->signIn)('ada');
    $this->client->request('GET', '/signin-desk/login');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk'))->toBeTrue();
});

it('draws no remember box when the firewall has no remember-me', function (): void {
    $plain = $this->client->request('GET', '/plain-desk/login');
    $desk = $this->client->request('GET', '/signin-desk/login');

    expect($plain->filter(Selectors::LOGIN_FORM))->toHaveCount(1)
        ->and($plain->filter('input[name="_remember_me"]'))->toHaveCount(0)
        ->and($desk->filter('input[name="_remember_me"]'))->toHaveCount(1);
});

it('draws a password reveal switch unless the panel turns it off', function (): void {
    $desk = $this->client->request('GET', '/signin-desk/login');
    $slug = $this->client->request('GET', '/slug-desk/sign-in');

    expect($desk->filter('input[name="_password"].sy-revealable'))->toHaveCount(1)
        ->and($slug->filter('input[name="_password"]'))->toHaveCount(1)
        ->and($slug->filter('input[name="_password"].sy-revealable'))->toHaveCount(0);
});

it('links to the reset and the registration a panel offers, and to neither otherwise', function (): void {
    $desk = $this->client->request('GET', '/account-desk/login');
    $invited = $this->client->request('GET', '/guests-desk-invited/login');
    $bare = $this->client->request('GET', '/signin-desk/login');

    expect($desk->filter('input[name="_password"]')->closest('.sy-fo-field'))->toContainElement('a[href="http://localhost/account-desk/password-reset/request"][tabindex="-1"]', 'Forgot password?')
        ->and($desk)->toContainElement(Selectors::SIMPLE_HEADER_SUBHEADING, 'or sign up for an account')
        ->and($desk)->toContainElement(Selectors::SIMPLE_HEADER_SUBHEADING . ' a[href="http://localhost/account-desk/register"]', 'sign up for an account')
        ->and($invited)->toContainElement(Selectors::SIMPLE_HEADER_SUBHEADING . ' a[href="http://localhost/guests-desk-invited/register"]', 'sign up for an account')
        ->and($invited->filter(Selectors::LOGIN_FORM . ' a'))->toHaveCount(0)
        ->and($bare->filter(Selectors::LOGIN_FORM . ' a'))->toHaveCount(0)
        ->and($bare->filter(Selectors::SIMPLE_HEADER_SUBHEADING))->toHaveCount(0);
});

it('renders the login form hooks', function (): void {
    $markers = static fn(Crawler $crawler): array => $crawler->filter('[data-fixture-hook], ' . Selectors::LOGIN_FORM)->each(static fn(Crawler $node): string => $node->attr('data-fixture-hook') ?? 'form');

    expect($markers($this->client->request('GET', '/signin-desk/login')))->toBe([
        PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
        'form',
        PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
    ]);
});

it('answers the logout path with a post only', function (): void {
    ($this->signIn)('ada');
    $this->client->request('GET', '/signin-desk/logout');

    expect($this->client->getResponse()->getStatusCode())->toBe(405);
});

it('shows the form to a user the firewall only remembers, and ends there when a rule asks for full authentication', function (): void {
    ($this->signIn)('ada', remember: true);
    $this->client->getCookieJar()->expire('MOCKSESSID');

    $this->client->request('GET', '/signin-desk/secure');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();

    $crawler = $this->client->followRedirect();

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter(Selectors::LOGIN_FORM))->toHaveCount(1)
        ->and($crawler->filter('input[name="_username"]')->attr('value'))->toBe('ada');
});

it('shows the form to a user the firewall only remembers who opens the login page', function (): void {
    ($this->signIn)('ada', remember: true);
    $this->client->getCookieJar()->expire('MOCKSESSID');

    $crawler = $this->client->request('GET', '/signin-desk/login');

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter(Selectors::LOGIN_FORM))->toHaveCount(1);
});

it('shows the form to a fully signed-in user the firewall sends to re-authenticate', function (): void {
    ($this->signIn)('ada');
    $this->client->request('GET', '/signin-desk/fresh');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();

    $crawler = $this->client->followRedirect();

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($crawler->filter(Selectors::LOGIN_FORM))->toHaveCount(1);
});

it("holds the live user menu in its strip for a user who reaches it signed in, posting under the panel's home path, where the panel's rule judges its actions", function (Closure $reach, int $status, ?string $location, array $hooks): void {
    $page = $reach->call($this);
    $loaded = $this->client->getResponse()->getStatusCode();
    $menu = $page->filter(Selectors::LIVE_SIMPLE_USER_MENU);
    $props = $this::liveProps($menu);
    $mount = function (string $url) use ($props): int {
        $this->client->request('POST', $url . '/mountAction', ['data' => json_encode(['props' => $props, 'args' => ['name' => 'ping']], JSON_THROW_ON_ERROR)], server: [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        return $this->client->getResponse()->getStatusCode();
    };

    expect($loaded)->toBe(200)
        ->and($page->filter(Selectors::LOGIN_FORM))->toHaveCount(1)
        ->and($menu->attr('data-live-url-value'))->toBe('/signin-desk/_live/SylamentPanels:SimpleUserMenu')
        ->and($props['@attributes']['data-sy-page'] ?? null)->toBe('/signin-desk')
        ->and($mount('/signin-desk/login/_live/SylamentPanels:SimpleUserMenu'))->toBe(404)
        ->and($mount('/signin-desk/_live/SylamentPanels:SimpleUserMenu'))->toBe($status)
        ->and($this->client->getResponse()->headers->get('Location'))->toBe($location)
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe($hooks);
})->with([
    'a remembered user the panel refuses, opening it' => [function (): Crawler {
        ($this->signIn)('bob', remember: true);
        $this->client->getCookieJar()->expire('MOCKSESSID');

        return $this->client->request('GET', '/signin-desk/login');
    }, 204, 'http://localhost/signin-desk/login', []],
    'a remembered user the panel admits, opening it' => [function (): Crawler {
        ($this->signIn)('ada', remember: true);
        $this->client->getCookieJar()->expire('MOCKSESSID');

        return $this->client->request('GET', '/signin-desk/login');
    }, 200, null, ['ping']],
    'a signed-in user the firewall sends to re-authenticate' => [function (): Crawler {
        ($this->signIn)('ada');
        $this->client->request('GET', '/signin-desk/fresh');

        return $this->client->followRedirect();
    }, 200, null, ['ping']],
]);

it('refuses a forged login token and leaves the user signed out', function (): void {
    $this->client->request('GET', '/signin-desk');
    $form = $this->client->followRedirect()->filter(Selectors::LOGIN_FORM)->form(['_username' => 'ada', '_password' => 'secret']);
    $form['_csrf_token']->setValue('forged');
    $this->client->submit($form);

    $crawler = $this->client->followRedirect();

    expect($crawler->filter('.sy-fo-field')->first()->text())->toContain('Invalid CSRF token.');

    $this->client->request('GET', '/signin-desk');

    expect($this->client->getResponse()->isRedirect('http://localhost/signin-desk/login'))->toBeTrue();
});
